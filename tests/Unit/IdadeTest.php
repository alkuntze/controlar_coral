<?php

namespace Tests\Unit;

use App\Support\Idade;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Os mesmos casos valem para a prévia do formulário (resources/js/lib/idade.ts). */
class IdadeTest extends TestCase
{
    public static function casos(): array
    {
        return [
            'comum' => ['1973-10-24', '2026-12-06', '53 anos, 1 mês e 12 dias'],
            'dia do aniversário' => ['1990-12-06', '2026-12-06', '36 anos, 0 meses e 0 dias'],
            'véspera do aniversário' => ['1990-12-07', '2026-12-06', '35 anos, 11 meses e 29 dias'],
            'nasceu hoje' => ['2026-12-06', '2026-12-06', '0 anos, 0 meses e 0 dias'],
            '31 em fevereiro' => ['2025-01-31', '2025-02-28', '0 anos, 1 mês e 0 dias'],
            'dia seguinte ao fim de fevereiro' => ['2025-01-31', '2025-03-01', '0 anos, 1 mês e 1 dia'],
            '29/02 em ano comum' => ['2000-02-29', '2001-02-28', '1 ano, 0 meses e 0 dias'],
            'véspera do 29/02 em ano comum' => ['2000-02-29', '2001-02-27', '0 anos, 11 meses e 29 dias'],
            '29/02 em ano bissexto' => ['2000-02-29', '2004-02-29', '4 anos, 0 meses e 0 dias'],
            'mês de 31 dias' => ['1980-03-15', '2026-03-14', '45 anos, 11 meses e 27 dias'],
            'dia 30 passando por fevereiro' => ['1980-10-30', '2026-03-29', '45 anos, 4 meses e 29 dias'],
            'futuro' => ['2026-12-07', '2026-12-06', ''],
        ];
    }

    #[DataProvider('casos')]
    public function test_idade(string $nascimento, string $referencia, string $esperado): void
    {
        $this->assertSame($esperado, Idade::formatar(CarbonImmutable::parse($nascimento), CarbonImmutable::parse($referencia)));
    }

    public function test_sem_data_fica_vazio(): void
    {
        $this->assertSame('', Idade::formatar(null));
    }
}
