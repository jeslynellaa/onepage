<?php

namespace App\Http\Controllers;

use App\Models\RiskMatrixSetting;
use App\Services\RiskScoringService;
use Illuminate\Http\Request;

class RiskMatrixSettingController extends Controller
{
    public function edit()
    {
        abort_unless(auth()->user()->role === 'Admin', 403);

        $matrix = RiskMatrixSetting::firstOrCreate([], [
            'likelihood_labels' => RiskScoringService::defaultLabels(),
            'severity_labels' => RiskScoringService::defaultSeverityLabels(),
            'band_thresholds' => RiskScoringService::defaultBandThresholds(),
        ]);

        return view('risk.matrix-settings.edit', compact('matrix'));
    }

    public function update(Request $request)
    {
        abort_unless(auth()->user()->role === 'Admin', 403);

        $validated = $request->validate([
            'likelihood_labels' => 'required|array|size:5',
            'severity_labels' => 'required|array|size:3',
            'band_thresholds' => 'required|array|min:1',
            'band_thresholds.*.level' => 'required|string|max:50',
            'band_thresholds.*.min' => 'required|integer|min:1|max:25',
        ]);

        $matrix = RiskMatrixSetting::firstOrCreate([], [
            'likelihood_labels' => RiskScoringService::defaultLabels(),
            'severity_labels' => RiskScoringService::defaultSeverityLabels(),
            'band_thresholds' => RiskScoringService::defaultBandThresholds(),
        ]);

        $matrix->update($validated);

        return redirect()->route('risk.matrix-settings.edit')->with('success', 'Matrix settings updated.');
    }
}
