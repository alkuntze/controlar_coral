<?php

namespace App\Policies;

use App\Models\Obra;
use App\Models\User;

/** Regente e secretária cuidam do repertório; o líder de naipe consulta e copia os links. */
class ObraPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->gerenciaCoral() || ($user->isChefeNaipe() && $user->lideraNaipe());
    }

    public function view(User $user, Obra $obra): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->gerenciaCoral();
    }

    public function update(User $user, Obra $obra): bool
    {
        return $user->gerenciaCoral();
    }

    public function delete(User $user, Obra $obra): bool
    {
        return $user->gerenciaCoral();
    }
}
