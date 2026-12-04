<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    public function view(User $user, Complaint $complaint): bool
    {
        return $user->isSuperAdmin()
            || $user->isComplaintAdmin()
            || $user->isGuru()
            || (int) $complaint->user_id === (int) $user->id
            || ($user->isTechnician() && (int) $complaint->technician_id === (int) $user->id);
    }

    public function update(User $user, Complaint $complaint): bool
    {
        return $user->isUser()
            && (int) $complaint->user_id === (int) $user->id
            && $complaint->status === 'menunggu';
    }

    public function cancel(User $user, Complaint $complaint): bool
    {
        return $this->update($user, $complaint);
    }
}
