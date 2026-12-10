<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Models\Risk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IndexPerformanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The register index eager-loads section.processOwner/assessments and uses
     * withCount() for treatments (see RiskController::index), so the query count
     * must stay flat as the register grows rather than scaling per row (N+1).
     */
    public function test_register_index_query_count_does_not_scale_with_the_number_of_risks(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $this->actingAs($user);

        foreach (range(1, 15) as $i) {
            $risk = Risk::factory()->create([
                'company_id' => $company->id,
            ]);
            $risk->assessments()->create([
                'stage' => 'inherent',
                'likelihood' => 3,
                'process' => 3,
                'consequence_rating' => 3,
                'rating' => 9,
                'level' => 'Medium',
                'assessed_by' => $user->id,
                'assessed_at' => now(),
            ]);
        }

        DB::enableQueryLog();
        $this->get(route('risk.index'))->assertOk();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // A handful of fixed queries (auth, company scope lookups, the eager loads,
        // pagination count) — not one-per-risk. 15 risks in well under 20 queries
        // is the signal that eager loading is doing its job.
        $this->assertLessThan(20, $queryCount, "Expected a flat query count, got {$queryCount} for 15 risks.");
    }
}
