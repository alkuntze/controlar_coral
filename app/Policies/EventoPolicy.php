<?php

namespace App\Policies;

use App\Models\Evento;
use App\Models\User;

/**
 * Regente e secretária montam eventos, setlist, escala e mapa de palco.
 * O líder de naipe consulta e lança as confirmações do próprio naipe (o recorte é feito no controller).
 */
class EventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->gerenciaCoral() || ($user->isChefeNaipe() && $user->lideraNaipe());
    }

    public function view(User $user, Evento $evento): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->gerenciaCoral();
    }

    public function update(User $user, Evento $evento): bool
    {
        return $user->gerenciaCoral();
    }

    public function delete(User $user, Evento $evento): bool
    {
        return $user->gerenciaCoral();
    }

    public function confirmar(User $user, Evento $evento): bool
    {
        return $this->viewAny($user);
    }
}
