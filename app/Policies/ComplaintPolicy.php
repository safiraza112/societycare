<?php

namespace App\Policies;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        // Admins may do everything except resident-only actions.
        if ($user->isAdmin() && ! in_array($ability, ['update', 'reopen', 'rate', 'create'], true)) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Complaint $complaint): bool
    {
        return $this->owns($user, $complaint)
            || ($user->isStaff() && (int) $complaint->assigned_to === (int) $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isResident() && $user->is_approved && $user->is_active;
    }

    /** Residents may edit/delete only while the complaint is still Pending. */
    public function update(User $user, Complaint $complaint): bool
    {
        return $this->owns($user, $complaint) && $complaint->status === ComplaintStatus::Pending;
    }

    public function delete(User $user, Complaint $complaint): bool
    {
        return $this->owns($user, $complaint) && $complaint->status === ComplaintStatus::Pending;
    }

    public function comment(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint) && $complaint->status !== ComplaintStatus::Closed;
    }

    public function updateStatus(User $user, Complaint $complaint): bool
    {
        return $user->isStaff() && (int) $complaint->assigned_to === (int) $user->id;
    }

    public function assign(User $user, Complaint $complaint): bool
    {
        return false; // admin only (granted in before())
    }

    public function rate(User $user, Complaint $complaint): bool
    {
        return $this->owns($user, $complaint)
            && $complaint->status === ComplaintStatus::Resolved
            && ! $complaint->feedback()->exists();
    }

    public function reopen(User $user, Complaint $complaint): bool
    {
        return $this->owns($user, $complaint) && $complaint->status === ComplaintStatus::Resolved;
    }

    protected function owns(User $user, Complaint $complaint): bool
    {
        return $user->isResident() && (int) $complaint->user_id === (int) $user->id;
    }
}
