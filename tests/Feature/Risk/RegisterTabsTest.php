<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Models\Risk;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_process_tab_filters_the_register_to_that_section(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $this->actingAs($user);

        $bpl = Section::factory()->create(['company_id' => $company->id, 'title' => 'Business Planning', 'description' => 'BPL']);
        $dim = Section::factory()->create(['company_id' => $company->id, 'title' => 'Documented Information Management', 'description' => 'DIM']);

        $bplRisk = Risk::factory()->create(['company_id' => $company->id, 'section_id' => $bpl->id, 'description' => 'BPL risk']);
        $dimRisk = Risk::factory()->create(['company_id' => $company->id, 'section_id' => $dim->id, 'description' => 'DIM risk']);

        $response = $this->get(route('risk.index', ['section' => $bpl->id]));
        $response->assertOk();
        $response->assertSee('BPL risk');
        $response->assertDontSee('DIM risk');

        // Tabs show the abbreviation stored in the section's description field.
        $response->assertSee('BPL', false);
        $response->assertSee('DIM', false);

        $unfiltered = $this->get(route('risk.index'));
        $unfiltered->assertSee('BPL risk');
        $unfiltered->assertSee('DIM risk');
    }

    public function test_register_shows_an_inherent_and_a_residual_row_for_an_assessed_risk(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $this->actingAs($user);

        $risk = Risk::factory()->create(['company_id' => $company->id, 'description' => 'Fully assessed risk']);
        $risk->assessments()->create([
            'stage' => 'inherent', 'likelihood' => 4, 'process' => 3,
            'consequence_rating' => 3, 'rating' => 12, 'level' => 'High',
            'assessed_by' => $user->id, 'assessed_at' => now()->subDay(),
        ]);
        $risk->assessments()->create([
            'stage' => 'residual', 'likelihood' => 2, 'process' => 3,
            'consequence_rating' => 3, 'rating' => 6, 'level' => 'Medium',
            'assessed_by' => $user->id, 'assessed_at' => now(),
        ]);

        $response = $this->get(route('risk.index'));
        $response->assertOk();
        // Inherent (High) row must render before the residual (Medium) row.
        $response->assertSeeInOrder(['risk-level-High', 'risk-level-Medium'], false);
    }

    public function test_register_shows_not_assessed_for_a_risk_with_no_assessment(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $this->actingAs($user);

        Risk::factory()->create(['company_id' => $company->id, 'description' => 'Unassessed risk']);

        $this->get(route('risk.index'))->assertOk()->assertSee('Not assessed');
    }
}
