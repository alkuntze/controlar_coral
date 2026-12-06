<?php

namespace App\Policies;

use App\Models\PerfilAcesso;
use App\Models\User;

/** Perfis de acesso do coral. O perfil Administrador não se edita nem se exclui. */
class PerfilAcessoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('usuarios.perfis');
    }

    public function create(User $user): bool
    {
        return $user->pode('usuarios.perfis');
    }

    public function update(User $user, PerfilAcesso $perfil): bool
    {
        return $user->pode('usuarios.perfis') && ! $perfil->administrador;
    }

    public function delete(User $user, PerfilAcesso $perfil): bool
    {
        return $this->update($user, $perfil);
    }
}
