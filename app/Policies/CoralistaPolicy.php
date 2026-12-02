<?php

namespace App\Policies;

use App\Models\Coralista;
use App\Models\User;

/**
 * Regente e secretária gerenciam todos os coralistas; chefe de naipe só consulta os do próprio naipe.
 * O administrador passa em tudo pelo Gate::before (AppServiceProvider).
 */
class CoralistaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->gerenciaCoral() || ($user->isChefeNaipe() && $user->lideraNaipe());
    }

    public function view(User $user, Coralista $coralista): bool
    {
        return $user->gerenciaCoral()
            || ($user->isChefeNaipe() && $user->naipeLideradoId() === $coralista->naipe_id);
    }

    public function create(User $user): bool
    {
        return $user->gerenciaCoral();
    }

    public function update(User $user, Coralista $coralista): bool
    {
        return $user->gerenciaCoral() && ! $coralista->anonimizado();
    }

    /** Exclusão de dados pela LGPD (anonimização). */
    public function anonimizar(User $user, Coralista $coralista): bool
    {
        return $user->gerenciaCoral() && ! $coralista->anonimizado();
    }

    /** Mensagem individual no WhatsApp: quem vê o coralista pode chamar (o líder, só o próprio naipe). */
    public function contatar(User $user, Coralista $coralista): bool
    {
        return $this->view($user, $coralista) && ! $coralista->anonimizado();
    }

    /** LGPD: entregar ao coralista os dados que o coral guarda sobre ele. */
    public function exportarDados(User $user, Coralista $coralista): bool
    {
        return $user->gerenciaCoral() && ! $coralista->anonimizado();
    }

    /** Lista de coralistas em CSV ou para imprimir (o líder, só o próprio naipe). */
    public function exportar(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function importar(User $user): bool
    {
        return $user->gerenciaCoral();
    }
}
