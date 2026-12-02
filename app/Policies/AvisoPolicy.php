<?php

namespace App\Policies;

use App\Models\Aviso;
use App\Models\User;

/**
 * Regente e secretária mandam avisos para todos ou para alguns naipes.
 * O líder de naipe vê os avisos que chegam ao naipe dele e cria avisos só para o próprio naipe.
 */
class AvisoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->gerenciaCoral() || ($user->isChefeNaipe() && $user->lideraNaipe());
    }

    public function view(User $user, Aviso $aviso): bool
    {
        if ($user->gerenciaCoral()) {
            return true;
        }

        $naipe = $user->naipeLideradoId();

        return $user->isChefeNaipe() && $naipe !== null && $aviso->chegaAoNaipe($naipe);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** O líder só mexe nos avisos que ele mesmo escreveu. */
    public function update(User $user, Aviso $aviso): bool
    {
        return $user->gerenciaCoral()
            || ($user->isChefeNaipe() && $user->lideraNaipe() && $aviso->user_id === $user->id);
    }

    public function delete(User $user, Aviso $aviso): bool
    {
        return $this->update($user, $aviso);
    }

    public function enviarEmail(User $user, Aviso $aviso): bool
    {
        return $this->update($user, $aviso);
    }
}
