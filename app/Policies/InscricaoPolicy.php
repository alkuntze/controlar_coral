<?php

namespace App\Policies;

use App\Models\User;

/** Inscrições de interessados. Ninguém inscrito tem naipe: perfil restrito a um naipe não acessa. */
class InscricaoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('inscricoes.ver') && ! $user->restritoAoNaipe();
    }

    /** Situação, anotações, grupo do WhatsApp e exclusão. */
    public function gerenciar(User $user): bool
    {
        return $user->pode('inscricoes.gerenciar') && $this->viewAny($user);
    }

    /** Aprovar cria um coralista: exige também poder cadastrar. */
    public function aprovar(User $user): bool
    {
        return $this->gerenciar($user) && $user->pode('coralistas.cadastrar');
    }

    /** Período e visual da página pública. */
    public function configurar(User $user): bool
    {
        return $user->pode('inscricoes.configurar') && $this->viewAny($user);
    }
}
