<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Risk;

class RiskDashboardController extends Controller
{
    public function index()
    {
        $risks = Risk::with(['section', 'assessments', 'treatments'])->get();

        $countsByStatus = $risks->groupBy('status')->map->count();
        $countsByProcess = $risks->groupBy(fn (Risk $r) => $r->section->title ?? 'Unspecified')->map->count();

        // Consequence only ever takes 1 (Low), 3 (Moderate), or 5 (High) per SD-BPL-01 —
        // map those to heat-map columns 0/1/2 rather than a continuous 1-5 axis.
        $consequenceColumns = [1 => 0, 3 => 1, 5 => 2];
        $heatMap = array_fill(0, 5, array_fill(0, 3, 0));
        $countsByLevel = ['Low' => 0, 'Medium' => 0, 'High' => 0];

        foreach ($risks as $risk) {
            // Avoid a lazy-loaded belongsTo query per treatment when the dashboard
            // views below link back to $treatment->risk.
            $risk->treatments->each(fn ($treatment) => $treatment->setRelation('risk', $risk));

            $latest = $risk->assessments->sortByDesc('assessed_at')->first();
            if (! $latest) {
                continue;
            }

            $column = $consequenceColumns[$latest->consequence_rating] ?? null;
            if ($column !== null) {
                $heatMap[$latest->likelihood - 1][$column]++;
            }

            if (isset($countsByLevel[$latest->level])) {
                $countsByLevel[$latest->level]++;
            }
        }

        $overdueTreatments = $risks->flatMap->treatments->filter(fn ($t) => $t->isOverdue());
        $dueSoonTreatments = $risks->flatMap->treatments->filter(
            fn ($t) => $t->status !== 'Closed' && $t->target_date && $t->target_date->between(now(), now()->addDays(14))
        );

        $trend = $this->openRisksTrend($risks);

        return view('risk.dashboard', compact(
            'countsByStatus',
            'countsByProcess',
            'countsByLevel',
            'heatMap',
            'overdueTreatments',
            'dueSoonTreatments',
            'trend'
        ));
    }

    /**
     * Approximates "open risks over time" for the last 6 months using each risk's
     * raised_at plus the timestamp of its most recent 'closed' activity log entry
     * (there's no dedicated status-history table, so the activity log is the source
     * of truth for when a risk stopped being open).
     */
    private function openRisksTrend($risks): array
    {
        $closedAt = ActivityLog::where('document_type', 'risk')
            ->where('action', 'closed')
            ->whereIn('document_id', $risks->pluck('id'))
            ->orderByDesc('performed_at')
            ->get()
            ->groupBy('document_id')
            ->map(fn ($logs) => $logs->first()->performed_at);

        $trend = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthEnd = now()->subMonths($i)->endOfMonth();

            $openCount = $risks->filter(function (Risk $risk) use ($monthEnd, $closedAt) {
                if (! $risk->raised_at || $risk->raised_at->gt($monthEnd)) {
                    return false;
                }

                $closed = $closedAt->get($risk->id);

                return ! $closed || $closed->gt($monthEnd);
            })->count();

            $trend[] = [
                'label' => $monthEnd->format('M Y'),
                'count' => $openCount,
            ];
        }

        return $trend;
    }
}
