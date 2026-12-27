<?php

namespace App\Policies;

use App\Models\User;

/** Money accounts are managed by administrators; cashiers can only read them. */
class AccountPolicy extends AdminOnlyPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user): bool
    {
        return $user->isAdmin();
    }
}
