<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Models\Risk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inherent_and_residual_assessments_persist_as_separate_rows_and_reassessment_never_overwrites(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => 'Document Controller']);
        $this->actingAs($user);

        $risk = Risk::factory()->create(['company_id' => $company->id]);

        $this->post(route('risk.assessments.store', $risk), [
            'stage' => 'inherent',
            'likelihood' => 4,
            'consequence_ratings' => ['process' => 3],
        ])->assertRedirect();

        $this->post(route('risk.assessments.store', $risk), [
            'stage' => 'residual',
            'likelihood' => 2,
            'consequence_ratings' => ['process' => 3],
        ])->assertRedirect();

        // Re-assessing (residual) again must add a new row, not overwrite the first.
        $this->post(route('risk.assessments.store', $risk), [
            'stage' => 'residual',
            'likelihood' => 1,
            'consequence_ratings' => ['process' => 1],
        ])->assertRedirect();

        $risk->refresh();
        $this->assertCount(3, $risk->assessments);

        $this->assertEquals('High', $risk->inherentAssessment()->level);
        // Latest residual assessment should be the most recent one (rating 1x1=1).
        $this->assertEquals(1, $risk->residualAssessment()->rating);
        $this->assertEquals('Low', $risk->residualAssessment()->level);

        // The earlier residual assessment row (2x3=6, Medium) still exists untouched.
        $this->assertDatabaseHas('risk_assessments', [
            'risk_id' => $risk->id,
            'stage' => 'residual',
            'rating' => 6,
            'level' => 'Medium',
        ]);
    }

    public function test_storing_an_assessment_with_no_consequence_rating_selected_is_rejected(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => 'Document Controller']);
        $this->actingAs($user);

        $risk = Risk::factory()->create(['company_id' => $company->id]);

        $this->post(route('risk.assessments.store', $risk), [
            'stage' => 'inherent',
            'likelihood' => 3,
        ])->assertSessionHasErrors('consequence_ratings');

        $this->assertCount(0, $risk->fresh()->assessments);
    }
}
