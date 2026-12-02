<?php

namespace App\Enums;

/** Confirmação de quem está na escala de um evento, lançada pela diretoria. */
enum Confirmacao: string
{
    case Pendente = 'pendente';
    case Confirmado = 'confirmado';
    case Recusado = 'recusado';

    public function label(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Confirmado => 'Confirmado',
            self::Recusado => 'Não vai',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function opcoes(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
