<?php

namespace App\Services;

use App\Models\Company;
use App\Models\RiskMatrixSetting;

class RiskDefaultsProvisioner
{
    /**
     * Create the default matrix config for a company. Uses withoutEvents() because
     * this is provisioned on behalf of a company that isn't the acting user's own (or
     * has no session yet), so the model's booted() creating-hook (which stamps
     * CompanyContext::id()) must not run.
     */
    public function provision(Company $company): void
    {
        // Bypass CompanyScope explicitly: this may run while the acting user's own
        // company differs from $company (e.g. a host admin provisioning a new client).
        $hasMatrix = RiskMatrixSetting::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->exists();

        if (! $hasMatrix) {
            RiskMatrixSetting::withoutEvents(function () use ($company) {
                RiskMatrixSetting::create([
                    'company_id' => $company->id,
                    'likelihood_labels' => RiskScoringService::defaultLabels(),
                    'severity_labels' => RiskScoringService::defaultSeverityLabels(),
                    'band_thresholds' => RiskScoringService::defaultBandThresholds(),
                ]);
            });
        }
    }
}
