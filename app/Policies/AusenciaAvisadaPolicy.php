<?php

namespace App\Policies;

use App\Models\AusenciaAvisada;
use App\Models\User;

/** Ausências avisadas. Perfil restrito a um naipe só lança e exclui no próprio naipe (recorte também no controller). */
class AusenciaAvisadaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('ausencias.ver');
    }

    public function create(User $user): bool
    {
        return $user->pode('ausencias.lancar');
    }

    public function delete(User $user, AusenciaAvisada $ausencia): bool
    {
        return $user->pode('ausencias.excluir') && $user->alcancaNaipe($ausencia->coralista->naipe_id);
    }
}
