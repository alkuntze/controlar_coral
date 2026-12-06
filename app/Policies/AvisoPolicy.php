<?php

namespace App\Policies;

use App\Models\Aviso;
use App\Models\User;

/**
 * Avisos. Quem cadastra edita os próprios; "editar" libera os avisos de todos.
 * Perfil restrito a um naipe vê os avisos que chegam ao naipe dele.
 */
class AvisoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('avisos.ver');
    }

    public function view(User $user, Aviso $aviso): bool
    {
        if (! $user->pode('avisos.ver')) {
            return false;
        }

        return ! $user->restritoAoNaipe() || $aviso->chegaAoNaipe((int) $user->naipeRestrito());
    }

    public function create(User $user): bool
    {
        return $user->pode('avisos.cadastrar');
    }

    public function update(User $user, Aviso $aviso): bool
    {
        return $user->pode('avisos.editar')
            || ($user->pode('avisos.cadastrar') && $aviso->user_id === $user->id);
    }

    public function delete(User $user, Aviso $aviso): bool
    {
        return $this->update($user, $aviso);
    }

    public function enviarEmail(User $user, Aviso $aviso): bool
    {
        return $this->update($user, $aviso)
            && ($user->pode('avisos.email') || $aviso->user_id === $user->id);
    }
}
