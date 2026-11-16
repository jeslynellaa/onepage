<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Document;
use App\Models\Form;
use App\Models\Section;
use App\Models\SupportDocument;
use App\Models\User;
use App\Services\DocumentPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Active revision stays the one everyone finds and opens. A newer revision in progress is
 * announced to all staff, but only the people working on it can open the draft.
 */
class RevisionVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $reviewer;

    private User $approver;

    private User $controller;

    private User $staff;

    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $company->id]);
        $this->reviewer = User::factory()->create(['company_id' => $company->id]);
        $this->approver = User::factory()->create(['company_id' => $company->id]);
        $this->controller = User::factory()->role('Document Controller')->create(['company_id' => $company->id]);
        $this->staff = User::factory()->create(['company_id' => $company->id]);

        $this->section = Section::factory()->create([
            'company_id' => $company->id,
            'process_owner_id' => $this->owner->id,
            'reviewer_id' => $this->reviewer->id,
            'approver_id' => $this->approver->id,
        ]);
    }

    private function makeProcedure(string $status, string $revision = '0', string $code = 'SP-PUR-01'): Document
    {
        $this->actingAs($this->owner);

        return Document::create([
            'type' => 'System Procedure',
            'title' => 'Supplier Evaluation',
            'code' => $code,
            'section_id' => $this->section->id,
            'revision_number' => $revision,
            'objective' => 'Objective',
            'scope' => 'Scope',
            'status' => $status,
        ]);
    }

    private function listFor(User $user): array
    {
        return $this->actingAs($user)
            ->getJson('/section/documents?sectionId='.$this->section->id)
            ->assertOk()
            ->json('items');
    }

    public function test_staff_see_the_active_revision_and_a_notice_without_a_link_to_the_draft(): void
    {
        $active = $this->makeProcedure('Active', '2');
        $this->makeProcedure('For Review', '');

        $items = $this->listFor($this->staff);

        $this->assertCount(2, $items);
        $this->assertSame('current', $items[0]['kind']);
        $this->assertSame($active->id, $items[0]['id']);
        $this->assertSame('notice', $items[1]['kind']);
        $this->assertSame('Revision 3 is under review', $items[1]['revision_notice']);
        $this->assertArrayNotHasKey('viewUrl', $items[1]);
    }

    public function test_people_working_on_the_revision_get_it_as_its_own_row(): void
    {
        $active = $this->makeProcedure('Active', '2');
        $draft = $this->makeProcedure('For Review', '');

        foreach ([$this->owner, $this->reviewer, $this->controller] as $user) {
            $items = $this->listFor($user);

            $this->assertSame($active->id, $items[0]['id']);
            $this->assertFalse($items[0]['can']['edit'], 'no second revision while one is open');
            $this->assertSame('revision', $items[1]['kind']);
            $this->assertSame($draft->id, $items[1]['id']);
            $this->assertSame(route('document.system_procedures.view_pdf', $draft->id), $items[1]['viewUrl']);
        }

        $this->assertTrue($this->listFor($this->reviewer)[1]['can']['review']);
    }

    public function test_a_document_never_issued_is_hidden_from_staff(): void
    {
        $this->makeProcedure('Draft', '0', 'SP-NEW-01');

        $this->assertSame([], $this->listFor($this->staff));
        $this->assertCount(1, $this->listFor($this->owner));
    }

    public function test_a_turned_down_revision_is_not_announced_to_staff(): void
    {
        $this->makeProcedure('Active', '2');
        $this->makeProcedure('Not Approved', '');

        $this->assertCount(1, $this->listFor($this->staff));
        $this->assertSame('Revision 3 was not approved', $this->listFor($this->owner)[1]['revision_notice']);
    }

    public function test_staff_opening_a_draft_are_sent_to_the_revision_in_force(): void
    {
        $active = $this->makeProcedure('Active', '2');
        $draft = $this->makeProcedure('For Approval', '');

        $this->actingAs($this->staff)
            ->get(route('document.system_procedures.view_pdf', $draft))
            ->assertRedirect(route('document.system_procedures.view_pdf', $active));

        $this->actingAs($this->staff)
            ->get(route('document.system_procedures.sp_preview', $draft))
            ->assertRedirect(route('document.system_procedures.sp_preview', $active));

        $this->actingAs($this->approver)
            ->get(route('document.system_procedures.view_pdf', $draft))
            ->assertOk();
    }

    public function test_staff_cannot_open_a_draft_that_has_never_been_issued(): void
    {
        $draft = $this->makeProcedure('Draft');

        $this->actingAs($this->staff)
            ->get(route('document.system_procedures.view_pdf', $draft))
            ->assertForbidden();
    }

    public function test_superseded_revisions_are_open_only_to_the_document_controller(): void
    {
        $old = $this->makeProcedure('Superseded', '1');
        $active = $this->makeProcedure('Active', '2');

        foreach ([$this->staff, $this->owner] as $user) {
            $this->actingAs($user)
                ->get(route('document.system_procedures.view_pdf', $old))
                ->assertRedirect(route('document.system_procedures.view_pdf', $active));
        }

        $this->actingAs($this->controller)
            ->get(route('document.system_procedures.view_pdf', $old))
            ->assertOk()
            ->assertSee('has been superseded and is no longer in force')
            ->assertSee(route('document.system_procedures.view_pdf', $active), false);
    }

    public function test_the_active_page_tells_staff_a_revision_is_in_progress_without_linking_it(): void
    {
        $active = $this->makeProcedure('Active', '2');
        $draft = $this->makeProcedure('Draft', '');
        $draftUrl = route('document.system_procedures.view_pdf', $draft);

        $this->actingAs($this->staff)
            ->get(route('document.system_procedures.view_pdf', $active))
            ->assertOk()
            ->assertSee('Revision 3 of this document is being drafted')
            ->assertSee('Rev 2 stays in force until the new revision is issued')
            ->assertDontSee($draftUrl, false);

        $this->actingAs($this->owner)
            ->get(route('document.system_procedures.view_pdf', $active))
            ->assertSee('Open the revision in progress')
            ->assertSee($draftUrl, false);
    }

    public function test_the_draft_page_says_it_is_not_in_force_and_links_the_current_one(): void
    {
        $active = $this->makeProcedure('Active', '2');
        $draft = $this->makeProcedure('For Review', '');

        $this->actingAs($this->reviewer)
            ->get(route('document.system_procedures.view_pdf', $draft))
            ->assertSee('This revision is under review and is not in force.')
            ->assertSee(route('document.system_procedures.view_pdf', $active), false);
    }

    public function test_approving_keeps_the_old_revision_in_force_until_the_new_one_is_issued(): void
    {
        $active = $this->makeProcedure('Active', '2');
        $draft = $this->makeProcedure('For Approval', '');

        $this->actingAs($this->approver)
            ->put(route('document.system_procedures.approveOrNot', $draft), ['decision' => 'pass'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Active', $active->fresh()->status);
        $this->assertSame('Pending Code', $draft->fresh()->status);
        $this->assertSame('Revision 3 is approved and about to be issued', $this->listFor($this->staff)[1]['revision_notice']);

        $this->actingAs($this->controller)
            ->put(route('document.system_procedures.assignCode', $draft), ['document_code' => 'SP-PUR-01', 'revision_number' => '3'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Superseded', $active->fresh()->status);
        $this->assertSame('Active', $draft->fresh()->status);
        $this->assertSame(now()->toDateString(), $draft->fresh()->effective_date);

        $items = $this->listFor($this->staff);
        $this->assertCount(1, $items);
        $this->assertSame($draft->id, $items[0]['id']);
    }

    public function test_pdfs_of_revisions_not_in_force_are_watermarked(): void
    {
        $this->actingAs($this->owner);
        $pdfText = fn (Document $doc) => $this->pdfContent(app(DocumentPdfService::class)->generate($doc)->output());

        $this->assertStringContainsString('DRAFT - NOT FOR USE', $pdfText($this->makeProcedure('Draft', '', 'SP-A')));
        $this->assertStringContainsString('SUPERSEDED', $pdfText($this->makeProcedure('Superseded', '1', 'SP-B')));

        $active = $pdfText($this->makeProcedure('Active', '2', 'SP-C'));
        $this->assertStringNotContainsString('NOT FOR USE', $active);
        $this->assertStringNotContainsString('SUPERSEDED', $active);
    }

    public function test_support_documents_and_forms_follow_the_same_rules(): void
    {
        $this->actingAs($this->owner);
        $base = ['section_id' => $this->section->id, 'pages' => 1, 'justification' => 'x', 'file_path' => 'manuals/a.pdf'];

        $activeSupport = SupportDocument::create($base + ['title' => 'WI', 'code' => 'WI-01', 'status' => 'Active', 'revision_number' => '0', 'objective' => 'o', 'scope' => 's']);
        $draftSupport = SupportDocument::create($base + ['title' => 'WI', 'code' => 'WI-01', 'status' => 'Draft', 'objective' => 'o', 'scope' => 's']);
        $activeForm = Form::create($base + ['title' => 'PR', 'code' => 'FRM-01', 'status' => 'Active', 'revision_number' => '0']);
        $draftForm = Form::create($base + ['title' => 'PR', 'code' => 'FRM-01', 'status' => 'For Review']);

        $this->actingAs($this->staff)
            ->get(route('document.support_document.view', $draftSupport))
            ->assertRedirect(route('document.support_document.view', $activeSupport));
        $this->actingAs($this->staff)
            ->get(route('document.forms.view', $draftForm))
            ->assertRedirect(route('document.forms.view', $activeForm));

        $support = $this->actingAs($this->staff)->getJson('/section/sp/documents?sectionId='.$this->section->id)->json('items');
        $this->assertSame(['current', 'notice'], array_column($support, 'kind'));
        $this->assertSame('Revision 1 is being drafted', $support[1]['revision_notice']);

        $forms = $this->actingAs($this->reviewer)->getJson('/section/form/documents?sectionId='.$this->section->id)->json('items');
        $this->assertSame(['current', 'revision'], array_column($forms, 'kind'));
        $this->assertTrue($forms[1]['can']['review']);
    }

    /** The PDF's page content, with its compressed streams inflated. */
    private function pdfContent(string $pdf): string
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);

        return implode("\n", array_map(fn ($s) => @gzuncompress($s) ?: $s, $streams[1]));
    }
}
