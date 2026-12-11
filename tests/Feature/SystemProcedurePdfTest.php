<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Document;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class SystemProcedurePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_renders_when_section_signatories_are_not_set(): void
    {
        $company = Company::factory()->create();
        $owner = User::factory()->create(['company_id' => $company->id]);
        $section = Section::factory()->create([
            'company_id' => $company->id,
            'process_owner_id' => $owner->id,
            'reviewer_id' => null,
            'approver_id' => null,
        ]);

        $this->actingAs($owner);
        $doc = Document::create([
            'type' => 'System Procedure',
            'title' => 'Objectives, Targets, and Programs Setting',
            'code' => 'SP-OBJ-01',
            'section_id' => $section->id,
            'revision_number' => '0',
            'objective' => 'Objective',
            'scope' => 'Scope',
            'status' => 'Draft',
        ]);

        $this->get(route('document.system_procedures.sp_preview', $doc))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    /**
     * Revision number and effective date print only once the revision is issued. Drafts made
     * before this rule may still have both saved, so the status decides, not the columns.
     */
    public function test_header_shows_revision_and_effective_date_only_once_issued(): void
    {
        $company = Company::factory()->create();
        // A Document Controller can open every revision, superseded ones included.
        $owner = User::factory()->role('Document Controller')->create(['company_id' => $company->id]);
        $section = Section::factory()->create(['company_id' => $company->id, 'process_owner_id' => $owner->id]);
        $this->actingAs($owner);

        $make = fn (string $status, ?string $revision, ?string $effective) => Document::create([
            'type' => 'System Procedure', 'title' => 'Purchasing', 'code' => 'SP-PUR-01',
            'section_id' => $section->id, 'objective' => 'Objective', 'scope' => 'Scope',
            'status' => $status, 'revision_number' => $revision, 'effective_date' => $effective,
        ]);

        foreach (['Draft', 'For Review', 'For Approval', 'For Revision', 'Pending Code'] as $status) {
            $header = $this->header($make($status, '0', '2026-03-01'));
            $this->assertSame(['-', '-'], $header, "$status should show no revision or effective date");
        }

        $this->assertSame(['3', '03/01/2026'], $this->header($make('Active', '3', '2026-03-01')));
        $this->assertSame(['2', '01/15/2025'], $this->header($make('Superseded', '2', '2025-01-15')));
    }

    /** @return array{0: string, 1: string} the Revision No. and Effective Date cells of the PDF header */
    private function header(Document $doc): array
    {
        $data = null;
        View::composer('pdf.system_procedure', function ($view) use (&$data) {
            $data = $view->getData();
        });
        $this->get(route('document.system_procedures.sp_preview', $doc))->assertOk();
        $html = view('pdf.system_procedure', $data)->render();

        preg_match('#Revision No\.:</td>\s*<td class="data_cell">(.*?)</td>#s', $html, $revision);
        preg_match('#Effective Date:</td>\s*<td class="data_cell">(.*?)</td>#s', $html, $effective);

        return [trim($revision[1] ?? ''), trim($effective[1] ?? '')];
    }
}
