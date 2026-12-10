<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Services\RiskDefaultsProvisioner;
use Illuminate\Database\Seeder;

/**
 * Seeds the default risk matrix settings for FCU (company 1). Risk Management is for FCU's own
 * use until it's released to clients, so client companies get none. A company without settings
 * gets the defaults the first time the module is opened in its space anyway.
 */
class RiskDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $fcu = Company::find(1);

        if ($fcu) {
            (new RiskDefaultsProvisioner)->provision($fcu);
        }
    }
}
