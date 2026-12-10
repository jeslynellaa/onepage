<?php

namespace App\Policies;

use App\Models\ClientUser;
use App\Models\Risk;
use App\Models\User;

class RiskPolicy
{
    /**
     * An FCU consultant with a live assignment to the risk's company may set up
     * (create/edit) risks on the client's behalf, but never verify/close —
     * those stay gated to the client's own section reviewer/approver.
     */
    private function isAssignedConsultant(User $user, int $companyId): bool
    {
        return $user->company_id === 1
            && ClientUser::where('user_id', $user->id)
                ->where('company_id', $companyId)
                ->active()
                ->exists();
    }

    /**
     * A risk has no owner field of its own — whichever process/section it's raised
     * against, that section's process owner is the one who owns it.
     */
    private function isProcessOwner(User $user, Risk $risk): bool
    {
        return $risk->section && $user->id === $risk->section->process_owner_id;
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Risk $risk): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Risk $risk): bool
    {
        return
            $this->isProcessOwner($user, $risk) ||
            $user->role === 'Document Controller' ||
            $this->isAssignedConsultant($user, $risk->company_id);
    }

    /**
     * Add or update an inherent/residual assessment.
     */
    public function assess(User $user, Risk $risk): bool
    {
        return
            $risk->status !== 'Closed' &&
            (
                $this->isProcessOwner($user, $risk) ||
                ($risk->section && $user->id === $risk->section->reviewer_id) ||
                $user->role === 'Document Controller' ||
                $this->isAssignedConsultant($user, $risk->company_id)
            );
    }

    /**
     * Add or update a treatment/action plan entry.
     */
    public function treat(User $user, Risk $risk): bool
    {
        return
            $risk->status !== 'Closed' &&
            (
                $this->isProcessOwner($user, $risk) ||
                $user->role === 'Document Controller' ||
                $this->isAssignedConsultant($user, $risk->company_id)
            );
    }

    /**
     * Record the effectiveness review / verification of a treatment.
     */
    public function verify(User $user, Risk $risk): bool
    {
        return
            $risk->section &&
            ($user->id === $risk->section->reviewer_id || $user->id === $risk->section->approver_id);
    }

    /**
     * Close the risk once its treatments are verified.
     */
    public function close(User $user, Risk $risk): bool
    {
        return $this->verify($user, $risk);
    }

    public function viewRevisionHistory(User $user, Risk $risk): bool
    {
        return
            $user->role === 'Document Controller' ||
            $this->isProcessOwner($user, $risk);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Risk $risk): bool
    {
        return
            $this->isProcessOwner($user, $risk) ||
            $user->role === 'Document Controller';
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Risk $risk): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Risk $risk): bool
    {
        return false;
    }
}
