<?php

namespace App\Models;

use App\Models\Scopes\CompanyScope;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];
    
    public function company() {
        return $this->belongsTo(Company::class);
    }

    public function steps() {
        return $this->hasMany(ProcedureSteps::class, 'document_id');
    }

    public function definitionOfTerms() {
        return $this->hasMany(DefinitionOfTerm::class, 'document_id');
    }

    public function logs() {
        return $this->hasMany(ActivityLog::class, 'document_id');
    }

    public function dirf() {
        return $this->hasOne(Dirf::class, 'document_id');
    }
    
    public function section() {
        return $this->belongsTo(Section::class);
    }

    public function comments()
    {
        return $this->hasMany(ProcedureComments::class);
    }
    /**
     * Get all document records affected by this specific document's workflow.
     */
    public function affectedDocuments()
    {
        return $this->hasMany(AffectedDocument::class, 'parent_document_id');
    }

    public function distributions()
    {
        return $this->hasMany(DocumentDistribution::class, 'document_id');
    }

    public function currentUserDistribution()
    {
        return $this->hasOne(DocumentDistribution::class)->where('user_id', auth()->id());
    }

    /**
     * Who prepared, reviewed and approved this revision. Each one is the user on the workflow log
     * entry for that step, not the section's current role holder, so reassigning a section's
     * roles later doesn't change the names and signatures on documents already signed. A step
     * that hasn't happened yet shows the current holder, who is the person due to sign it.
     *
     * @return array{prepared: array, reviewed: array, approved: array} each with log, user, position
     */
    public function signatories(): array
    {
        // Log ids overlap with the other document types', so filter on the type too.
        $logs = $this->logs()
            ->where('document_type', 'system_procedure')
            ->with('user')
            ->orderBy('performed_at')
            ->orderBy('id')
            ->get();

        // A document sent back for revision is submitted more than once; the latest one counts.
        $stage = function (string $action, ?User $holder, ?string $fixedPosition, string $fallbackPosition) use ($logs) {
            $log = $logs->where('action', $action)->last();
            $user = $log?->user ?? $holder;

            return [
                'log' => $log,
                'user' => $user,
                'position' => $fixedPosition ?? $user?->position ?? $fallbackPosition,
            ];
        };

        return [
            'prepared' => $stage('submitted for review', $this->section?->processOwner, 'Process Owner', 'Process Owner'),
            'reviewed' => $stage('review passed', $this->section?->reviewer, null, 'Reviewer'),
            'approved' => $stage('approved', $this->section?->approver, null, 'Approver'),
        ];
    }

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function ($model) {
            if (auth()->check()) {
                $model->company_id = CompanyContext::id();
            }
        });
        
        static::deleting(function ($document) {
            // delete all steps related to this document
            foreach ($document->steps as $step) {
                $step->delete();
            }

            $document->definitionOfTerms()->delete();
        });
    }
}
