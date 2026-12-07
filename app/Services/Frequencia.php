<?php

namespace App\Services;

use App\Enums\StatusPresenca;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Support\CoralAtual;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * % de presença calculado na consulta: (presente + atraso) / chamadas.
 * O atraso conta como presença, mas continua contado à parte.
 *
 * Duas origens, sempre medidas em separado: ensaios (não cancelados) e eventos (chamada depois do evento,
 * só com quem estava na escala).
 */
class Frequencia
{
    public const ENSAIOS = 'ensaios';

    public const EVENTOS = 'eventos';

    /** @return list<string> */
    public static function origens(): array
    {
        return [self::ENSAIOS, self::EVENTOS];
    }

    /**
     * @param  list<int>|null  $ids  restringe a estes ensaios ou eventos (ex.: os últimos 3)
     * @param  list<int>|null  $coralistaIds  restringe a estes coralistas
     * @return Collection<int, array{coralista_id: int, total: int, presentes: int, atrasos: int, faltas: int, justificadas: int, percentual: float}>
     */
    public static function porCoralista(?CarbonInterface $de, ?CarbonInterface $ate, ?int $naipeId = null, ?array $ids = null, string $origem = self::ENSAIOS, ?array $coralistaIds = null): Collection
    {
        return self::agrupar('coralista_id', $origem, $de, $ate, $naipeId, $ids, $coralistaIds)
            ->map(fn (array $l) => ['coralista_id' => (int) $l['chave'], ...self::totais($l)]);
    }

    /**
     * @param  list<int>|null  $ids
     * @return Collection<int, array{naipe_id: int, total: int, presentes: int, atrasos: int, faltas: int, justificadas: int, percentual: float}>
     */
    public static function porNaipe(?CarbonInterface $de, ?CarbonInterface $ate, ?int $naipeId = null, ?array $ids = null, string $origem = self::ENSAIOS): Collection
    {
        return self::agrupar('naipe_id', $origem, $de, $ate, $naipeId, $ids)
            ->map(fn (array $l) => ['naipe_id' => (int) $l['chave'], ...self::totais($l)]);
    }

    /**
     * Últimos ensaios já realizados, não cancelados e com chamada feita.
     *
     * @return list<int>
     */
    public static function ultimosEnsaios(int $quantidade = 3): array
    {
        return Ensaio::validos()
            ->whereDate('data', '<=', today())
            ->whereHas('presencas')
            ->orderByDesc('data')
            ->orderByDesc('hora_inicio')
            ->limit($quantidade)
            ->pluck('id')
            ->all();
    }

    /**
     * Últimos eventos já realizados e com chamada feita.
     *
     * @return list<int>
     */
    public static function ultimosEventos(int $quantidade = 3): array
    {
        return Evento::query()
            ->whereDate('data', '<=', today())
            ->whereHas('presencas')
            ->orderByDesc('data')
            ->orderByDesc('hora_inicio')
            ->limit($quantidade)
            ->pluck('id')
            ->all();
    }

    /** Quantos ensaios (não cancelados) ou eventos tiveram chamada no período. */
    public static function realizados(CarbonInterface $de, CarbonInterface $ate, string $origem = self::ENSAIOS): int
    {
        $consulta = $origem === self::EVENTOS ? Evento::query() : Ensaio::validos();

        return $consulta->whereDate('data', '>=', $de)->whereDate('data', '<=', $ate)->whereHas('presencas')->count();
    }

    /**
     * @param  list<int>|null  $ids
     * @param  list<int>|null  $coralistaIds
     */
    private static function agrupar(string $coluna, string $origem, ?CarbonInterface $de, ?CarbonInterface $ate, ?int $naipeId, ?array $ids, ?array $coralistaIds = null): Collection
    {
        [$presencas, $pai, $chave] = match ($origem) {
            self::EVENTOS => ['evento_presencas', 'eventos', 'evento_id'],
            default => ['presencas', 'ensaios', 'ensaio_id'],
        };
        $soma = fn (StatusPresenca $s) => "sum(case when p.status = '{$s->value}' then 1 else 0 end)";

        return DB::table("{$presencas} as p")
            ->join("{$pai} as pai", 'pai.id', '=', "p.{$chave}")
            // As tabelas de presença não têm coral_id (são filhas): o coral vem do ensaio ou do evento.
            ->where('pai.coral_id', CoralAtual::exigirId('frequência'))
            ->when($origem === self::ENSAIOS, fn (QueryBuilder $q) => $q->where('pai.cancelado', false))
            ->when($de, fn (QueryBuilder $q) => $q->whereDate('pai.data', '>=', $de))
            ->when($ate, fn (QueryBuilder $q) => $q->whereDate('pai.data', '<=', $ate))
            ->when($naipeId, fn (QueryBuilder $q) => $q->where('p.naipe_id', $naipeId))
            ->when($ids !== null, fn (QueryBuilder $q) => $q->whereIn("p.{$chave}", $ids))
            ->when($coralistaIds !== null, fn (QueryBuilder $q) => $q->whereIn('p.coralista_id', $coralistaIds))
            ->groupBy("p.{$coluna}")
            ->selectRaw("p.{$coluna} as chave, count(*) as total, "
                .$soma(StatusPresenca::Presente).' as presentes, '
                .$soma(StatusPresenca::Atraso).' as atrasos, '
                .$soma(StatusPresenca::Falta).' as faltas, '
                .$soma(StatusPresenca::FaltaJustificada).' as justificadas')
            ->get()
            ->map(fn ($l) => (array) $l);
    }

    /** @param  array<string, mixed>  $linha */
    private static function totais(array $linha): array
    {
        $total = (int) $linha['total'];
        $presentes = (int) $linha['presentes'];
        $atrasos = (int) $linha['atrasos'];

        return [
            'total' => $total,
            'presentes' => $presentes,
            'atrasos' => $atrasos,
            'faltas' => (int) $linha['faltas'],
            'justificadas' => (int) $linha['justificadas'],
            'percentual' => $total > 0 ? round(($presentes + $atrasos) * 100 / $total, 1) : 0.0,
        ];
    }
}
