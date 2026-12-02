<?php

namespace App\Policies;

use App\Models\Coralista;
use App\Models\User;

/**
 * Regente e secretária gerenciam todos os coralistas; chefe de naipe só consulta os do próprio naipe.
 * O administrador passa em tudo pelo Gate::before (AppServiceProvider).
 */
class CoralistaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->gerenciaCoral() || ($user->isChefeNaipe() && $user->lideraNaipe());
    }

    public function view(User $user, Coralista $coralista): bool
    {
        return $user->gerenciaCoral()
            || ($user->isChefeNaipe() && $user->naipeLideradoId() === $coralista->naipe_id);
    }

    public function create(User $user): bool
    {
        return $user->gerenciaCoral();
    }

    public function update(User $user, Coralista $coralista): bool
    {
        return $user->gerenciaCoral() && ! $coralista->anonimizado();
    }

    /** Exclusão de dados pela LGPD (anonimização). */
    public function anonimizar(User $user, Coralista $coralista): bool
    {
        return $user->gerenciaCoral() && ! $coralista->anonimizado();
    }

    public function importar(User $user): bool
    {
        return $user->gerenciaCoral();
    }
}
