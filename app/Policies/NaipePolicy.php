<?php

namespace App\Policies;

use App\Models\User;

/** Regente ajusta subnaipes e o líder; secretária e chefe de naipe só consultam; o administrador passa pelo Gate::before. */
class NaipePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->gerenciaCoral() || ($user->isChefeNaipe() && $user->lideraNaipe());
    }

    public function update(User $user): bool
    {
        return $user->isRegente();
    }
}
