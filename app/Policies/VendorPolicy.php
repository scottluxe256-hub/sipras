<?php

namespace App\Policies;

use App\Models\User;

class VendorPolicy
{
    public function manage(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isTreasurer();
    }
}
