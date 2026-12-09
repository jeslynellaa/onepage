<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Document;
use App\Models\Form;
use App\Models\Section;
use App\Models\SupportDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The master list export of each document type is grouped by process and lists the same
 * documents the user sees in that type's list page.
 */
class DocumentListExportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $controller;

    private User $staff;

    private Section $purchasing;

    private Section $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $company->id, 'first_name' => 'Ola', 'last_name' => 'Owner']);
        $this->controller = User::factory()->role('Document Controller')->create(['company_id' => $company->id]);
        $this->staff = User::factory()->create(['company_id' => $company->id]);

        $this->purchasing = Section::factory()->create([
            'company_id' => $company->id, 'section_number' => '01', 'title' => 'Purchasing',
            'process_owner_id' => $this->owner->id,
        ]);
        $this->sales = Section::factory()->create([
            'company_id' => $company->id, 'section_number' => '02', 'title' => 'Sales',
        ]);
    }

    private function form(Section $section, array $attributes): Form
    {
        $this->actingAs($this->owner);

        return Form::create($attributes + [
            'section_id' => $section->id, 'pages' => 1, 'justification' => 'x', 'file_path' => 'forms/a.pdf',
        ]);
    }

    /** @return array<int, array<int, string>> the CSV rows, header first */
    private function csv(User $user, string $route): array
    {
        $response = $this->actingAs($user)->get(route($route, ['format' => 'csv']))->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $body = ltrim($response->streamedContent(), "\xEF\xBB\xBF");

        return array_map('str_getcsv', array_filter(explode("\n", trim($body))));
    }

    public function test_forms_csv_is_grouped_by_process_and_lists_each_form_once(): void
    {
        $this->form($this->sales, ['title' => 'Quotation', 'code' => 'FRM-SAL-01', 'status' => 'Active', 'revision_number' => '0', 'effective_date' => '2026-03-01']);
        $this->form($this->purchasing, ['title' => 'Purchase Request', 'code' => 'FRM-PUR-02', 'status' => 'Active', 'revision_number' => '1']);
        $this->form($this->purchasing, ['title' => 'Supplier Evaluation', 'code' => 'FRM-PUR-01', 'status' => 'Superseded', 'revision_number' => '0']);
        $this->form($this->purchasing, ['title' => 'Supplier Evaluation', 'code' => 'FRM-PUR-01', 'status' => 'Active', 'revision_number' => '1']);
        $this->form($this->purchasing, ['title' => 'Supplier Evaluation', 'code' => 'FRM-PUR-01', 'status' => 'For Review']);

        $rows = $this->csv($this->staff, 'document.forms.export');

        $this->assertSame(['Process No.', 'Process', 'Process Owner', 'Document Code', 'Title', 'Revision No.', 'Effective Date', 'Status', 'Remarks'], $rows[0]);
        $this->assertSame([
            ['01', 'Purchasing', 'Owner, Ola', 'FRM-PUR-01', 'Supplier Evaluation', '1', '', 'Active', 'Revision 2 is under review'],
            ['01', 'Purchasing', 'Owner, Ola', 'FRM-PUR-02', 'Purchase Request', '1', '', 'Active', ''],
            ['02', 'Sales', '', 'FRM-SAL-01', 'Quotation', '0', '01 Mar 2026', 'Active', ''],
        ], array_slice($rows, 1));
    }

    public function test_a_draft_never_issued_is_only_listed_for_the_people_who_can_see_it(): void
    {
        $this->form($this->purchasing, ['title' => 'New Form', 'code' => 'FRM-PUR-09', 'status' => 'Draft']);

        $this->assertCount(1, $this->csv($this->staff, 'document.forms.export'));

        $rows = $this->csv($this->controller, 'document.forms.export');
        $this->assertSame('FRM-PUR-09', $rows[1][3]);
        $this->assertSame('Draft', $rows[1][7]);
    }

    public function test_another_companys_documents_are_not_exported(): void
    {
        $other = Company::factory()->create();
        $otherOwner = User::factory()->create(['company_id' => $other->id]);
        $otherSection = Section::factory()->create(['company_id' => $other->id, 'title' => 'Elsewhere']);
        $this->actingAs($otherOwner);
        Form::create(['section_id' => $otherSection->id, 'title' => 'Secret', 'code' => 'X-01', 'status' => 'Active', 'pages' => 1, 'justification' => 'x', 'file_path' => 'f.pdf']);

        $body = implode("\n", array_map(fn ($row) => implode(',', $row), $this->csv($this->staff, 'document.forms.export')));

        $this->assertStringNotContainsString('Secret', $body);
        $this->assertStringNotContainsString('Elsewhere', $body);
    }

    public function test_titles_that_look_like_formulas_are_neutralised_in_the_csv(): void
    {
        $this->form($this->purchasing, ['title' => '=HYPERLINK("http://x")', 'code' => 'FRM-PUR-01', 'status' => 'Active', 'revision_number' => '0']);

        $rows = $this->csv($this->staff, 'document.forms.export');

        $this->assertSame("'=HYPERLINK(\"http://x\")", $rows[1][4]);
    }

    public function test_system_procedures_and_support_documents_export_too(): void
    {
        $this->actingAs($this->owner);
        Document::create([
            'type' => 'System Procedure', 'title' => 'Purchasing Procedure', 'code' => 'SP-PUR-01',
            'section_id' => $this->purchasing->id, 'revision_number' => '0', 'objective' => 'o', 'scope' => 's', 'status' => 'Active',
        ]);
        SupportDocument::create([
            'title' => 'Work Instruction', 'code' => 'WI-PUR-01', 'section_id' => $this->purchasing->id, 'revision_number' => '0',
            'status' => 'Active', 'pages' => 1, 'justification' => 'x', 'file_path' => 'manuals/a.pdf', 'objective' => 'o', 'scope' => 's',
        ]);

        $this->assertSame('SP-PUR-01', $this->csv($this->staff, 'document.system_procedures.export')[1][3]);
        $this->assertSame('WI-PUR-01', $this->csv($this->staff, 'document.support_document.export')[1][3]);
    }

    public function test_pdf_export_downloads_for_each_type(): void
    {
        $this->form($this->purchasing, ['title' => 'Purchase Request', 'code' => 'FRM-PUR-01', 'status' => 'Active', 'revision_number' => '0']);

        foreach (['document.forms.export', 'document.support_document.export', 'document.system_procedures.export'] as $route) {
            $response = $this->actingAs($this->staff)->get(route($route));
            $response->assertOk();
            $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    public function test_an_unknown_format_is_rejected(): void
    {
        $this->actingAs($this->staff)->get(route('document.forms.export', ['format' => 'xml']))->assertSessionHasErrors('format');
    }

    public function test_guests_cannot_export(): void
    {
        $this->get(route('document.forms.export'))->assertRedirect(route('login'));
    }
}
