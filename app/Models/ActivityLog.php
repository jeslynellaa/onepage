<?php

namespace App\Models;

use App\Models\Scopes\CompanyScope;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ActivityLog extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'performed_at' => 'datetime',
    ];
    
    public function document() {
        return $this->belongsTo(Document::class, 'document_id')
                ->where('document_type', 'system_procedure');
    }
    
    public function ms_manual() {
        return $this->belongsTo(MsManual::class, 'document_id')
                ->where('document_type', 'ms_manual');
    }
    
    public function support_document() {
        return $this->belongsTo(SupportDocument::class, 'document_id')
                ->where('document_type', 'support_document');
    }

    public function form() {
        return $this->belongsTo(Form::class, 'document_id')
                ->where('document_type', 'form');
    }

    public function risk() {
        return $this->belongsTo(Risk::class, 'document_id')
                ->where('document_type', 'risk');
    }

    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Set on a workflow step that happened before the document was brought into OnePage
     * (see App\Support\ExistingDocuments): the person who entered it, not the one who did it.
     */
    public function recordedBy() {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function isRecorded(): bool
    {
        return $this->recorded_by_user_id !== null;
    }

    /**
     * A recorded step done by someone with no OnePage account (they left before the move).
     * user_id then holds whoever entered it, and signatory_name the person who actually did it.
     */
    public function hasOffSystemSignatory(): bool
    {
        return filled($this->signatory_name);
    }

    /** Who did this: the off-system signatory's name if there is one, otherwise the user's. */
    public function performerName(): string
    {
        return $this->hasOffSystemSignatory()
            ? $this->signatory_name
            : trim(($this->user?->first_name ?? '').' '.($this->user?->last_name ?? ''));
    }
    
    public function company() {
        return $this->belongsTo(Company::class);
    }

    public function homeCompany() {
        return $this->belongsTo(Company::class, 'home_company_id');
    }

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function ($model) {
            if (auth()->check()) {
                $model->company_id = CompanyContext::id();
                $model->acting_as_consultant = CompanyContext::isConsultantMode();
                $model->home_company_id = auth()->user()->company_id;
            }
        });
    }
}
