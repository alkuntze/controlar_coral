<?php

namespace App\Policies;

use App\Models\Ensaio;
use App\Models\User;

/** Ensaios e chamada. Perfil restrito a um naipe faz a chamada só do próprio naipe (recorte no controller). */
class EnsaioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('ensaios.ver');
    }

    public function view(User $user, Ensaio $ensaio): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->pode('ensaios.cadastrar');
    }

    public function update(User $user, Ensaio $ensaio): bool
    {
        return $user->pode('ensaios.editar');
    }

    public function delete(User $user, Ensaio $ensaio): bool
    {
        return $user->pode('ensaios.excluir') && ! $ensaio->presencas()->exists();
    }

    public function chamada(User $user, Ensaio $ensaio): bool
    {
        return $user->pode('ensaios.chamada');
    }
}
