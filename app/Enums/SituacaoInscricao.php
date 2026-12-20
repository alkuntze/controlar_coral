<?php

namespace App\Enums;

/** Andamento da inscrição de um interessado. "Aprovada" só pela tela de aprovação, que cria o coralista. */
enum SituacaoInscricao: string
{
    case Nova = 'nova';
    case EmContato = 'em_contato';
    case Aprovada = 'aprovada';
    case Recusada = 'recusada';

    public function label(): string
    {
        return match ($this) {
            self::Nova => 'Nova',
            self::EmContato => 'Em contato',
            self::Aprovada => 'Aprovada',
            self::Recusada => 'Recusada',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function opcoes(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
