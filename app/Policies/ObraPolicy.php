<?php

namespace App\Policies;

use App\Models\Obra;
use App\Models\User;

/** Repertório: obras, arquivos e solistas. */
class ObraPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('repertorio.ver');
    }

    public function view(User $user, Obra $obra): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->pode('repertorio.cadastrar');
    }

    public function update(User $user, Obra $obra): bool
    {
        return $user->pode('repertorio.editar');
    }

    public function delete(User $user, Obra $obra): bool
    {
        return $user->pode('repertorio.excluir');
    }
}
