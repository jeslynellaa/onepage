<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Models\SoarEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoarLinkageTest extends TestCase
{
    use RefreshDatabase;

    public function test_generating_a_risk_from_a_soar_entry_links_them_both_ways(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $this->actingAs($user);

        $soar = SoarEntry::create([
            'quadrant' => 'opportunity',
            'title' => 'Expand into new market',
            'description' => 'Context carried over from SOAR.',
        ]);

        // "Generate Risk/Opportunity" redirects into the prefilled create form.
        $this->post(route('soar.generateRisk', $soar))
            ->assertRedirect(route('risk.create', ['from_soar' => $soar->id]));

        $this->post(route('risk.store'), [
            'type' => 'opportunity',
            'description' => 'Expand into new market',
            'soar_entry_id' => $soar->id,
        ])->assertRedirect(route('risk.index'));

        $risk = $company->risks()->first();

        $this->assertTrue($risk->soarEntries->contains($soar->id));
        $this->assertTrue($soar->fresh()->risks->contains($risk->id));
    }

    public function test_deleting_a_soar_entry_detaches_but_does_not_delete_linked_risks(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $this->actingAs($user);

        $soar = SoarEntry::create(['quadrant' => 'strength', 'title' => 'Strong QA process']);
        $risk = \App\Models\Risk::factory()->create(['company_id' => $company->id]);
        $risk->soarEntries()->attach($soar->id);

        $this->delete(route('soar.destroy', $soar))->assertRedirect(route('soar.index'));

        $this->assertModelMissing($soar);
        $this->assertModelExists($risk);
        $this->assertCount(0, $risk->fresh()->soarEntries);
    }
}
