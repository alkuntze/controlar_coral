<?php

namespace App\Policies;

use App\Models\AusenciaAvisada;
use App\Models\User;

/** Regente lança ausências de todos; chefe de naipe, só do próprio naipe. */
class AusenciaAvisadaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRegente() || ($user->isChefeNaipe() && $user->lideraNaipe());
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, AusenciaAvisada $ausencia): bool
    {
        return $user->isRegente()
            || ($user->isChefeNaipe() && $user->naipeLideradoId() === $ausencia->coralista->naipe_id);
    }
}
