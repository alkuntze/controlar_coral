<?php

namespace App\Policies;

use App\Models\Ensaio;
use App\Models\User;

/**
 * Regente cadastra a agenda; chefe de naipe consulta e faz a chamada do próprio naipe
 * (o recorte por naipe é feito no controller). O administrador passa pelo Gate::before.
 */
class EnsaioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRegente() || $user->isChefeNaipe();
    }

    public function view(User $user, Ensaio $ensaio): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isRegente();
    }

    public function update(User $user, Ensaio $ensaio): bool
    {
        return $user->isRegente();
    }

    /** Ensaio com chamada não é excluído, só cancelado: senão a frequência muda sem rastro. */
    public function delete(User $user, Ensaio $ensaio): bool
    {
        return $user->isRegente() && ! $ensaio->presencas()->exists();
    }

    public function chamada(User $user, Ensaio $ensaio): bool
    {
        return $user->isRegente() || ($user->isChefeNaipe() && $user->naipe_id !== null);
    }
}
