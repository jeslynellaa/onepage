<?php

namespace App\Http\Controllers;

use App\Mail\ActionAssignedMail;
use App\Mail\RiskEscalatedMail;
use App\Models\ActivityLog;
use App\Models\Risk;
use App\Models\RiskMatrixSetting;
use App\Models\RiskTreatment;
use App\Models\Section;
use App\Models\SoarEntry;
use App\Models\User;
use App\Services\RiskReferenceGenerator;
use App\Services\RiskScoringService;
use App\Support\CompanyContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RiskController extends Controller
{
    public function index(Request $request)
    {
        $query = Risk::with(['section.processOwner', 'assessments'])
            ->withCount('treatments')
            ->latest('raised_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('section')) {
            $query->where('section_id', $request->input('section'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('raised_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('raised_at', '<=', $request->input('date_to'));
        }

        $risks = $query->paginate(20)->withQueryString();

        // level isn't a stored column on risks (it lives on risk_assessments),
        // so a level filter is applied in-memory against the latest assessment.
        if ($request->filled('level')) {
            $risks->setCollection(
                $risks->getCollection()->filter(
                    fn (Risk $risk) => optional($risk->latestAssessment())->level === $request->input('level')
                )->values()
            );
        }

        $sections = Section::where('company_id', CompanyContext::id())->orderBy('section_number')->get();

        return view('risk.index', compact('risks', 'sections'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create', Risk::class), 403);

        $sections = Section::where('company_id', CompanyContext::id())->orderBy('section_number')->get();
        $matrix = $this->matrixSettings();

        $fromSoar = request('from_soar') ? SoarEntry::find(request('from_soar')) : null;

        return view('risk.create', compact('sections', 'matrix', 'fromSoar'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create', Risk::class), 403);

        $validated = $request->validate(array_merge([
            'type' => 'required|in:risk,opportunity',
            'section_id' => 'nullable|exists:sections,id',
            'description' => 'required|string',
            'cause' => 'nullable|string',
            'context' => 'nullable|string',
            'remarks' => 'nullable|string',
            'soar_entry_id' => 'nullable|exists:soar_entries,id',
            'likelihood' => 'nullable|integer|min:1|max:5',
        ], $this->consequenceValidationRules(), $this->targetRatingValidationRules()));

        DB::beginTransaction();

        try {
            $companyId = CompanyContext::id();
            $referenceNo = (new RiskReferenceGenerator)->next($companyId);

            $soarEntryId = $validated['soar_entry_id'] ?? null;
            unset($validated['soar_entry_id']);
            $likelihood = $validated['likelihood'] ?? null;
            unset($validated['likelihood']);
            $consequenceRatings = $this->extractConsequenceRatings($validated);
            $targetAttributes = $this->computeTargetRating($validated);

            $risk = Risk::create(array_merge($validated, $targetAttributes, [
                'reference_no' => $referenceNo,
                'status' => 'Open',
            ]));

            if ($soarEntryId) {
                $risk->soarEntries()->attach($soarEntryId);
            }

            if ($likelihood && collect($consequenceRatings)->filter()->isNotEmpty()) {
                $this->recordAssessment($risk, 'inherent', $likelihood, $consequenceRatings, $request->input('assessment_remarks'));
                $risk->update(['status' => 'Under Assessment']);
            }

            ActivityLog::create([
                'action' => 'created',
                'description' => "Risk/opportunity ({$risk->reference_no}) has been raised.",
                'document_id' => $risk->id,
                'document_type' => 'risk',
                'user_id' => auth()->id(),
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        return redirect()->route('risk.index')->with('success', "Risk {$risk->reference_no} has been created.");
    }

    public function show(Risk $risk)
    {
        abort_unless(auth()->user()->can('view', $risk), 403);

        $risk->load(['section.processOwner', 'assessments' => fn ($q) => $q->orderByDesc('assessed_at'), 'treatments.responsible', 'soarEntries', 'logs.user']);

        $matrix = $this->matrixSettings();
        $users = User::where('company_id', CompanyContext::id())->orderBy('last_name')->get();

        return view('risk.show', compact('risk', 'matrix', 'users'));
    }

    public function edit(Risk $risk)
    {
        abort_unless(auth()->user()->can('update', $risk), 403);

        $sections = Section::where('company_id', CompanyContext::id())->orderBy('section_number')->get();
        $matrix = $this->matrixSettings();

        return view('risk.edit', compact('risk', 'sections', 'matrix'));
    }

    public function update(Request $request, Risk $risk)
    {
        abort_unless(auth()->user()->can('update', $risk), 403);

        $validated = $request->validate(array_merge([
            'type' => 'required|in:risk,opportunity',
            'section_id' => 'nullable|exists:sections,id',
            'description' => 'required|string',
            'cause' => 'nullable|string',
            'context' => 'nullable|string',
            'remarks' => 'nullable|string',
        ], $this->targetRatingValidationRules()));

        $targetAttributes = $this->computeTargetRating($validated);

        $risk->update(array_merge($validated, $targetAttributes));

        ActivityLog::create([
            'action' => 'updated',
            'description' => "Risk ({$risk->reference_no}) details have been updated.",
            'document_id' => $risk->id,
            'document_type' => 'risk',
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('risk.show', $risk)->with('success', 'Risk updated.');
    }

    public function destroy(Request $request, Risk $risk)
    {
        abort_unless(auth()->user()->can('delete', $risk), 403);

        $validated = $request->validate([
            'delete_justification' => 'required|string|min:10',
        ]);

        $risk->update([
            'status' => 'Archived',
            'delete_justification' => $validated['delete_justification'],
        ]);

        ActivityLog::create([
            'action' => 'archived',
            'description' => "Risk ({$risk->reference_no}) has been archived: {$validated['delete_justification']}",
            'document_id' => $risk->id,
            'document_type' => 'risk',
            'user_id' => auth()->id(),
        ]);

        $risk->delete();

        return redirect()->route('risk.index')->with('success', 'Risk archived.');
    }

    public function storeAssessment(Request $request, Risk $risk)
    {
        abort_unless(auth()->user()->can('assess', $risk), 403);

        $validated = $request->validate(array_merge([
            'stage' => 'required|in:inherent,residual',
            'likelihood' => 'required|integer|min:1|max:5',
            'remarks' => 'nullable|string',
        ], $this->consequenceValidationRules()));

        $consequenceRatings = $this->extractConsequenceRatings($validated);

        if (collect($consequenceRatings)->filter()->isEmpty()) {
            return back()->withErrors(['consequence_ratings' => 'Rate at least one consequence category (or mark it NE if it truly has no effect).'])->withInput();
        }

        $this->recordAssessment($risk, $validated['stage'], $validated['likelihood'], $consequenceRatings, $validated['remarks'] ?? null);

        if ($risk->status === 'Open') {
            $risk->update(['status' => 'Under Assessment']);
        }

        return redirect()->route('risk.show', $risk)->with('success', ucfirst($validated['stage']).' assessment recorded.');
    }

    public function storeTreatment(Request $request, Risk $risk)
    {
        abort_unless(auth()->user()->can('treat', $risk), 403);

        $validated = $request->validate([
            'option' => 'required|in:avoid,reduce,transfer,accept,pursue',
            'action' => 'required|string',
            'responsible_id' => 'nullable|exists:users,id',
            'target_date' => 'nullable|date',
        ]);

        $treatment = $risk->treatments()->create(array_merge($validated, ['status' => 'Open']));

        if (in_array($risk->status, ['Open', 'Under Assessment'], true)) {
            $risk->update(['status' => 'Under Treatment']);
        }

        ActivityLog::create([
            'action' => 'treatment added',
            'description' => "Treatment action added to risk ({$risk->reference_no}).",
            'document_id' => $risk->id,
            'document_type' => 'risk',
            'user_id' => auth()->id(),
        ]);

        // Skip users who can't open Risk Management yet — the link would 403.
        if ($treatment->responsible?->can('risk-access')) {
            Mail::to($treatment->responsible->email)->send(new ActionAssignedMail($treatment));
        }

        return redirect()->route('risk.show', $risk)->with('success', 'Treatment action added.')->with('treatment_id', $treatment->id);
    }

    public function updateTreatmentStatus(Request $request, Risk $risk, RiskTreatment $treatment)
    {
        abort_unless(auth()->user()->can('treat', $risk), 403);

        $validated = $request->validate([
            'status' => 'required|in:Open,In Progress,For Verification,Closed',
        ]);

        $treatment->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'For Verification' ? now() : $treatment->completed_at,
        ]);

        if ($validated['status'] === 'For Verification') {
            $risk->update(['status' => 'For Verification']);
        }

        return redirect()->route('risk.show', $risk)->with('success', 'Treatment status updated.');
    }

    public function verifyTreatment(Request $request, Risk $risk, RiskTreatment $treatment)
    {
        abort_unless(auth()->user()->can('verify', $risk), 403);

        $validated = $request->validate([
            'effectiveness' => 'required|in:Effective,Not Effective,Partially Effective',
            'verification_remarks' => 'nullable|string',
        ]);

        $treatment->update([
            'status' => 'Closed',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'effectiveness' => $validated['effectiveness'],
            'verification_remarks' => $validated['verification_remarks'] ?? null,
        ]);

        ActivityLog::create([
            'action' => 'treatment verified',
            'description' => "Treatment on risk ({$risk->reference_no}) verified as {$validated['effectiveness']}.",
            'document_id' => $risk->id,
            'document_type' => 'risk',
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('risk.show', $risk)->with('success', 'Treatment verified.');
    }

    public function close(Risk $risk)
    {
        abort_unless(auth()->user()->can('close', $risk), 403);

        if ($risk->treatments()->where('status', '!=', 'Closed')->exists()) {
            return back()->withErrors(['error' => 'All treatments must be verified and closed before the risk can be closed.']);
        }

        $risk->update(['status' => 'Closed']);

        ActivityLog::create([
            'action' => 'closed',
            'description' => "Risk ({$risk->reference_no}) has been closed.",
            'document_id' => $risk->id,
            'document_type' => 'risk',
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('risk.show', $risk)->with('success', 'Risk closed.');
    }

    public function history(Risk $risk)
    {
        abort_unless(auth()->user()->can('viewRevisionHistory', $risk), 403);

        $risk->load(['assessments' => fn ($q) => $q->orderByDesc('assessed_at')->with('assessedBy')]);

        return view('risk.history', compact('risk'));
    }

    /**
     * @param  array<string, int|null>  $consequenceRatings  keyed by RiskScoringService::CONSEQUENCE_CATEGORIES
     */
    private function recordAssessment(Risk $risk, string $stage, int $likelihood, array $consequenceRatings, ?string $remarks): void
    {
        $matrix = $this->matrixSettings();
        $scoring = (new RiskScoringService)->score($likelihood, $consequenceRatings, $matrix);

        $assessment = $risk->assessments()->create(array_merge($consequenceRatings, [
            'stage' => $stage,
            'likelihood' => $likelihood,
            'consequence_rating' => $scoring['consequence_rating'],
            'rating' => $scoring['rating'],
            'level' => $scoring['level'],
            'assessed_by' => auth()->id(),
            'assessed_at' => now(),
            'remarks' => $remarks,
        ]));

        ActivityLog::create([
            'action' => 'assessed',
            'description' => "{$stage} assessment recorded for risk ({$risk->reference_no}): {$scoring['level']} ({$scoring['rating']}).",
            'document_id' => $risk->id,
            'document_type' => 'risk',
            'user_id' => auth()->id(),
        ]);

        if ($scoring['level'] === 'High') {
            $assessment->setRelation('risk', $risk);

            User::where('company_id', CompanyContext::id())
                ->where('role', 'Top Management')
                ->get()
                ->filter(fn (User $manager) => $manager->can('risk-access'))
                ->each(fn (User $manager) => Mail::to($manager->email)->send(new RiskEscalatedMail($assessment)));
        }
    }

    private function consequenceValidationRules(): array
    {
        $rules = ['consequence_ratings' => 'nullable|array'];

        foreach (array_keys(RiskScoringService::CONSEQUENCE_CATEGORIES) as $key) {
            $rules["consequence_ratings.{$key}"] = 'nullable|in:1,3,5';
        }

        return $rules;
    }

    private function targetRatingValidationRules(): array
    {
        return [
            'target_likelihood' => 'nullable|integer|min:1|max:5',
            'target_consequence' => 'nullable|in:1,3,5',
        ];
    }

    /**
     * Pulls the 7-key consequence-ratings array out of $validated (removing the raw
     * 'consequence_ratings' key, which isn't a column on any table itself).
     *
     * @return array<string, int|null>
     */
    private function extractConsequenceRatings(array &$validated): array
    {
        $ratings = collect(RiskScoringService::CONSEQUENCE_CATEGORIES)
            ->keys()
            ->mapWithKeys(fn (string $key) => [$key => $validated['consequence_ratings'][$key] ?? null])
            ->all();

        unset($validated['consequence_ratings']);

        return $ratings;
    }

    /**
     * Derives the risks.target_* columns from the raw target_likelihood/target_consequence
     * inputs (removing both from $validated, since only target_likelihood is itself a
     * real column — target_consequence is just the single-value input used to compute it).
     */
    private function computeTargetRating(array &$validated): array
    {
        $targetLikelihood = $validated['target_likelihood'] ?? null;
        $targetConsequence = $validated['target_consequence'] ?? null;
        unset($validated['target_likelihood'], $validated['target_consequence']);

        if (! $targetLikelihood || ! $targetConsequence) {
            return [
                'target_likelihood' => null,
                'target_consequence_rating' => null,
                'target_rating' => null,
                'target_level' => null,
            ];
        }

        $scoring = (new RiskScoringService)->score((int) $targetLikelihood, ['target' => (int) $targetConsequence], $this->matrixSettings());

        return [
            'target_likelihood' => (int) $targetLikelihood,
            'target_consequence_rating' => $scoring['consequence_rating'],
            'target_rating' => $scoring['rating'],
            'target_level' => $scoring['level'],
        ];
    }

    private function matrixSettings(): RiskMatrixSetting
    {
        return RiskMatrixSetting::firstOrCreate([], [
            'likelihood_labels' => RiskScoringService::defaultLabels(),
            'severity_labels' => RiskScoringService::defaultSeverityLabels(),
            'band_thresholds' => RiskScoringService::defaultBandThresholds(),
        ]);
    }
}
