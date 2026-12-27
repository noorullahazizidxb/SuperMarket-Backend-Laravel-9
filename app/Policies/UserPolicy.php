<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->isAdmin() && ! $actor->is($target);
    }
}
