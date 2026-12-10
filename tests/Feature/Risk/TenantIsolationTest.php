<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Models\Risk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_cannot_view_another_companys_risk(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $userB = User::factory()->create(['company_id' => $companyB->id]);

        $riskA = $this->actingAs($userA)->post(route('risk.store'), [
            'type' => 'risk',
            'source' => 'internal_issue',
            'description' => 'Company A risk',
        ]);
        $riskA->assertRedirect(route('risk.index'));

        $risk = Risk::first();
        $this->assertEquals($companyA->id, $risk->company_id);

        // Company B cannot see it in their index...
        $this->actingAs($userB);
        $this->assertNull(Risk::find($risk->id));

        // ...and a direct show request 404s (route model binding fails under the scope).
        $this->get(route('risk.show', $risk->id))->assertNotFound();
    }

    public function test_a_company_only_sees_its_own_risks_in_the_register(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $userB = User::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($userA);
        Risk::factory()->count(2)->create(['company_id' => $companyA->id]);

        $this->actingAs($userB);
        Risk::factory()->count(3)->create(['company_id' => $companyB->id]);

        $this->assertCount(3, Risk::all());

        $this->actingAs($userA);
        $this->assertCount(2, Risk::all());
    }
}
