<?php

namespace App\Policies;

use App\Models\User;

/**
 * Só o administrador gerencia usuários (liberado pelo Gate::before).
 * A proteção do master fica no model User, porque o Gate::before passaria por cima dela.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, User $model): bool
    {
        return false;
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
