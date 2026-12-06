<?php

namespace App\Policies;

use App\Models\User;

/** Naipes: ver a estrutura e gerenciar subnaipes e líderes. */
class NaipePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('naipes.ver') || $user->pode('naipes.gerenciar');
    }

    public function update(User $user): bool
    {
        return $user->pode('naipes.gerenciar');
    }
}
