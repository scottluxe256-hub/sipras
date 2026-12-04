<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkOrder;

class WorkOrderPolicy
{
    public function updateChecklist(User $user, WorkOrder $workOrder): bool
    {
        return $user->isSuperAdmin()
            || ($user->isTechnician() && (int) $workOrder->teknisi_id === (int) $user->id);
    }
}
