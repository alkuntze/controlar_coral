<?php

namespace App\Listeners;

use App\Enums\AcaoAtividade;
use App\Models\User;
use App\Support\Auditoria\Auditoria;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;

/** Entradas, saídas e tentativas de login no log do sistema. Descoberto automaticamente pelo Laravel. */
class RegistrarAcesso
{
    public function handleLogin(Login $evento): void
    {
        if ($evento->user instanceof User) {
            Auditoria::registrar(AcaoAtividade::Entrou, $evento->user, usuario: $evento->user, detalhes: [
                'Lembrar de mim' => $evento->remember ? true : null,
            ]);
        }
    }

    public function handleLogout(Logout $evento): void
    {
        if ($evento->user instanceof User) {
            Auditoria::registrar(AcaoAtividade::Saiu, $evento->user, usuario: $evento->user);
        }
    }

    /** Senha errada ou usuário inexistente. Quem tentou não é conhecido: o alvo é a conta, se existir. */
    public function handleFailed(Failed $evento): void
    {
        $email = $evento->credentials['email'] ?? null;
        $conta = $evento->user instanceof User ? $evento->user : ($email ? User::where('email', $email)->first() : null);

        Auditoria::registrar(AcaoAtividade::LoginFalhou, $conta, detalhes: [
            'E-mail digitado' => $email,
            'Motivo' => $conta ? 'Senha incorreta' : 'E-mail não cadastrado',
        ], descricao: $conta ? null : $email);
    }

    /** Muitas tentativas seguidas: o login fica bloqueado por alguns minutos. */
    public function handleLockout(Lockout $evento): void
    {
        $email = (string) $evento->request->input('email');

        Auditoria::registrar(AcaoAtividade::LoginBloqueado, User::where('email', $email)->first(), detalhes: [
            'E-mail digitado' => $email ?: null,
        ], descricao: $email ?: null);
    }

    public function handlePasswordReset(PasswordReset $evento): void
    {
        if ($evento->user instanceof User) {
            Auditoria::registrar(AcaoAtividade::SenhaRedefinida, $evento->user, usuario: $evento->user);
        }
    }
}
