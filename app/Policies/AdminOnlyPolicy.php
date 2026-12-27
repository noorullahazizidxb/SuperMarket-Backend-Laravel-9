<?php

namespace App\Policies;

use App\Models\User;

/** Shared rule for master data: everyone may view, create and edit; only an administrator may delete. */
class AdminOnlyPolicy
{
    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
