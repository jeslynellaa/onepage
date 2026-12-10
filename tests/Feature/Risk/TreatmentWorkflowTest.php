<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Models\Risk;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TreatmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeSectionWithRoles(Company $company): Section
    {
        $owner = User::factory()->create(['company_id' => $company->id]);
        $reviewer = User::factory()->create(['company_id' => $company->id]);
        $approver = User::factory()->create(['company_id' => $company->id]);

        return Section::factory()->create([
            'company_id' => $company->id,
            'process_owner_id' => $owner->id,
            'reviewer_id' => $reviewer->id,
            'approver_id' => $approver->id,
        ]);
    }

    public function test_owner_can_add_and_progress_a_treatment_through_to_verification(): void
    {
        $company = Company::factory()->create();
        $section = $this->makeSectionWithRoles($company);
        $owner = $section->processOwner;

        $this->actingAs($owner);

        $risk = Risk::factory()->create(['company_id' => $company->id, 'section_id' => $section->id]);

        $store = $this->post(route('risk.treatments.store', $risk), [
            'option' => 'reduce',
            'action' => 'Implement additional control.',
            'responsible_id' => $owner->id,
        ]);
        $store->assertRedirect();

        $risk->refresh();
        $this->assertEquals('Under Treatment', $risk->status);

        $treatment = $risk->treatments()->first();
        $this->assertEquals('Open', $treatment->status);

        $this->put(route('risk.treatments.status', [$risk, $treatment]), ['status' => 'In Progress'])->assertRedirect();
        $this->assertEquals('In Progress', $treatment->fresh()->status);

        $this->put(route('risk.treatments.status', [$risk, $treatment]), ['status' => 'For Verification'])->assertRedirect();
        $treatment->refresh();
        $risk->refresh();
        $this->assertEquals('For Verification', $treatment->status);
        $this->assertEquals('For Verification', $risk->status);
    }

    public function test_only_the_sections_reviewer_or_approver_can_verify_a_treatment(): void
    {
        $company = Company::factory()->create();
        $section = $this->makeSectionWithRoles($company);
        $owner = $section->processOwner;
        $reviewer = $section->reviewer;

        $this->actingAs($owner);
        $risk = Risk::factory()->create(['company_id' => $company->id, 'section_id' => $section->id]);
        $treatment = $risk->treatments()->create([
            'option' => 'reduce',
            'action' => 'Mitigate.',
            'responsible_id' => $owner->id,
            'status' => 'For Verification',
        ]);

        // The owner (not reviewer/approver) is not allowed to verify.
        $this->put(route('risk.treatments.verify', [$risk, $treatment]), [
            'effectiveness' => 'Effective',
        ])->assertForbidden();

        $this->assertNotEquals('Closed', $treatment->fresh()->status);

        // The section's reviewer is allowed.
        $this->actingAs($reviewer);
        $this->put(route('risk.treatments.verify', [$risk, $treatment]), [
            'effectiveness' => 'Effective',
        ])->assertRedirect();

        $treatment->refresh();
        $this->assertEquals('Closed', $treatment->status);
        $this->assertEquals('Effective', $treatment->effectiveness);
        $this->assertEquals($reviewer->id, $treatment->verified_by);
    }

    public function test_risk_cannot_be_closed_until_all_treatments_are_closed(): void
    {
        $company = Company::factory()->create();
        $section = $this->makeSectionWithRoles($company);
        $owner = $section->processOwner;
        $approver = $section->approver;

        $this->actingAs($owner);
        $risk = Risk::factory()->create(['company_id' => $company->id, 'section_id' => $section->id]);
        $risk->treatments()->create([
            'option' => 'reduce',
            'action' => 'Mitigate.',
            'responsible_id' => $owner->id,
            'status' => 'Open',
        ]);

        $this->actingAs($approver);
        $this->put(route('risk.close', $risk))->assertSessionHasErrors('error');
        $this->assertNotEquals('Closed', $risk->fresh()->status);
    }
}
