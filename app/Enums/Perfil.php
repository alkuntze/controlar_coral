<?php

namespace App\Enums;

enum Perfil: string
{
    case Admin = 'admin';
    case Regente = 'regente';
    case Secretaria = 'secretaria';
    case ChefeNaipe = 'chefe_naipe';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Regente => 'Regente',
            self::Secretaria => 'Secretária',
            self::ChefeNaipe => 'Chefe de naipe',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function opcoes(): array
    {
        return array_map(fn (self $p) => ['value' => $p->value, 'label' => $p->label()], self::cases());
    }
}
