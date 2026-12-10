<?php

namespace App\Services;

use App\Models\RiskMatrixSetting;

class RiskScoringService
{
    /**
     * The seven consequence dimensions from SD-BPL-01's Risk Consequence Evaluation
     * Guideline. Each is rated independently as NE (no effect, stored as null), 1
     * (Low), 3 (Moderate), or 5 (High) — never a continuous scale.
     */
    public const CONSEQUENCE_CATEGORIES = [
        'people' => 'People',
        'process' => 'Process',
        'profitability' => 'Profitability',
        'customer' => 'Customer',
        'external_provider' => 'External Provider',
        'regulators' => 'Regulators',
        'other_stakeholders' => 'Other Stakeholders',
    ];

    /**
     * Resolve the overall Consequence Rating (highest of the applicable categories,
     * ignoring NE/null) and, combined with likelihood, the rating and level band.
     * Band thresholds are stored as an ordered list of ['level' => string, 'min' => int]
     * pairs, e.g. [['level' => 'Low', 'min' => 1], ['level' => 'Medium', 'min' => 4], ...].
     *
     * @param  array<string, int|null>  $consequenceRatings  keyed by CONSEQUENCE_CATEGORIES
     */
    public function score(int $likelihood, array $consequenceRatings, RiskMatrixSetting $matrix): array
    {
        $consequenceRating = collect($consequenceRatings)->filter()->max() ?? 0;
        $rating = $likelihood * $consequenceRating;

        $level = collect($matrix->band_thresholds)
            ->sortByDesc('min')
            ->first(fn ($band) => $rating >= $band['min'])['level'] ?? null;

        return [
            'consequence_rating' => $consequenceRating,
            'rating' => $rating,
            'level' => $level,
        ];
    }

    public static function defaultBandThresholds(): array
    {
        // Probability (1-5) x Consequence (1, 3, or 5) reaches at most {1,2,3} in the
        // Low band, {4,6,9,10} in Medium, and {12,15,20,25} in High — see SD-BPL-01's
        // Risk Rating Matrix (Low 1-3, Medium 4-10, High >10). There is no "Extreme" band.
        return [
            ['level' => 'Low', 'min' => 1],
            ['level' => 'Medium', 'min' => 4],
            ['level' => 'High', 'min' => 11],
        ];
    }

    public static function defaultLabels(): array
    {
        return [
            1 => 'Very Unlikely',
            2 => 'Unlikely',
            3 => 'Possible',
            4 => 'Likely',
            5 => 'Very Likely',
        ];
    }

    /**
     * Consequence only ever takes one of these three values (plus NE/no-effect) per
     * SD-BPL-01 — kept as "severity labels" for column-naming continuity with
     * RiskMatrixSetting, but the values are fixed at 1/3/5, not a 1-5 scale.
     */
    public static function defaultSeverityLabels(): array
    {
        return [
            1 => 'Low',
            3 => 'Moderate',
            5 => 'High',
        ];
    }
}
