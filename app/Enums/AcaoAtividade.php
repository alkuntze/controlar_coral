<?php

namespace App\Enums;

/** O que foi feito, no log do sistema. */
enum AcaoAtividade: string
{
    case Criou = 'criou';
    case Alterou = 'alterou';
    case Excluiu = 'excluiu';
    case Entrou = 'entrou';
    case Saiu = 'saiu';
    case EntrouNoCoral = 'entrou_no_coral';
    case LoginFalhou = 'login_falhou';
    case LoginBloqueado = 'login_bloqueado';
    case SenhaRedefinida = 'senha_redefinida';
    case Visualizou = 'visualizou';
    case Exportou = 'exportou';
    case Importou = 'importou';
    case EnviouWhatsapp = 'enviou_whatsapp';
    case EnviouEmail = 'enviou_email';

    public function label(): string
    {
        return match ($this) {
            self::Criou => 'Cadastrou',
            self::Alterou => 'Alterou',
            self::Excluiu => 'Excluiu',
            self::Entrou => 'Entrou no sistema',
            self::Saiu => 'Saiu do sistema',
            self::EntrouNoCoral => 'Entrou no coral',
            self::LoginFalhou => 'Login recusado',
            self::LoginBloqueado => 'Login bloqueado',
            self::SenhaRedefinida => 'Redefiniu a senha',
            self::Visualizou => 'Visualizou',
            self::Exportou => 'Exportou',
            self::Importou => 'Importou',
            self::EnviouWhatsapp => 'WhatsApp',
            self::EnviouEmail => 'E-mail',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function opcoes(): array
    {
        return array_map(fn (self $a) => ['value' => $a->value, 'label' => $a->label()], self::cases());
    }
}
