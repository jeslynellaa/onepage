<?php

namespace Tests\Feature\Risk;

use App\Models\Company;
use App\Models\RiskMatrixSetting;
use App\Services\RiskScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RiskScoringTest extends TestCase
{
    use RefreshDatabase;

    private function defaultMatrix(): RiskMatrixSetting
    {
        // No authenticated user in this test, so RiskMatrixSetting's own creating-hook
        // (which only stamps company_id when auth()->check()) is a no-op here — the
        // explicit company_id below is what actually gets saved.
        $company = Company::factory()->create();

        return RiskMatrixSetting::create([
            'company_id' => $company->id,
            'likelihood_labels' => RiskScoringService::defaultLabels(),
            'severity_labels' => RiskScoringService::defaultSeverityLabels(),
            'band_thresholds' => RiskScoringService::defaultBandThresholds(),
        ]);
    }

    /**
     * Per SD-BPL-01, Consequence only ever takes the value 1 (Low), 3 (Moderate), or
     * 5 (High) — combined with Probability (1-5) that's exactly the 15-cell matrix in
     * the guideline. Default bands are Low 1-3, Medium 4-10, High >10.
     */
    #[DataProvider('bandBoundaryProvider')]
    public function test_rating_resolves_to_the_correct_level_at_band_boundaries(int $likelihood, int $consequence, string $expectedLevel): void
    {
        $matrix = $this->defaultMatrix();

        $result = (new RiskScoringService)->score($likelihood, ['people' => $consequence], $matrix);

        $this->assertEquals($consequence, $result['consequence_rating']);
        $this->assertEquals($likelihood * $consequence, $result['rating']);
        $this->assertEquals($expectedLevel, $result['level']);
    }

    public static function bandBoundaryProvider(): array
    {
        return [
            'rating 1 is Low' => [1, 1, 'Low'],
            'rating 3 (highest below Medium) is Low' => [3, 1, 'Low'],
            'rating 6 (Medium) is Medium' => [2, 3, 'Medium'],
            'rating 10 (highest below High) is Medium' => [2, 5, 'Medium'],
            'rating 12 (lowest reachable at/above High) is High' => [4, 3, 'High'],
            'rating 25 (max) is High' => [5, 5, 'High'],
        ];
    }

    public function test_consequence_rating_is_the_highest_of_the_applicable_categories(): void
    {
        $matrix = $this->defaultMatrix();

        $result = (new RiskScoringService)->score(3, [
            'people' => null, // NE
            'process' => 3,
            'profitability' => null,
            'customer' => 1,
            'external_provider' => null,
            'regulators' => 5,
            'other_stakeholders' => null,
        ], $matrix);

        $this->assertEquals(5, $result['consequence_rating']);
        $this->assertEquals(15, $result['rating']);
        $this->assertEquals('High', $result['level']);
    }

    public function test_all_ne_consequence_ratings_yield_a_zero_rating(): void
    {
        $matrix = $this->defaultMatrix();

        $result = (new RiskScoringService)->score(5, [
            'people' => null,
            'process' => null,
        ], $matrix);

        $this->assertEquals(0, $result['consequence_rating']);
        $this->assertEquals(0, $result['rating']);
    }
}
