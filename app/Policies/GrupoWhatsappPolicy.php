<?php

namespace App\Policies;

use App\Models\GrupoWhatsapp;
use App\Models\User;

/** Grupos do WhatsApp e envio de mensagens prontas. */
class GrupoWhatsappPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('whatsapp.grupos');
    }

    public function create(User $user): bool
    {
        return $user->pode('whatsapp.grupos');
    }

    public function update(User $user, GrupoWhatsapp $grupo): bool
    {
        return $user->pode('whatsapp.grupos');
    }

    public function delete(User $user, GrupoWhatsapp $grupo): bool
    {
        return $user->pode('whatsapp.grupos') && ! $grupo->envios()->exists();
    }

    public function enviar(User $user): bool
    {
        return $user->pode('whatsapp.enviar');
    }
}
