<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AffectedDocument;
use App\Models\DefinitionOfTerm;
use App\Models\Dirf;
use App\Models\Document;
use App\Models\Form;
use App\Models\MsManual;
use App\Models\ProcedureComments;
use App\Models\ProcedureSteps;
use App\Models\Section;
use App\Models\StepDocuments;
use App\Models\SupportDocument;
use App\Models\User;
use App\Models\DocumentDistribution;
use App\Services\DocumentPdfService;
use App\Services\DocumentWordService;
use App\Services\DocumentWorkflowNotifier;
use App\Support\CompanyContext;
use App\Support\DocumentRevisions;
use App\Support\ExistingDocuments;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use League\HTMLToMarkdown\HtmlConverter;
use Yajra\DataTables\Facades\DataTables;

class DocumentController extends Controller
{
    public function index() {
        $lastActivity = optional(
            ActivityLog::latest('performed_at')->value('performed_at')
        )->format('d M Y');
        
        // In your Controller
        $spCount = Document::distinct('code')
            ->count();
        $msCount = MsManual::distinct('section_number')
            ->count();
        $supportCount = SupportDocument::distinct('code')
            ->count();
        $formsCount = Form::distinct('code')
            ->count();
        return view('document.index', compact('lastActivity', 'spCount', 'msCount', 'supportCount', 'formsCount'));
    }

