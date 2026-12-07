<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Idade exata em anos, meses e dias.
 *
 * Conta os meses inteiros de calendário desde o nascimento e os dias que sobram.
 * Quando o mês não tem o dia do nascimento (31 → abril, 29/02 → ano comum), vale o último dia do mês:
 * quem nasceu em 29/02 completa ano em 28/02. Só usa a data, sem horário.
 *
 * A prévia do formulário (resources/js/lib/idade.ts) segue a mesma regra; mudou aqui, mude lá.
 */
class Idade
{
    /** @return array{anos: int, meses: int, dias: int}|null null sem data ou com nascimento no futuro. */
    public static function calcular(?CarbonInterface $nascimento, ?CarbonInterface $referencia = null): ?array
    {
        if ($nascimento === null) {
            return null;
        }

        $nasc = CarbonImmutable::create($nascimento->year, $nascimento->month, $nascimento->day);
        $ref = $referencia ?? today();
        $ref = CarbonImmutable::create($ref->year, $ref->month, $ref->day);

        if ($ref->lt($nasc)) {
            return null;
        }

        $meses = ($ref->year - $nasc->year) * 12 + ($ref->month - $nasc->month);

        // O "mesversário" deste mês ainda não chegou: o último mês não está completo.
        if ($ref->day < min($nasc->day, $ref->daysInMonth)) {
            $meses--;
        }

        $base = $nasc->addMonthsNoOverflow($meses);

        return [
            'anos' => intdiv($meses, 12),
            'meses' => $meses % 12,
            'dias' => (int) $base->diffInDays($ref),
        ];
    }

    /** "52 anos, 1 mês e 13 dias", ou '' sem data. */
    public static function formatar(?CarbonInterface $nascimento, ?CarbonInterface $referencia = null): string
    {
        $idade = self::calcular($nascimento, $referencia);

        if ($idade === null) {
            return '';
        }

        return sprintf('%s, %s e %s',
            self::plural($idade['anos'], 'ano', 'anos'),
            self::plural($idade['meses'], 'mês', 'meses'),
            self::plural($idade['dias'], 'dia', 'dias'),
        );
    }

    private static function plural(int $n, string $singular, string $plural): string
    {
        return $n.' '.($n === 1 ? $singular : $plural);
    }
}
