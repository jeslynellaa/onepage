<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Models\Risk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateRiskTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_risk_with_an_initial_assessment_and_a_target_rating(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $this->actingAs($user);

        $response = $this->post(route('risk.store'), [
            'type' => 'risk',
            'description' => 'Regulatory change risk',
            'cause' => 'New legislation pending',
            'context' => 'Applies to all client-facing documentation',
            'likelihood' => 4,
            'consequence_ratings' => [
                'process' => 3,
                'regulators' => 5,
            ],
            'assessment_remarks' => 'Initial read',
            'target_likelihood' => 1,
            'target_consequence' => 1,
        ]);

        $response->assertRedirect(route('risk.index'));

        $risk = Risk::where('description', 'Regulatory change risk')->firstOrFail();

        $this->assertEquals('New legislation pending', $risk->cause);
        $this->assertEquals('Applies to all client-facing documentation', $risk->context);
        $this->assertEquals('Under Assessment', $risk->status);

        // Target: likelihood 1 x consequence 1 = 1 -> Low.
        $this->assertEquals(1, $risk->target_likelihood);
        $this->assertEquals(1, $risk->target_consequence_rating);
        $this->assertEquals(1, $risk->target_rating);
        $this->assertEquals('Low', $risk->target_level);

        // Inherent assessment: likelihood 4 x highest(process=3, regulators=5) = 20 -> High.
        $assessment = $risk->assessments()->sole();
        $this->assertEquals('inherent', $assessment->stage);
        $this->assertEquals(4, $assessment->likelihood);
        $this->assertEquals(5, $assessment->consequence_rating);
        $this->assertEquals(20, $assessment->rating);
        $this->assertEquals('High', $assessment->level);
        $this->assertEquals(3, $assessment->process);
        $this->assertEquals(5, $assessment->regulators);
        $this->assertNull($assessment->people);
    }

    public function test_creating_a_risk_without_an_assessment_leaves_it_open_with_no_target(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $this->actingAs($user);

        $this->post(route('risk.store'), [
            'type' => 'risk',
            'description' => 'Bare-minimum risk',
        ])->assertRedirect(route('risk.index'));

        $risk = Risk::where('description', 'Bare-minimum risk')->firstOrFail();

        $this->assertEquals('Open', $risk->status);
        $this->assertCount(0, $risk->assessments);
        $this->assertNull($risk->target_rating);
    }
}
