<?php

namespace App\Support;

/** Telefone para WhatsApp: só dígitos, com DDI 55 quando vier só DDD + número. */
class Telefone
{
    public static function normalizar(?string $telefone): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $telefone);

        if ($digitos === '') {
            return null;
        }

        // DDD + número (10 ou 11 dígitos): acrescenta o DDI do Brasil.
        if (strlen($digitos) <= 11) {
            $digitos = '55'.ltrim($digitos, '0');
        }

        return $digitos;
    }
}
