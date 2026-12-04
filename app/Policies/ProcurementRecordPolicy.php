<?php

namespace App\Policies;

use App\Models\User;

class ProcurementRecordPolicy
{
    public function manage(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isTreasurer();
    }
}
