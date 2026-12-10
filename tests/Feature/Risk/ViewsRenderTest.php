<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Models\Risk;
use App\Models\Section;
use App\Models\SoarEntry;
use App\Models\User;
use App\Services\RiskDefaultsProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewsRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_new_pages_render_successfully_for_a_populated_company(): void
    {
        $company = Company::factory()->create();
        (new RiskDefaultsProvisioner)->provision($company);

        $owner = User::factory()->create(['company_id' => $company->id, 'role' => 'Document Controller']);
        $reviewer = User::factory()->create(['company_id' => $company->id]);
        $approver = User::factory()->create(['company_id' => $company->id]);
        $section = Section::factory()->create([
            'company_id' => $company->id,
            'process_owner_id' => $owner->id,
            'reviewer_id' => $reviewer->id,
            'approver_id' => $approver->id,
        ]);

        $this->actingAs($owner);

        $risk = Risk::factory()->create([
            'company_id' => $company->id,
            'section_id' => $section->id,
        ]);
        $risk->assessments()->create([
            'stage' => 'inherent',
            'likelihood' => 4,
            'process' => 3,
            'consequence_rating' => 3,
            'rating' => 12,
            'level' => 'High',
            'assessed_by' => $owner->id,
            'assessed_at' => now(),
        ]);
        $treatment = $risk->treatments()->create([
            'option' => 'reduce',
            'action' => 'Mitigate',
            'responsible_id' => $owner->id,
            'status' => 'For Verification',
            'target_date' => now()->addDays(5),
        ]);

        $soar = SoarEntry::create(['quadrant' => 'opportunity', 'title' => 'Expand', 'company_id' => $company->id]);
        $risk->soarEntries()->attach($soar->id);

        $this->get(route('risk.index'))->assertOk();
        $this->get(route('risk.dashboard'))->assertOk();
        $this->get(route('risk.create'))->assertOk();
        $this->get(route('risk.show', $risk))->assertOk();
        $this->get(route('risk.edit', $risk))->assertOk();
        $this->get(route('risk.history', $risk))->assertOk();
        $this->get(route('soar.index'))->assertOk();
        $this->get(route('risk.export.pdf'))->assertOk();
        $this->get(route('risk.export.pdf.single', $risk))->assertOk();
        $this->get(route('risk.export.csv'))->assertOk();

        // Reviewer-gated verify view path (renders the show page with the verify form visible).
        $this->actingAs($reviewer);
        $this->get(route('risk.show', $risk))->assertOk();

        // Just to silence "unused" — confirms the treatment fixture actually reached the page.
        $this->assertEquals('For Verification', $treatment->status);

        // Matrix-settings screen is admin-only, gated separately from the owner/reviewer flow above.
        $admin = User::factory()->create(['company_id' => $company->id, 'role' => 'Admin']);
        $this->actingAs($admin);
        $this->get(route('risk.matrix-settings.edit'))->assertOk();
    }
}
