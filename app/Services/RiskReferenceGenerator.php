<?php

namespace App\Services;

use App\Models\Risk;
use Illuminate\Support\Facades\DB;

class RiskReferenceGenerator
{
    /**
     * Generate the next per-company, per-year reference number (RR-{year}-{seq}).
     * Locks the company's rows for the current year to stay collision-safe
     * under concurrent creates.
     */
    public function next(int $companyId): string
    {
        return DB::transaction(function () use ($companyId) {
            $year = now()->year;
            $prefix = "RR-{$year}-";

            $lastNumber = Risk::withTrashed()
                ->where('company_id', $companyId)
                ->where('reference_no', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('reference_no')
                ->value('reference_no');

            $nextSeq = $lastNumber
                ? ((int) substr($lastNumber, strlen($prefix))) + 1
                : 1;

            return $prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
        });
    }
}
