<?php

namespace App\Services;

use App\Enums\StatusPresenca;
use App\Models\Ensaio;
use App\Models\Presenca;
use App\Support\CoralAtual;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * % de presença calculado na consulta: (presente + atraso) / chamadas em ensaios não cancelados.
 * O atraso conta como presença, mas continua contado à parte.
 */
class Frequencia
{
    /**
     * @param  list<int>|null  $ensaioIds  restringe a estes ensaios (ex.: os últimos 3)
     * @return Collection<int, array{coralista_id: int, total: int, presentes: int, atrasos: int, faltas: int, justificadas: int, percentual: float}>
     */
    public static function porCoralista(?CarbonInterface $de, ?CarbonInterface $ate, ?int $naipeId = null, ?array $ensaioIds = null): Collection
    {
        return self::agrupar('presencas.coralista_id', $de, $ate, $naipeId, $ensaioIds)
            ->map(fn (array $l) => ['coralista_id' => (int) $l['chave'], ...self::totais($l)]);
    }

    /**
     * @param  list<int>|null  $ensaioIds
     * @return Collection<int, array{naipe_id: int, total: int, presentes: int, atrasos: int, faltas: int, justificadas: int, percentual: float}>
     */
    public static function porNaipe(?CarbonInterface $de, ?CarbonInterface $ate, ?int $naipeId = null, ?array $ensaioIds = null): Collection
    {
        return self::agrupar('presencas.naipe_id', $de, $ate, $naipeId, $ensaioIds)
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

    /** @param  list<int>|null  $ensaioIds */
    private static function agrupar(string $coluna, ?CarbonInterface $de, ?CarbonInterface $ate, ?int $naipeId, ?array $ensaioIds): Collection
    {
        $soma = fn (StatusPresenca $s) => "sum(case when presencas.status = '{$s->value}' then 1 else 0 end)";

        return Presenca::query()
            ->join('ensaios', 'ensaios.id', '=', 'presencas.ensaio_id')
            // presencas não tem coral_id (tabela filha): o coral vem do ensaio.
            ->where('ensaios.coral_id', CoralAtual::exigirId('frequência'))
            ->where('ensaios.cancelado', false)
            ->when($de, fn (Builder $q) => $q->whereDate('ensaios.data', '>=', $de))
            ->when($ate, fn (Builder $q) => $q->whereDate('ensaios.data', '<=', $ate))
            ->when($naipeId, fn (Builder $q) => $q->where('presencas.naipe_id', $naipeId))
            ->when($ensaioIds !== null, fn (Builder $q) => $q->whereIn('presencas.ensaio_id', $ensaioIds))
            ->groupBy($coluna)
            ->selectRaw("{$coluna} as chave, count(*) as total, "
                .$soma(StatusPresenca::Presente).' as presentes, '
                .$soma(StatusPresenca::Atraso).' as atrasos, '
                .$soma(StatusPresenca::Falta).' as faltas, '
                .$soma(StatusPresenca::FaltaJustificada).' as justificadas')
            ->toBase()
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
