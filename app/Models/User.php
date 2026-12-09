<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['username', 'first_name', 'middle_name', 'last_name', 'position', 'role', 'active', 'email', 'password', 'signature_path', 'company_id'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }
    
    public function company() {
        return $this->belongsTo(Company::class);
    }

    /**
     * Why this user may not use the app right now, or null if they may.
     * Checked at login and on every authenticated request (EnsureAccountIsActive).
     *
     * The host company (id 1) is never locked out by its subscription, and demo
     * companies are left to DemoGuard, which has its own expiry handling.
     */
    public function accessBlockedReason(): ?string
    {
        if (! $this->active) {
            return 'Your account has been deactivated. Contact your company\'s admin for help.';
        }

        $company = $this->company;

        if ($company && $company->id !== 1 && ! $company->is_demo && ! $company->isSubscriptionActive()) {
            return 'Your company\'s subscription is inactive. Contact your company\'s admin for help.';
        }

        return null;
    }

    /**
     * Whether this user may assign a section's process owner, reviewer and approver. Those roles
     * decide who can submit, review and approve documents, so it's limited to the company's
     * Admin and Document Controller, and an FCU consultant working inside a client's space.
     */
    public function canManageSections(): bool
    {
        return in_array($this->role, ['Admin', 'Document Controller'], true)
            || \App\Support\CompanyContext::isConsultantMode();
    }

    /**
     * The roles this user plays in the QMS (Document Controller, QMR, Lead Auditor...).
     * A user can hold several. Separate from their job title (position) and access level (role).
     */
    public function qmsRoles()
    {
        return $this->hasMany(UserQmsRole::class);
    }

    public function hasQmsRole(\App\Enums\QmsRole $role): bool
    {
        return $this->qmsRoles->contains('role', $role);
    }

    /** Limit a user query to people holding the given QMS role. */
    public function scopeWithQmsRole($query, \App\Enums\QmsRole $role)
    {
        return $query->whereHas('qmsRoles', fn ($q) => $q->where('role', $role->value));
    }

    public function logs() {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }

    public function fullname()
    {
        $middle = $this->middle_name ? ' ' . $this->middle_name : '';
        return "{$this->last_name}, {$this->first_name}{$middle}";
    }
    
    public function ownedSections() {
        return $this->hasMany(Section::class, 'process_owner_id');
    }

    public function reviewedSections() {
        return $this->hasMany(Section::class, 'reviewer_id');
    }

    public function approvedSections() {
        return $this->hasMany(Section::class, 'approver_id');
    }

    public function comments()
    {
        return $this->hasMany(ProcedureComments::class);
    }

    public function clientAssignments()
    {
        return $this->hasMany(ClientUser::class);
    }

    public function clients()
    {
        return $this->belongsToMany(Company::class, 'client_users')
            ->wherePivot('status', 'active')
            ->withPivot(['status', 'revoked_at', 'assigned_by_user_id'])
            ->withTimestamps();
    }
}
