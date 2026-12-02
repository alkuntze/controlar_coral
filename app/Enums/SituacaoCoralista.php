<?php

namespace App\Enums;

enum SituacaoCoralista: string
{
    case Ativo = 'ativo';
    case Afastado = 'afastado';
    case Desligado = 'desligado';

    public function label(): string
    {
        return match ($this) {
            self::Ativo => 'Ativo',
            self::Afastado => 'Afastado',
            self::Desligado => 'Desligado',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function opcoes(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
