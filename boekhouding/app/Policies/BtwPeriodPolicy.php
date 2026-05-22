<?php

namespace App\Policies;

use App\Models\BtwPeriod;
use App\Models\User;

class BtwPeriodPolicy
{
    public function update(User $user, BtwPeriod $btwPeriod): bool
    {
        return $user->id === $btwPeriod->user_id;
    }
}
