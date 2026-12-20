<?php

namespace App\Policies;

use App\Models\Coralista;
use App\Models\User;

/** Coralistas. Perfil restrito a um naipe só enxerga os do próprio naipe. */
class CoralistaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode('coralistas.ver');
    }

    public function view(User $user, Coralista $coralista): bool
    {
        return $user->pode('coralistas.ver') && $user->alcancaNaipe($coralista->naipe_id);
    }

    public function create(User $user): bool
    {
        return $user->pode('coralistas.cadastrar');
    }

    public function update(User $user, Coralista $coralista): bool
    {
        return $user->pode('coralistas.editar') && $user->alcancaNaipe($coralista->naipe_id) && ! $coralista->anonimizado();
    }

    /** Exclusão de dados pela LGPD (anonimização). */
    public function anonimizar(User $user, Coralista $coralista): bool
    {
        return $user->pode('coralistas.dados_pessoais') && ! $coralista->anonimizado();
    }

    /** Mensagem individual no WhatsApp: quem vê o coralista pode chamar. */
    public function contatar(User $user, Coralista $coralista): bool
    {
        return $this->view($user, $coralista) && ! $coralista->anonimizado();
    }

    /** Teste de voz: define o naipe, então não vale para perfil restrito a um naipe. */
    public function testarVoz(User $user): bool
    {
        return $user->pode('coralistas.teste_voz') && ! $user->restritoAoNaipe();
    }

    /** LGPD: entregar ao coralista os dados que o coral guarda sobre ele. */
    public function exportarDados(User $user, Coralista $coralista): bool
    {
        return $user->pode('coralistas.dados_pessoais') && ! $coralista->anonimizado();
    }

    /** Lista de coralistas em CSV ou para imprimir (o restrito, só o próprio naipe). */
    public function exportar(User $user): bool
    {
        return $user->pode('coralistas.exportar');
    }

    public function importar(User $user): bool
    {
        return $user->pode('coralistas.importar');
    }
}
