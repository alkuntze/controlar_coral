<?php

namespace App\Policies;

use App\Models\GrupoWhatsapp;
use App\Models\User;

/** Regente e secretária cadastram os grupos e enviam mensagens. O administrador passa pelo Gate::before. */
class GrupoWhatsappPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->gerenciaCoral();
    }

    public function create(User $user): bool
    {
        return $user->gerenciaCoral();
    }

    public function update(User $user, GrupoWhatsapp $grupo): bool
    {
        return $user->gerenciaCoral();
    }

    /** Grupo com histórico de envios não é excluído, só desativado. */
    public function delete(User $user, GrupoWhatsapp $grupo): bool
    {
        return $user->gerenciaCoral() && ! $grupo->envios()->exists();
    }

    public function enviar(User $user): bool
    {
        return $user->gerenciaCoral();
    }
}
