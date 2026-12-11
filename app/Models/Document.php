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
     * Whether this revision has been issued (it is or was in force). Only then do the revision
     * number and effective date print in the document header. Before that the revision number
     * isn't settled (it's worked out at approval), and older drafts may still carry values
     * from the create form, so neither column can be relied on for an unissued revision.
     */
    public function isIssued(): bool
    {
        return in_array($this->status, ['Active', 'Superseded'], true);
    }

    /**
     * Who prepared, reviewed and approved this revision. Each one is the user on the workflow log
     * entry for that step, not the section's current role holder, so reassigning a section's
     * roles later doesn't change the names and signatures on documents already signed. A step
     * that hasn't happened yet shows the current holder, who is the person due to sign it.
     * A step recorded from before OnePage (an existing document that was registered) is
     * flagged so it shows a "signed prior to OnePage" note instead of the e-signature. If the
     * person who did that step never had a OnePage account, user is null and only name is set.
     *
     * @return array{prepared: array, reviewed: array, approved: array} each with log, user, name, position, recorded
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

            // Signed before OnePage by someone who never had an account: only their name is known.
            if ($log?->hasOffSystemSignatory()) {
                return [
                    'log' => $log,
                    'user' => null,
                    'name' => $log->signatory_name,
                    'position' => $fixedPosition ?? $log->signatory_position ?? $fallbackPosition,
                    'recorded' => true,
                ];
            }

            $user = $log?->user ?? $holder;

            return [
                'log' => $log,
                'user' => $user,
                'name' => $user?->fullname(),
                'position' => $fixedPosition ?? $user?->position ?? $fallbackPosition,
                'recorded' => (bool) $log?->isRecorded(),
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
