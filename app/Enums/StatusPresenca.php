<?php

namespace App\Enums;

enum StatusPresenca: string
{
    case Presente = 'presente';
    case Atraso = 'atraso';
    case Falta = 'falta';
    case FaltaJustificada = 'falta_justificada';

    public function label(): string
    {
        return match ($this) {
            self::Presente => 'Presente',
            self::Atraso => 'Atraso',
            self::Falta => 'Falta',
            self::FaltaJustificada => 'Falta justificada',
        };
    }

    /** Atraso conta como presença no % (decisão de 2026-12-02). */
    public function contaComoPresenca(): bool
    {
        return $this === self::Presente || $this === self::Atraso;
    }

    /** @return list<string> */
    public static function valoresDePresenca(): array
    {
        return [self::Presente->value, self::Atraso->value];
    }

    /** @return list<array{value: string, label: string}> */
    public static function opcoes(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
