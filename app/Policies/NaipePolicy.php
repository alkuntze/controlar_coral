<?php

namespace App\Policies;

use App\Models\User;

/** Regente ajusta subnaipes; o administrador passa pelo Gate::before. */
class NaipePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRegente() || ($user->isChefeNaipe() && $user->lideraNaipe());
    }

    public function update(User $user): bool
    {
        return $user->isRegente();
    }
}
