<?php

namespace App\Enums;

enum Perfil: string
{
    case Admin = 'admin';
    case Regente = 'regente';
    case ChefeNaipe = 'chefe_naipe';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Regente => 'Regente',
            self::ChefeNaipe => 'Chefe de naipe',
        };
    }
}
