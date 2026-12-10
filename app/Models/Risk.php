<?php

namespace App\Models;

use App\Models\Scopes\CompanyScope;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Risk extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'raised_at' => 'datetime',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function raisedBy()
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    public function assessments()
    {
        return $this->hasMany(RiskAssessment::class);
    }

    public function treatments()
    {
        return $this->hasMany(RiskTreatment::class);
    }

    public function soarEntries()
    {
        return $this->belongsToMany(SoarEntry::class, 'risk_soar');
    }

    public function logs()
    {
        return $this->hasMany(ActivityLog::class, 'document_id')->where('document_type', 'risk');
    }

    public function latestAssessment(?string $stage = null)
    {
        // Reuse the eager-loaded collection when available (list/dashboard views)
        // instead of firing a fresh query per row.
        if ($this->relationLoaded('assessments')) {
            return $this->assessments
                ->when($stage, fn ($collection) => $collection->where('stage', $stage))
                ->sortBy([['assessed_at', 'desc'], ['id', 'desc']])
                ->first();
        }

        return $this->assessments()
            ->when($stage, fn ($query) => $query->where('stage', $stage))
            ->orderByDesc('assessed_at')
            ->orderByDesc('id')
            ->first();
    }

    public function inherentAssessment()
    {
        return $this->latestAssessment('inherent');
    }

    public function residualAssessment()
    {
        return $this->latestAssessment('residual');
    }

    /**
     * F-BPL-004 shows one row per stage (Inherent/Residual) under a shared Effect/
     * Causal Factor/Context. Returns the latest inherent (if any) then latest
     * residual (if any) assessment, in that order — empty if neither exists yet.
     */
    public function assessmentDisplayRows()
    {
        return collect([$this->inherentAssessment(), $this->residualAssessment()])->filter()->values();
    }

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function ($model) {
            if (auth()->check()) {
                $model->company_id = CompanyContext::id();
                $model->raised_by = $model->raised_by ?? auth()->id();
                $model->raised_at = $model->raised_at ?? now();
            }
        });

        static::deleting(function ($risk) {
            $risk->assessments()->delete();
            $risk->treatments()->delete();
            $risk->soarEntries()->detach();
        });
    }
}
