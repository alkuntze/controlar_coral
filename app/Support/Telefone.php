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

    /** 5551999998888 → (51) 99999-8888 (mesma regra de formatarTelefone no front). */
    public static function formatar(?string $telefone): string
    {
        if (! $telefone) {
            return '';
        }

        $local = str_starts_with($telefone, '55') ? substr($telefone, 2) : $telefone;
        $ddd = substr($local, 0, 2);
        $numero = substr($local, 2);

        return match (strlen($numero)) {
            9 => "({$ddd}) ".substr($numero, 0, 5).'-'.substr($numero, 5),
            8 => "({$ddd}) ".substr($numero, 0, 4).'-'.substr($numero, 4),
            default => $telefone,
        };
    }
}