    public function system_procedures() {
        $documents = Document::all();
        $sections = Section::where('company_id', \App\Support\CompanyContext::id())->with(['processOwner', 'reviewer', 'approver'])->orderBy('section_number')->get();
        $user_list = User::where('company_id', \App\Support\CompanyContext::id())->get();
        $users = User::orderBy('last_name', 'ASC')
            ->get(['id', 'first_name', 'middle_name', 'last_name']);
        $user_list = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->last_name . ', ' . $user->given_name . ' ' . $user->middle_name
            ];
        })->toArray();
        $totalCount = 0;
        foreach($sections as $section){
            $sectionCount = $documents->where('section_id', $section->id)
                ->sortByDesc('created_at')   // or revision_number
                ->unique('code')
                ->count();
            $section->count = $sectionCount;
            $totalCount += $sectionCount;
        }
        $canCreate = $this->ownedSections()->isNotEmpty();

        return view('document.system_procedures.index', compact('documents', 'sections', 'totalCount', 'user_list', 'canCreate'));
    }

    /**
     * Sections the current user may file a System Procedure under: a process owner only gets the
     * sections they own; the Document Controller and an FCU consultant in a client's space get all.
     */
    private function ownedSections()
    {
        $user = auth()->user();

        return Section::where('company_id', CompanyContext::id())
            ->when(
                ! ($user->role === 'Document Controller' || CompanyContext::isConsultantMode()),
                fn ($query) => $query->where('process_owner_id', $user->id)
            )
            ->orderBy('section_number')
            ->get();
    }

    public function sp_create() {
        $process_names = $this->ownedSections();

        if ($process_names->isEmpty()) {
            return redirect()->route('document.system_procedures')->withErrors([
                'error' => 'Only a section\'s process owner can create a System Procedure for it, and you don\'t own any section.'
            ]);
        }

        $all_documents = Document::where('status', 'Active')->get();
        $existing_inputs = StepDocuments::where('type', 'input')->distinct()->pluck('title');
        $existing_outputs = StepDocuments::where('type', 'output')->distinct()->pluck('title');

        $canRegisterExisting = ExistingDocuments::canRegister();
        $signatoryUsers = $canRegisterExisting ? ExistingDocuments::signatoryOptions() : collect();

        return view('document.system_procedures.create', compact('process_names', 'all_documents', 'existing_inputs', 'existing_outputs', 'canRegisterExisting', 'signatoryUsers'));
    }

    public function sp_store(Request $request) {
        // An existing document skips the workflow: it arrives Active on its own revision and dates.
        $registering = ExistingDocuments::requested($request);
        abort_if($registering && ! ExistingDocuments::canRegister(), 403, 'Only the Document Controller, Admin or an assigned consultant can register an existing document.');

        // The revision number and effective date are set when the document is issued, so a new
        // draft doesn't take them from the form.
        $incomingFields = $request->validate(array_merge([
            'title' => 'required',
            'code' => 'required',
            'section_id' => ['required', Rule::in($this->ownedSections()->pluck('id'))],
            'objective' => 'required',
            'justification' => 'required',
            'scope' => 'required',
            'type' => 'required',
            'affected_documents' => 'nullable|array', // Validates the optional array wrapper from step 3
        ], $registering ? ExistingDocuments::rules() : []), ExistingDocuments::messages(), ExistingDocuments::attributes());

        if ($registering && ExistingDocuments::codeInUse(Document::class, $incomingFields['code'])) {
            return back()->withErrors([
                'code' => $incomingFields['code'].' is already in OnePage. To bring in a newer revision, revise that document instead of registering it again.'
            ])->withInput();
        }

        $registration = $registering ? Arr::only($incomingFields, ExistingDocuments::FIELDS) : null;
        $incomingFields = Arr::except($incomingFields, ExistingDocuments::FIELDS);

        $procedureSteps = json_decode($request->input('procedure_steps_json'), true);

        // Ensure it's an array with at least one entry
        if (!is_array($procedureSteps) || count($procedureSteps) === 0) {
            return back()->withErrors([
                'procedure_steps_json' => 'At least one procedure step is required.'
            ])->withInput();
        }

        $definitionOfTerms = json_decode($request->input('definition_of_terms_json'), true);

        // Transaction - all or nothing
        DB::beginTransaction();

        try {
            unset($incomingFields['procedure_steps_json']);

            // Extract the affected documents payload so it doesn't try to save directly to the Document model
            $affectedDocsData = $incomingFields['affected_documents'] ?? [];
            unset($incomingFields['affected_documents']);

            // Convert raw text strings to Markdown formatting seamlessly
            $incomingFields['objective'] = Str::markdown($incomingFields['objective']);
            $incomingFields['scope'] = Str::markdown($incomingFields['scope']);
            
            $newDocument = Document::create(array_merge($incomingFields, $registering
                ? ExistingDocuments::documentAttributes($registration)
                : ['status' => 'Draft']));

            // --- Save Procedure Steps
            foreach ($procedureSteps as $step) {
                $cleanNote = isset($step['note']) ? trim($step['note']) : '';

                $procedureStep = ProcedureSteps::create([
                    'document_id' => $newDocument->id,
                    'responsibility' => $step['responsibility'],
                    'activities' => $step['activities'],
                    'note' => (!empty($cleanNote) && $cleanNote !== '<p><br></p>') ? Str::markdown($cleanNote) : null,
                ]);

                // --- Save inputs (references)
                if (!empty($step['interfaces_input'])) {
                    foreach ($step['interfaces_input'] as $input) {
                        StepDocuments::create([
                            'type' => 'input',
                            'category' => $input['category'] ?? null,
                            'title' => $input['name'] ?? null,
                            'procedure_step_id' => $procedureStep->id
                        ]);
                    }
                }

                // --- Save outputs
                if (!empty($step['interfaces_output'])) {
                    foreach ($step['interfaces_output'] as $output) {
                        StepDocuments::create([
                            'type' => 'output',
                            'category' => $output['category'] ?? null,
                            'title' => $output['name'] ?? null,
                            'procedure_step_id' => $procedureStep->id
                        ]);
                    }
                }
            }

            // --- Save Affected Documents (Optional Impact Assessment Logs)
            if (!empty($affectedDocsData)) {
                foreach ($affectedDocsData as $affectedData) {
                    AffectedDocument::create([
                        'parent_document_id' => $newDocument->id,
                        'affected_document_id' => $affectedData['document_id'],
                        'title' => $affectedData['title'],
                        'code' => $affectedData['code'],
                        'revision_number' => $affectedData['revision_number'] ?? null,
                        'details' => $affectedData['details'] ?? null,
                    ]);
                }
            }

            // --- Save Definition of Terms
            if (!empty($definitionOfTerms) && is_array($definitionOfTerms)) {
                foreach ($definitionOfTerms as $termRow) {
                    if (empty($termRow['term']) && empty($termRow['definition'])) {
                        continue;
                    }

                    DefinitionOfTerm::create([
                        'document_id' => $newDocument->id,
                        'term' => $termRow['term'] ?? null,
                        'definition' => $termRow['definition'] ?? null,
                    ]);
                }
            }

            // --- Write System Logs
            if ($registering) {
                ExistingDocuments::record($newDocument, 'system_procedure', 'System Procedure ('.$newDocument->code.')', $registration);
            } else {
                ActivityLog::create([
                    'action' => 'created draft',
                    'description' => 'System Procedure document draft has been created.',
                    'document_id' => $newDocument->id,
                    'document_type' => 'system_procedure',
                    'user_id' => auth()->id()
                ]);
            }

            DB::commit();

            return redirect()->back()->with("success", $registering
                ? "Existing document registered. It is Active as revision {$newDocument->revision_number}."
                : "New Document Created Successfully!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Something went wrong. Please try again. ' . $e->getMessage()])->withInput();
        }
    }

    public function sp_view(Document $doc)
    {
        if ($redirect = DocumentRevisions::redirectIfHidden($doc, 'document.system_procedures.view_pdf')) {
            return $redirect;
        }

        $reviewComments = $doc->comments()
            ->with('user')
            ->where('stage', 'review')
            ->latest()
            ->get()
            ->groupBy('section');
        $approvalComments = $doc->comments()
            ->with('user')
            ->where('stage', 'approval')
            ->latest()
            ->get()
            ->groupBy('section');

        $sectionOrder = [
            'rejection', 'title', 'objectives', 'scope', 'flowchart', 'notes', 'interfaces', 'remarks'
        ];

        $sectionLabels = [
            'rejection' => 'Reason for Rejection',
            'title' => 'Title',
            'objectives' => 'Objective/s',
            'scope' => 'Scope',
            'flowchart' => 'Process Flowchart',
            'notes' => 'Notes',
            'interfaces' => 'Interfaces',
            'remarks' => 'Other Remarks',
        ];
        
        // 1. Eager load the distribution list with user details
        $doc->load(['distributions.user']);
        
        // 2. Get IDs of people already on the list
        $existingUserIds = $doc->distributions->pluck('user_id')->toArray();

        // 3. Fetch all potential users who are NOT yet assigned to this distribution list
        $availableUsers = \App\Models\User::where('company_id', \App\Support\CompanyContext::id())
            ->whereNotIn('id', $existingUserIds)
            ->orderBy('first_name')
            ->get();

        $userDistribution = $doc->distributions->firstWhere('user_id', auth()->id());

        return view('document.system_procedures.view', compact(
            'doc', 
            'reviewComments', 
            'approvalComments', 
            'sectionOrder', 
            'sectionLabels',
            'userDistribution',
            'availableUsers' // Sent to the view for the management modal
        ));
    }

    public function sp_edit(Document $doc) {
        Gate::authorize('update', $doc);

        $converter = new HtmlConverter();
        $doc->scope = $converter->convert($doc->scope);
        $doc->objective = $converter->convert($doc->objective);

        // Keep the document's current section selectable even if the editor doesn't own it.
        $process_names = $this->ownedSections()
            ->push($doc->section)
            ->filter()
            ->unique('id')
            ->sortBy('section_number')
            ->values();

        $all_documents = Document::where('status', 'Active')
                            ->where('id', '!=', $doc->id)->get();

        $doc->load(['steps.interfaces', 'affectedDocuments', 'definitionOfTerms']);

        // Transform expense details to include interfaces title
        $steps = $doc->steps->map(function ($detail) {
            return array_merge(
                $detail->toArray(),
                [
                    'interfaces_input' => $detail->interfaces
                        ->where('type', 'input')
                        ->map(fn($i) => ['name' => $i->title, 'category' => $i->category])
                        ->values()
                        ->toArray(),

                    'interfaces_output' => $detail->interfaces
                        ->where('type', 'output')
                        ->map(fn($i) => ['name' => $i->title, 'category' => $i->category])
                        ->values()
                        ->toArray(),
                ]
            );
        });
        
        $affectedDocsJson = json_encode($doc->affectedDocuments->map(function ($affected) {
            return [
                'document_id'     => $affected->affected_document_id,
                'code'            => $affected->code ?? 'Cross-Ref', 
                'title'           => $affected->title ?? 'System Document',
                'revision_number' => $affected->revision_number ?? '00',
                'details'         => $affected->details ?? '',
            ];
        }));

        $existing_inputs = StepDocuments::where('type', 'input')->distinct()->pluck('title');
        $existing_outputs = StepDocuments::where('type', 'output')->distinct()->pluck('title');

        $definitionOfTermsJson = $doc->definitionOfTerms->map(function ($term) {
            return [
                'term' => $term->term,
                'definition' => $term->definition,
            ];
        })->toJson();

        return view('document.system_procedures.edit', [
            'doc' => $doc,
            'procedureStepsJson' => $steps->toJson(),
            'process_names' => $process_names,
            'all_documents' => $all_documents,
            'affectedDocsJson'   => $affectedDocsJson,
            'existing_inputs' => $existing_inputs,
            'existing_outputs' => $existing_outputs,
            'definitionOfTermsJson' => $definitionOfTermsJson
        ]);
    }

    public function sp_update(Request $request, Document $doc) {
        Gate::authorize('update', $doc);

        $incomingFields = $request->validate([
            'title' => 'required',
            'code' => 'required',
            'section_id' => ['required', Rule::in($this->ownedSections()->pluck('id')->push($doc->section_id))],
            'revision_number' => 'nullable',
            'effective_date' => 'nullable|date',
            'objective' => 'required',
            'justification' => 'nullable',
            'scope' => 'required',
            'type' => 'required',
            'affected_docs_payload' => 'nullable|array',
            'affected_docs_payload.*.document_id' => 'required',
            'affected_docs_payload.*.revision_number' => 'required',
            'affected_docs_payload.*.details' => 'nullable|string',
        ]);
        
        $procedureSteps = json_decode($request->input('procedure_steps_json'), true);

        // Ensure it's an array with at least one entry
        if (!is_array($procedureSteps) || count($procedureSteps) === 0) {
            return back()->withErrors([
                'procedure_steps_json' => 'At least one procedure step is required.'
            ])->withInput();
        }

        $definitionOfTerms = json_decode($request->input('definition_of_terms_json'), true);

        // Transaction - all or nothing
        DB::beginTransaction();

        try {
            // Update main document
            $incomingFields['objective'] = Str::markdown($incomingFields['objective']);
            $incomingFields['scope'] = Str::markdown($incomingFields['scope']);

            $affectedDocsPayload = $incomingFields['affected_docs_payload'] ?? null;
            unset($incomingFields['affected_docs_payload']);

            $doc->update($incomingFields);

            // Remove existing steps + step documents
            foreach ($doc->steps as $step) {
                $step->interfaces()->delete();
            }
            $doc->steps()->delete();

            // Re-create steps
            foreach ($procedureSteps as $step) {
                $procedureStep = ProcedureSteps::create([
                    'document_id' => $doc->id,
                    'responsibility' => $step['responsibility'],
                    'activities' => $step['activities'],
                    'note' => !(empty($step['note']) || $step['note'] == '') ? Str::markdown($step['note']) : null,
                ]);

                // --- Save inputs (references)
                if (!empty($step['interfaces_input'])) {
                    foreach ($step['interfaces_input'] as $input) {
                        StepDocuments::create([
                            'type' => 'input',
                            'category' => $input['category'] ?? null,
                            'title' => $input['name'] ?? null,
                            'procedure_step_id' => $procedureStep->id
                        ]);
                    }
                }

                // --- Save outputs
                if (!empty($step['interfaces_output'])) {
                    foreach ($step['interfaces_output'] as $output) {
                        StepDocuments::create([
                            'type' => 'output',
                            'category' => $output['category'] ?? null,
                            'title' => $output['name'] ?? null,
                            'procedure_step_id' => $procedureStep->id
                        ]);
                    }
                }
            }
            // --- SECTION B: Sync Affected System Documents ---
            // Wipe old records clean first to prevent orphan tracking
            $doc->affectedDocuments()->delete();

            // Re-build relations using the safely extracted validation payload array
            if (!empty($affectedDocsPayload) && is_array($affectedDocsPayload)) {
                foreach ($affectedDocsPayload as $affectedRow) {
                    $targetMasterDoc = Document::find($affectedRow['document_id']);
                    
                    AffectedDocument::create([
                        'parent_document_id'      => $doc->id,
                        'affected_document_id'    => $affectedRow['document_id'],
                        'code'  => $targetMasterDoc ? $targetMasterDoc->code : 'Cross-Ref',
                        'title' => $targetMasterDoc ? $targetMasterDoc->title : 'System Document',
                        'revision_number'  => $affectedRow['revision_number'],
                        'details'          => $affectedRow['details'] ?? null,
                    ]);
                }
            }

            // --- SECTION C: Sync Definition of Terms ---
            $doc->definitionOfTerms()->delete();

            if (!empty($definitionOfTerms) && is_array($definitionOfTerms)) {
                foreach ($definitionOfTerms as $termRow) {
                    if (empty($termRow['term']) && empty($termRow['definition'])) {
                        continue;
                    }

                    DefinitionOfTerm::create([
                        'document_id' => $doc->id,
                        'term' => $termRow['term'] ?? null,
                        'definition' => $termRow['definition'] ?? null,
                    ]);
                }
            }

            ActivityLog::create([
                'action' => 'edited draft',
                'description' => 'System Procedure document draft ('. $doc->code .') has been updated.',
                'status_from' => 'created draft',
                'status_to' => 'edited draft',
                'document_id' => $doc->id,
                'document_type' => 'system_procedure',
                'user_id' => auth()->id()
            ]);

            DB::commit();

            return redirect()->back()->with('success', 'Document updated successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            // dd(session()->all());
            return back()->withErrors(['error' => 'Something went wrong. Please try again. '. $e->getMessage()])->withInput();
        }
    }

    public function sp_forReview(Document $doc, DocumentWorkflowNotifier $notifier) {
        if (!($doc->status == 'Draft' || $doc->status == 'For Revision')) {
            return back()->withErrors([
                'error' => 'Only draft and for revision documents can be sent for review.'
            ]);
        }

        Gate::authorize('sendForReview', $doc);

        DB::beginTransaction();

        try {
            $doc->update(['status' => 'For Review']);

            ActivityLog::create([
                'action' => 'submitted for review',
                'description' => 'System Procedure document ('. $doc->code .') has been submitted for review.',
                'document_id' => $doc->id,
                'document_type' => 'system_procedure',
                'user_id' => auth()->id()
            ]);

            DB::commit();
            $notifier->sentForReview($doc);

            return $notifier->warnIfUnsent(redirect()->back()->with('success', 'Document sent for review.'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Something went wrong. Failed to send document for review. '. $e->getMessage()]);
        }
    }

    public function sp_reviewPassOrFail(Request $request, Document $doc, DocumentWorkflowNotifier $notifier) {
        if ($doc->status !== 'For Review') {
            return back()->withErrors([
                'error' => 'Invalid document status. Cannot proceed.'
            ]);
        }

        Gate::authorize('review', $doc);

        // Validate reviewer decision
        $validated = $request->validate([
            'decision' => 'required|in:pass,fail',
            'reason' => 'required_if:decision,fail|nullable|string|max:2000',
        ], [
            'reason.required_if' => 'Please give the reason the document failed review.',
        ]);

        DB::beginTransaction();

        try {
            $newStatus = $validated['decision'] === 'pass'
                ? 'For Approval'
                : 'Review not Passed';

            $doc->update(['status' => $newStatus,]);

            if ($validated['decision'] === 'fail') {
                $this->recordRejectionReason($doc, 'review', $validated['reason']);
            }

            // create activity log
            ActivityLog::create([
                'action' => $validated['decision'] === 'pass' ? 'review passed' : 'review failed',
                'description' => $validated['decision'] === 'pass'
                    ? 'System Procedure document ('. $doc->code .') passed review and was sent for approval.'
                    : 'System Procedure document ('. $doc->code .') failed review. Reason: '. trim($validated['reason']),
                'document_id' => $doc->id,
                'document_type' => 'system_procedure',
                'user_id' => auth()->id()
            ]);

            DB::commit();
            $notifier->reviewed($doc, $validated['decision'] === 'pass', $validated['reason'] ?? null);

            return $notifier->warnIfUnsent(redirect()->back()->with('success', $validated['decision'] === 'pass'
                ? 'Document passed review and was sent for approval.'
                : 'Document failed review.'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Something went wrong. '. $e->getMessage()]);
        }
    }

    public function sp_approveOrNot(Request $request, Document $doc, DocumentWorkflowNotifier $notifier) {
        if ($doc->status !== 'For Approval') {
            return back()->withErrors([
                'error' => 'Invalid document status. Cannot proceed.'
            ]);
        }

        Gate::authorize('approve', $doc);

        // Validate approver decision
        $validated = $request->validate([
            'decision' => 'required|in:pass,fail',
            'reason' => 'required_if:decision,fail|nullable|string|max:2000',
        ], [
            'reason.required_if' => 'Please give the reason the document was not approved.',
        ]);
        
        DB::beginTransaction();

        try {
            if ($validated['decision'] === 'pass') {
                // 🔎 Get the latest ACTIVE document for this code (excluding current)
                $latestActive = Document::where('code', $doc->code)
                    ->where('status', 'Active')
                    ->where('id', '!=', $doc->id)
                    ->orderByDesc('revision_number')
                    ->lockForUpdate() // prevents race conditions
                    ->first();

                $newRevisionNumber = $latestActive
                    ? $latestActive->revision_number + 1
                    : 0;                // For newly created procedures, revision no will start at 0

                // The current revision stays Active until this one is issued (assignCode
                // supersedes it then), so staff are never left without a version in force.
                $doc->update([
                    'status' => 'Pending Code',
                    'revision_number' => $newRevisionNumber,
                ]);
                $successMessage = 'Document has been approved.';
            }else{
                // Approval failed
                $doc->update(['status' => 'Not Approved',]);
                $this->recordRejectionReason($doc, 'approval', $validated['reason']);

                $successMessage = 'Document not approved.';
            }

            // create activity log
            ActivityLog::create([
                'action' => $validated['decision'] === 'pass' ? 'approved' : 'not approved',
                'description' => $validated['decision'] === 'pass'
                    ? 'System Procedure document ('. $doc->code .') has been approved.'
                    : 'System Procedure document ('. $doc->code .') has not been approved. Reason: '. trim($validated['reason']),
                'document_id' => $doc->id,
                'document_type' => 'system_procedure',
                'user_id' => auth()->id()
            ]);
            DB::commit();
            $notifier->approvalDecided($doc, $validated['decision'] === 'pass', $validated['reason'] ?? null);

            return $notifier->warnIfUnsent(redirect()->back()->with('success', $successMessage));

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Something went wrong. '. $e->getMessage()]);
        }
    }

    /**
     * A failed review / non-approval is final, so its reason is kept as a comment on that stage —
     * the process owner sees it in the document view's Review/Approval Comments panel.
     */
    private function recordRejectionReason(Document $doc, string $stage, string $reason): void
    {
        ProcedureComments::create([
            'document_id' => $doc->id,
            'user_id' => auth()->id(),
            'section' => 'rejection',
            'stage' => $stage,
            'comment' => trim($reason),
        ]);
    }

    public function assignCode(Request $request, Document $doc)
    {
        if ($doc->status !== 'Pending Code') {
            return back()->withErrors(['error' => 'This document is not ready for code assignment.']);
        }

        Gate::authorize('setCode', $doc);

        $validated = $request->validate([
            'document_code' => ['required', 'string', 'max:255'],
            'revision_number' => ['required', 'string', 'max:50']
        ]);

        DB::beginTransaction();

        try {
            $previousCode = $doc->code;

            $doc->code = $validated['document_code'];
            $doc->revision_number = $validated['revision_number'];
            $doc->status = 'Active';
            $doc->effective_date = now()->toDateString();

            // Issuing this revision is what replaces the one in force.
            DocumentRevisions::supersedePrevious($doc, $previousCode, 'system_procedure', 'System Procedure document');
            $doc->save();

            ActivityLog::create([
                'action' => 'assigned code',
                'description' => 'Assigned code: ' . $validated['document_code'] . '; Revision: ' . $validated['revision_number'],
                'document_id' => $doc->id,
                'document_type' => 'system_procedure',
                'user_id' => auth()->id(),
                'status_from' => 'Pending Code',
                'status_to' => 'Active'
            ]);

            DB::commit();

            return back()->with('success', 'Document code and revision number assigned successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to assign document code.');
        }
    }

    public function destroy(Request $request, Document $doc)
    {
        Gate::authorize('delete', $doc);

        $request->validate([
            'delete_justification' => 'required|string|min:10'
        ]);

        \DB::transaction(function () use ($doc, $request) {
            $oldStatus = $doc->status;

            $doc->update([
                'delete_justification' => $request->delete_justification,
                'status' => 'Archived' 
            ]);

            // 3. Create the Activity Log
            ActivityLog::create([
                'action' => 'deleted document',
                'description' => "Archived Document: {$doc->document_code}. Justification: {$request->delete_justification}",
                'document_id' => $doc->id,
                'document_type' => 'system_procedure',
                'user_id' => auth()->id(),
                'status_from' => $oldStatus,
                'status_to' => 'Archived'
            ]);

            // 4. Perform the Soft Delete
            $doc->delete();
        });

        // Not back(): that's the archived document's view page when archived from there.
        return redirect()->route('document.system_procedures')->with('success', 'Document has been successfully archived.');
    }

    public function getSectionDocuments(Request $request)
    {
        $sectionId = $request->input('sectionId');

        $revisions = Document::with('section')
            ->where('section_id', $sectionId)
            ->orderBy('code')
            ->get();

        return response()->json([
            'csrf' => csrf_token(),
            'items' => DocumentRevisions::listRows($revisions, function (Document $doc) {
                return [
                    'id' => $doc->id,
                    'title' => $doc->title,
                    'code' => $doc->code,
                    'pages' => $doc->pages,
                    'status' => $doc->status,
                    'revision_number' => $doc->revision_number,
                    'effective_date' => $doc->effective_date,

                    // URLs
                    'viewUrl' => route('document.system_procedures.view_pdf', $doc->id),
                    'editUrl' => route('document.system_procedures.edit', $doc->id),
                    'deleteUrl' => route('document.system_procedures.destroy', $doc->id),
                    'revHistoryUrl' => route('document.system_procedures.rev_history', $doc->code),
                    'sendForReviewUrl' => route('document.system_procedures.forReview', $doc->id),
                    'reviewDecisionUrl' => route('document.system_procedures.reviewPassOrFail', $doc->id),
                    'approveDecisionUrl' => route('document.system_procedures.approveOrNot', $doc->id),
                    'dirfUrl' => route('document.system_procedures.dirf_edit', $doc->id),

                    // 🔐 AUTH FLAGS (Policy-based)
                    'can' => [
                        'edit' => auth()->user()->can('update', $doc),
                        'delete' => auth()->user()->can('delete', $doc),
                        'send' => auth()->user()->can('sendForReview', $doc),
                        'review' => auth()->user()->can('review', $doc),
                        'approve' => auth()->user()->can('approve', $doc),
                        'viewRevisionHistory' => auth()->user()->can('viewRevisionHistory', $doc),
                        'setCode' => auth()->user()->can('setCode', $doc),
                    ],
                ];
            }),
        ]);
    }

    public function sp_document_history($code)
    {
        $revhistory = Document::where('code', $code)->orderBy('created_at')->get();
        abort_if($revhistory->isEmpty(), 404);

        Gate::authorize('viewRevisionHistory', $revhistory->first());

        return view('document.system_procedures.revision_history', compact('revhistory'));
    }

    public function dirf_generate($doc){
        // 1️⃣ Load your Blade view into Dompdf
        $pdf = Pdf::loadView('pdf.dirf');
        
        // 2️⃣ Force rendering so Dompdf can calculate pages
        $pdf->output();

        // 3️⃣ Access the underlying Dompdf instance
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();

        // 4️⃣ Get total page count and store in the database
        // $totalPages = $canvas->get_page_count();
        // $doc->update([
        //     'pages' => $totalPages
        // ]);

        // 4️⃣ Add automatic page numbering
        // $canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
        //     $text = "Page $pageNumber of $pageCount";
        //     $font = $fontMetrics->get_font("Helvetica", "normal");
        //     $size = 11;

        //     $canvas->text(455, 138, "Page $pageNumber of $pageCount", $font, $size);
        // });

        // 5️⃣ Stream or download
        return $pdf->stream();
    }

    public function dirf_edit(Document $doc) {
        $dirf = Dirf::where('document_id', '=', $doc->id);
        
        return view('document.system_procedures.dirf.edit', [
            'dirf' => $dirf
        ]);
    }

    /**
     * The comment stage for the document's current status, after checking the user is that
     * stage's reviewer/approver. sp_view groups comments by this stage, so it must always be set.
     */
    private function authorizeCommentStage(Document $doc): string
    {
        $stage = match ($doc->status) {
            'For Review' => 'review',
            'For Approval' => 'approval',
            default => abort(403, 'Comments can only be given while the document is For Review or For Approval.'),
        };

        Gate::authorize($stage === 'review' ? 'review' : 'approve', $doc);

        return $stage;
    }

    public function showCommentForm(Document $doc)
    {
        $stage = $this->authorizeCommentStage($doc);

        $existingComments = $doc->comments()
            ->where('user_id', auth()->id())
            ->where('stage', $stage)
            ->get()
            ->keyBy('section');
        $pageTitle = $stage === 'approval' ? 'Approver Comments' : 'Reviewer Comments';

        return view('document.system_procedures.comments', compact('doc', 'existingComments', 'pageTitle'));
    }

    public function preview(Document $doc, DocumentPdfService $pdfService)
    {
        if ($redirect = DocumentRevisions::redirectIfHidden($doc, 'document.system_procedures.sp_preview')) {
            return $redirect;
        }

        $pdf = $pdfService->generate($doc);

        $filename = preg_replace('/[^A-Za-z0-9\- ]+/', '', $doc->title) . '.pdf';

        return response($pdf->output(), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    public function sp_download_word(Document $doc, DocumentWordService $wordService)
    {
        Gate::authorize('exportWord', $doc);

        $filename = (trim(preg_replace('/[^A-Za-z0-9\- ]+/', '', $doc->title)) ?: 'System Procedure') . '.docx';

        return response()
            ->download($wordService->generate($doc), $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])
            ->deleteFileAfterSend();
    }

    public function sp_pdf_view(Document $doc, DocumentPdfService $pdfService)
    {
        Gate::authorize('view', $doc);

        $pdf = $pdfService->generate($doc);

        return $pdf->stream();
    }

    public function storeComment(Request $request, Document $doc, DocumentWorkflowNotifier $notifier)
    {
        $stage = $this->authorizeCommentStage($doc);
        $commenter = $stage === 'approval' ? 'Approver' : 'Reviewer';

        $request->validate([
            'title_comment' => ['nullable', 'string'],
            'objectives_comment' => ['nullable', 'string'],
            'scope_comment' => ['nullable', 'string'],
            'flowchart_comment' => ['nullable', 'string'],
            'notes_comment' => ['nullable', 'string'],
            'interfaces_comment' => ['nullable', 'string'],
            'remarks_comment' => ['nullable', 'string'],
            'action' => ['required', 'in:save,send_back'],
        ]);

        $comments = [
            'title' => $request->title_comment,
            'objectives' => $request->objectives_comment,
            'scope' => $request->scope_comment,
            'flowchart' => $request->flowchart_comment,
            'notes' => $request->notes_comment,
            'interfaces' => $request->interfaces_comment,
            'remarks' => $request->remarks_comment,
        ];

        $hasComment = collect($comments)
            ->filter(fn ($c) => !is_null($c) && trim($c) !== '')
            ->isNotEmpty();

        if ($request->action === 'send_back' && !$hasComment) {
            return redirect()->back()->withInput()->withErrors([
                'action' => 'You must add at least one comment before sending the document back.'
            ]);
        }

        DB::beginTransaction();

        try {
            // remove previous draft comments of this user for this doc at this stage
            ProcedureComments::where('document_id', $doc->id)
                ->where('user_id', auth()->id())
                ->where('stage', $stage)
                ->delete();

            foreach ($comments as $section => $comment) {
                if (!is_null($comment) && trim($comment) !== '') {
                    ProcedureComments::create([
                        'document_id' => $doc->id,
                        'user_id' => auth()->id(),
                        'section' => $section,
                        'stage' => $stage,
                        'comment' => trim($comment),
                    ]);

                }
            }

            // update document if sending back
            if ($request->action === 'send_back') {
                $doc->status = 'For Revision';
                $doc->save();
            }

            // create activity log
            ActivityLog::create([
                'action' => $request->action === 'send_back'
                    ? 'Sent back with Comments'
                    : 'Gave Comments',
                'description' => $request->action === 'send_back'
                    ? 'System Procedure document ('. $doc->code .') has been sent back by '. $commenter .' with comments to be revised.'
                    : $commenter . ' has made some comments to System Procedure document ('. $doc->code .').',
                'document_id' => $doc->id,
                'document_type' => 'system_procedure',
                'user_id' => auth()->id()
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            
            return back()->withErrors(['error' => 'Something went wrong. Please try again. '.$e])->withInput();
        }

        // The comment form is closed once the document leaves review/approval, so don't go back to it.
        if ($request->action === 'send_back') {
            $notifier->sentBack($doc, $stage);

            return $notifier->warnIfUnsent(redirect()->route('document.system_procedures')->with('success','Comments saved and document sent back.'));
        }

        return redirect()->back()->with('success','Comments saved.');
    }

    public function acknowledgeReceipt(Document $doc){
        $dist = DocumentDistribution::where('document_id', $doc->id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $dist->update(['received_at' => now()]);

        return redirect()->back()->with('success', 'Document receipt confirmed!');
    }

    public function acknowledgeOrientation(Request $request, Document $doc)
    {
        $request->validate([
            'purge_confirmation' => 'required|accepted'
        ]);

        $dist = DocumentDistribution::where('document_id', $doc->id)
            ->where('user_id', auth()->id())
            ->whereNotNull('received_at')
            ->firstOrFail();

        $dist->update(['oriented_and_retrieved_at' => now()]);

        return redirect()->back()->with('success', 'Orientation and retrieval checklist complete.');
    }
    public function syncDistributionUsers(Request $request, Document $doc)
{
    $request->validate([
        'user_ids' => 'required|array',
        'user_ids.*' => 'exists:users,id'
    ]);

    // Loop through the selected IDs and only add them if they don't exist yet
    foreach ($request->user_ids as $userId) {
        \App\Models\DocumentDistribution::firstOrCreate([
            'document_id' => $doc->id,
            'user_id' => $userId,
        ]);
    }

    return redirect()->back()->with('success', 'Distribution list updated successfully!');
}
}
