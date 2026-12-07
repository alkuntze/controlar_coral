<?php

namespace App\Policies;

use App\Models\Evento;
use App\Models\User;

/** Eventos: dados, setlist e escala, mapa do palco e confirmações (o restrito confirma só o próprio naipe). */
class EventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('eventos.ver');
    }

    public function view(User $user, Evento $evento): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->pode('eventos.cadastrar');
    }

    public function update(User $user, Evento $evento): bool
    {
        return $user->pode('eventos.editar');
    }

    /** Setlist e escala. */
    public function escala(User $user, Evento $evento): bool
    {
        return $user->pode('eventos.escala');
    }

    public function palco(User $user, Evento $evento): bool
    {
        return $user->pode('eventos.palco');
    }

    public function delete(User $user, Evento $evento): bool
    {
        return $user->pode('eventos.excluir');
    }

    public function confirmar(User $user, Evento $evento): bool
    {
        return $user->pode('eventos.confirmar');
    }

    /** Chamada depois do evento (o restrito faz só a do próprio naipe: recorte no controller). */
    public function chamada(User $user, Evento $evento): bool
    {
        return $user->pode('eventos.chamada');
    }
}
