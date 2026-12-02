<?php

namespace App\Enums;

enum StatusObra: string
{
    case EmEstudo = 'em_estudo';
    case Pronta = 'pronta';
    case Arquivada = 'arquivada';

    public function label(): string
    {
        return match ($this) {
            self::EmEstudo => 'Em estudo',
            self::Pronta => 'Pronta',
            self::Arquivada => 'Arquivada',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function opcoes(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
