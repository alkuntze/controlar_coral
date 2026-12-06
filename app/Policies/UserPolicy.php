<?php

namespace App\Policies;

use App\Models\User;

/** Usuários do coral (vínculos): quem tem "usuarios.gerenciar". */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('usuarios.gerenciar');
    }

    public function create(User $user): bool
    {
        return $user->pode('usuarios.gerenciar');
    }

    public function update(User $user, User $model): bool
    {
        return $user->pode('usuarios.gerenciar');
    }

    public function delete(User $user, User $model): bool
    {
        return $user->pode('usuarios.gerenciar');
    }
}
