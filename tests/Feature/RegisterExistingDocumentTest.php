<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ClientUser;
use App\Models\Company;
use App\Models\Document;
use App\Models\Form;
use App\Models\MsManual;
use App\Models\Section;
use App\Models\SupportDocument;
use App\Models\User;
use App\Services\DocumentWordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;
use ZipArchive;

/**
 * A client moving to OnePage brings documents that were already approved in their previous
 * system. Registering one records its real revision, dates and signatories instead of running
 * it through the workflow, so its approval dates never come after its effective date.
 */
class RegisterExistingDocumentTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $reviewer;

    private User $approver;

    private User $controller;

    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Company::factory()->create(['id' => 1]); // the host company
        $this->company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $this->company->id, 'signature_path' => 'signatures/owner.png']);
        $this->reviewer = User::factory()->create(['company_id' => $this->company->id, 'signature_path' => 'signatures/reviewer.png']);
        $this->approver = User::factory()->create(['company_id' => $this->company->id, 'signature_path' => 'signatures/approver.png']);
        $this->controller = User::factory()->role('Document Controller')->create(['company_id' => $this->company->id]);

        $this->section = Section::factory()->create([
            'company_id' => $this->company->id,
            'process_owner_id' => $this->owner->id,
            'reviewer_id' => $this->reviewer->id,
            'approver_id' => $this->approver->id,
        ]);
    }

    private function registration(array $overrides = []): array
    {
        return array_merge([
            'register_existing' => '1',
            'revision_number' => '3',
            'prepared_by' => $this->owner->id,
            'prepared_at' => '2024-02-20',
            'reviewed_by' => $this->reviewer->id,
            'reviewed_at' => '2024-03-01',
            'approved_by' => $this->approver->id,
            'approved_at' => '2024-03-12',
            'effective_date' => '2024-04-01',
        ], $overrides);
    }

    private function procedure(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Purchasing',
            'code' => 'SP-PUR-01',
            'section_id' => $this->section->id,
            'objective' => 'To buy approved goods.',
            'justification' => 'Brought over from the previous system',
            'scope' => 'All purchases.',
            'type' => 'System Procedures',
            'procedure_steps_json' => json_encode([[
                'responsibility' => 'Buyer',
                'activities' => 'Raise a purchase order',
                'note' => '',
                'interfaces_input' => [],
                'interfaces_output' => [],
            ]]),
            'definition_of_terms_json' => '[]',
        ], $overrides);
    }

    private function upload(array $fields): array
    {
        return array_merge([
            'section_id' => $this->section->id,
            'pages' => 2,
            'justification' => 'Brought over from the previous system',
            'file' => UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'),
        ], $fields);
    }

    public function test_document_controller_registers_a_system_procedure_with_its_real_dates_and_signatories(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $doc = Document::where('code', 'SP-PUR-01')->sole();
        $this->assertSame('Active', $doc->status);
        $this->assertSame('3', (string) $doc->revision_number);
        $this->assertSame('2024-04-01', substr((string) $doc->effective_date, 0, 10));

        $signatories = $doc->signatories();
        foreach ([
            'prepared' => [$this->owner, '2024-02-20'],
            'reviewed' => [$this->reviewer, '2024-03-01'],
            'approved' => [$this->approver, '2024-03-12'],
        ] as $stage => [$person, $date]) {
            $this->assertTrue($signatories[$stage]['user']->is($person), "$stage signatory");
            $this->assertSame($date, $signatories[$stage]['log']->performed_at->toDateString(), "$stage date");
            $this->assertTrue($signatories[$stage]['recorded'], "$stage recorded");
            $this->assertSame($this->controller->id, $signatories[$stage]['log']->recorded_by_user_id);
        }

        $logs = ActivityLog::where('document_type', 'system_procedure')->where('document_id', $doc->id)->pluck('action');
        $this->assertNotContains('created draft', $logs);
        $this->assertContains('registered existing document', $logs);
        $this->assertNull(ActivityLog::where('action', 'registered existing document')->sole()->recorded_by_user_id);
    }

    public function test_pdf_and_word_show_a_note_instead_of_the_e_signatures(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration())
            ->assertSessionHasNoErrors();
        $doc = Document::where('code', 'SP-PUR-01')->sole();

        $data = null;
        View::composer('pdf.system_procedure', function ($view) use (&$data) {
            $data ??= $view->getData();
        });
        $this->get(route('document.system_procedures.sp_preview', $doc))->assertOk();
        $html = view('pdf.system_procedure', $data)->render();

        $this->assertSame(3, substr_count($html, '(signed prior to OnePage)'));
        $this->assertStringNotContainsString('(e-signed)', $html);
        $this->assertStringContainsString('March 12, 2024', $html);

        $zip = new ZipArchive;
        $zip->open(app(DocumentWordService::class)->generate($doc->fresh()));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertSame(3, substr_count($xml, '(signed prior to OnePage)'));
        $this->assertStringNotContainsString('(e-signed)', $xml);
    }

    public function test_an_assigned_consultant_can_register_inside_the_clients_space(): void
    {
        $consultant = User::factory()->create(['company_id' => 1]);
        ClientUser::create(['user_id' => $consultant->id, 'company_id' => $this->company->id, 'status' => 'active']);

        $this->actingAs($consultant)
            ->withSession(['active_client_id' => $this->company->id])
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration())
            ->assertSessionHasNoErrors();

        $doc = Document::withoutGlobalScopes()->where('code', 'SP-PUR-01')->sole();
        $this->assertSame('Active', $doc->status);
        $this->assertSame($this->company->id, $doc->company_id);
    }

    public function test_the_option_is_shown_only_to_people_who_can_use_it(): void
    {
        $this->actingAs($this->controller)
            ->get(route('document.system_procedures.create'))
            ->assertOk()
            ->assertSee('This document is already approved and in force');

        $this->actingAs($this->owner)
            ->get(route('document.system_procedures.create'))
            ->assertOk()
            ->assertDontSee('This document is already approved and in force');

        foreach (['document.support_document.create', 'document.forms.create', 'document.ms_manual.create'] as $route) {
            $this->actingAs($this->controller)->get(route($route))->assertOk()
                ->assertSee('This document is already approved and in force');
            $this->actingAs($this->owner)->get(route($route))->assertOk()
                ->assertDontSee('This document is already approved and in force');
        }
    }

    public function test_a_process_owner_cannot_register_an_existing_document(): void
    {
        $this->actingAs($this->owner)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration())
            ->assertForbidden();

        $this->assertSame(0, Document::count());
    }

    public function test_dates_must_run_prepared_reviewed_approved_effective_and_not_be_in_the_future(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration([
                'reviewed_at' => '2024-02-01', // before it was prepared
                'approved_at' => '2024-05-01', // after it took effect
            ]))
            ->assertSessionHasErrors(['prepared_at', 'approved_at']);

        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration([
                'effective_date' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors(['effective_date']);

        $this->assertSame(0, Document::count());
    }

    public function test_revision_must_be_a_whole_number_and_signatories_must_be_in_the_company(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration([
                'revision_number' => 'B',
                'approved_by' => $outsider->id,
            ]))
            ->assertSessionHasErrors(['revision_number', 'approved_by']);
    }

    public function test_a_signatory_who_left_before_onepage_is_named_without_an_account(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration([
                'approved_by' => 'none',
                'approved_name' => 'Maria Santos',
                'approved_position' => 'Former General Manager',
                // Typed for a stage that then went back to a real user: ignored.
                'reviewed_name' => 'Someone Else',
            ]))
            ->assertSessionHasNoErrors();
        $doc = Document::where('code', 'SP-PUR-01')->sole();

        $approved = $doc->signatories()['approved'];
        $this->assertNull($approved['user']);
        $this->assertSame('Maria Santos', $approved['name']);
        $this->assertSame('Former General Manager', $approved['position']);
        $this->assertTrue($approved['recorded']);
        $this->assertSame('2024-03-12', $approved['log']->performed_at->toDateString());
        $this->assertSame($this->controller->id, $approved['log']->user_id);
        $this->assertNull($doc->signatories()['reviewed']['log']->signatory_name);

        $data = null;
        View::composer('pdf.system_procedure', function ($view) use (&$data) {
            $data ??= $view->getData();
        });
        $this->get(route('document.system_procedures.sp_preview', $doc))->assertOk();
        $html = view('pdf.system_procedure', $data)->render();
        $this->assertStringContainsString('Maria Santos', $html);
        $this->assertStringContainsString('Former General Manager', $html);
        $this->assertSame(3, substr_count($html, '(signed prior to OnePage)'));

        $zip = new ZipArchive;
        $zip->open(app(DocumentWordService::class)->generate($doc->fresh()));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        $this->assertStringContainsString('Maria Santos', $xml);

        $this->get(route('activity.index'))
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertSee('no OnePage account');
    }

    public function test_a_signatory_without_an_account_needs_a_name(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration([
                'reviewed_by' => 'none',
                'reviewed_name' => '  ',
            ]))
            ->assertSessionHasErrors('reviewed_name');

        $this->assertSame(0, Document::count());
    }

    public function test_a_code_already_in_onepage_cannot_be_registered_again(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration())
            ->assertSessionHasNoErrors();

        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration(['revision_number' => '4']))
            ->assertSessionHasErrors(['code']);

        $this->assertSame(1, Document::count());
    }

    public function test_a_normal_new_draft_takes_no_revision_or_effective_date_from_the_request(): void
    {
        $this->actingAs($this->owner)
            ->post(route('document.system_procedures.store'), $this->procedure([
                'revision_number' => '7',
                'effective_date' => '2020-01-01',
            ]))
            ->assertSessionHasNoErrors();

        $doc = Document::sole();
        $this->assertSame('Draft', $doc->status);
        $this->assertNull($doc->revision_number);
        $this->assertNull($doc->effective_date);
    }

    public function test_the_next_revision_after_a_registered_one_is_numbered_from_it(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration())
            ->assertSessionHasNoErrors();

        $this->actingAs($this->owner);
        $next = Document::create([
            'type' => 'System Procedures',
            'title' => 'Purchasing',
            'code' => 'SP-PUR-01',
            'section_id' => $this->section->id,
            'objective' => 'x',
            'scope' => 'x',
            'status' => 'For Approval',
        ]);

        $this->actingAs($this->approver)
            ->put(route('document.system_procedures.approveOrNot', $next), ['decision' => 'pass'])
            ->assertSessionHasNoErrors();

        $this->assertSame('4', (string) $next->fresh()->revision_number);
    }

    public function test_support_document_and_form_register_the_same_way(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.support_document.store'), $this->upload([
                'title' => 'Supplier List',
                'code' => 'SD-PUR-01',
                'objective' => 'x',
                'scope' => 'x',
            ]) + $this->registration())
            ->assertSessionHasNoErrors();

        $this->actingAs($this->controller)
            ->post(route('document.forms.store'), $this->upload([
                'title' => 'Purchase Request',
                'code' => 'F-PUR-01',
            ]) + $this->registration(['revision_number' => '0']))
            ->assertSessionHasNoErrors();

        foreach ([[SupportDocument::sole(), 'support_document', '3'], [Form::sole(), 'form', '0']] as [$doc, $type, $revision]) {
            $this->assertSame('Active', $doc->status);
            $this->assertSame($revision, (string) $doc->revision_number);
            $this->assertSame('2024-04-01', substr((string) $doc->effective_date, 0, 10));

            $approved = ActivityLog::where('document_type', $type)->where('document_id', $doc->id)->where('action', 'approved')->sole();
            $this->assertSame($this->approver->id, $approved->user_id);
            $this->assertSame('2024-03-12', $approved->performed_at->toDateString());
            $this->assertTrue($approved->isRecorded());
        }
    }

    public function test_ms_manual_registers_its_revision_and_dates_without_signatories(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.ms_manual.store'), [
                'title' => 'Context of the Organization',
                'section_number' => '4',
                'pages' => 3,
                'justification' => 'Brought over from the previous system',
                'file' => UploadedFile::fake()->create('manual.pdf', 20, 'application/pdf'),
                'register_existing' => '1',
                'revision_number' => '2',
                'approved_at' => '2024-03-12',
                'effective_date' => '2024-04-01',
            ])
            ->assertSessionHasNoErrors();

        $manual = MsManual::sole();
        $this->assertSame('Active', $manual->status);
        $this->assertSame('2', (string) $manual->revision_number);
        $this->assertSame('2024-04-01', $manual->effective_date->toDateString());

        $log = ActivityLog::where('document_type', 'ms_manual')->where('document_id', $manual->id)->sole();
        $this->assertSame('registered existing document', $log->action);
        $this->assertStringContainsString('approved 12 Mar 2024', $log->description);
    }

    public function test_recorded_steps_are_left_out_of_the_dashboard_cycle_times(): void
    {
        $this->actingAs($this->controller)
            ->post(route('document.system_procedures.store'), $this->procedure() + $this->registration())
            ->assertSessionHasNoErrors();

        $this->actingAs($this->controller)
            ->get(route('activity.index'))
            ->assertOk()
            ->assertSee('recorded by '.$this->controller->first_name);

        // A procedure that went through review in OnePage, taking 10 hours.
        $this->actingAs($this->owner);
        $live = Document::create([
            'type' => 'System Procedures', 'title' => 'Hiring', 'code' => 'SP-HR-01',
            'section_id' => $this->section->id, 'objective' => 'x', 'scope' => 'x', 'status' => 'For Approval',
        ]);
        foreach (['submitted for review' => 10, 'review passed' => 0] as $action => $hoursAgo) {
            ActivityLog::create([
                'action' => $action, 'description' => $action, 'document_id' => $live->id,
                'document_type' => 'system_procedure', 'user_id' => $this->owner->id,
                'created_at' => now()->subHours($hoursAgo),
            ]);
        }

        // The registered procedure's steps were all entered at once; counting them would halve it.
        $this->actingAs($this->controller)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalLifecycleHours', fn ($hours) => abs($hours - 10) < 0.1);
    }
}
