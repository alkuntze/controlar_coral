<?php

namespace App\Enums;

enum TipoEvento: string
{
    case Celebracao = 'celebracao';
    case Apresentacao = 'apresentacao';

    public function label(): string
    {
        return match ($this) {
            self::Celebracao => 'Celebração',
            self::Apresentacao => 'Apresentação',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function opcoes(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
