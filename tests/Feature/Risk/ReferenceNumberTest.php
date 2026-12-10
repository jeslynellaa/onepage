<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Services\RiskReferenceGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferenceNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_numbers_increment_sequentially_per_company_per_year(): void
    {
        $company = Company::factory()->create();
        $generator = new RiskReferenceGenerator;

        $first = $generator->next($company->id);
        \App\Models\Risk::withoutEvents(fn () => \App\Models\Risk::create([
            'company_id' => $company->id,
            'reference_no' => $first,
            'type' => 'risk',
            'description' => 'first',
            'status' => 'Open',
        ]));

        $second = $generator->next($company->id);

        $this->assertNotEquals($first, $second);
        $this->assertStringStartsWith('RR-'.now()->year.'-', $first);
        $this->assertStringEndsWith('002', $second);
    }

    public function test_reference_numbers_are_unique_per_company_even_when_generated_back_to_back(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $generator = new RiskReferenceGenerator;

        // Two different companies raising their first risk in the same year each start at 001 —
        // the sequence is per-company, not global, and the DB unique index is scoped accordingly.
        $refA = $generator->next($companyA->id);
        $refB = $generator->next($companyB->id);

        $this->assertEquals($refA, $refB);

        \App\Models\Risk::withoutEvents(function () use ($companyA, $companyB, $refA, $refB) {
            \App\Models\Risk::create(['company_id' => $companyA->id, 'reference_no' => $refA, 'type' => 'risk', 'description' => 'a', 'status' => 'Open']);
            \App\Models\Risk::create(['company_id' => $companyB->id, 'reference_no' => $refB, 'type' => 'risk', 'description' => 'b', 'status' => 'Open']);
        });

        $this->assertDatabaseHas('risks', ['company_id' => $companyA->id, 'reference_no' => $refA]);
        $this->assertDatabaseHas('risks', ['company_id' => $companyB->id, 'reference_no' => $refB]);
    }

    public function test_duplicate_reference_number_within_the_same_company_is_rejected_by_the_database(): void
    {
        $company = Company::factory()->create();

        \App\Models\Risk::withoutEvents(fn () => \App\Models\Risk::create([
            'company_id' => $company->id,
            'reference_no' => 'RR-'.now()->year.'-001',
            'type' => 'risk',
            'description' => 'first',
            'status' => 'Open',
        ]));

        $this->expectException(\Illuminate\Database\QueryException::class);

        \App\Models\Risk::withoutEvents(fn () => \App\Models\Risk::create([
            'company_id' => $company->id,
            'reference_no' => 'RR-'.now()->year.'-001',
            'type' => 'risk',
            'description' => 'duplicate',
            'status' => 'Open',
        ]));
    }
}
