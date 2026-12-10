<?php

namespace App\Models;

use App\Services\RiskScoringService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskAssessment extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'assessed_at' => 'datetime',
    ];

    public function risk()
    {
        return $this->belongsTo(Risk::class);
    }

    public function assessedBy()
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    /**
     * The seven consequence-category ratings as a plain [key => value|null] array,
     * for feeding back into the assessment form or rendering a breakdown table.
     */
    public function consequenceRatings(): array
    {
        return collect(RiskScoringService::CONSEQUENCE_CATEGORIES)
            ->keys()
            ->mapWithKeys(fn (string $key) => [$key => $this->{$key}])
            ->all();
    }
}
