<?php

namespace App\Http\Controllers;

use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Naipe;
use App\Services\Frequencia;
use App\Support\Paginacao;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** % de presença por naipe e por coralista num período. A exportação usa o mesmo relatório. */
class FrequenciaController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', Ensaio::class);

        $user = $request->user();
        [$de, $ate, $naipeId] = self::periodo($request);
        $naipes = Naipe::orderBy('ordem')->get(['id', 'nome']);
        $relatorio = self::relatorio($de, $ate, $naipeId);

        return Inertia::render('ensaios/frequencia', [
            'filtros' => [
                'de' => $de->toDateString(),
                'ate' => $ate->toDateString(),
                'naipe' => $naipeId ? (string) $naipeId : '',
            ],
            ...$relatorio,
            'porCoralista' => Paginacao::colecao($relatorio['porCoralista'], $request),
            'naipes' => $user->isChefeNaipe() ? [] : $naipes->map(fn (Naipe $n) => ['value' => $n->id, 'label' => $n->nome]),
        ]);
    }

    /**
     * Período e naipe pedidos (padrão: últimos 3 meses). O líder de naipe fica sempre no próprio naipe.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface, 2: ?int}
     */
    public static function periodo(Request $request): array
    {
        $user = $request->user();

        return [
            self::data($request->query('de')) ?? today()->subMonths(3),
            self::data($request->query('ate')) ?? today(),
            $user->isChefeNaipe() ? $user->naipeLideradoId() : ($request->integer('naipe') ?: null),
        ];
    }

    /** @return array{ensaios: int, porNaipe: Collection<int, array<string, mixed>>, porCoralista: Collection<int, array<string, mixed>>} */
    public static function relatorio(CarbonInterface $de, CarbonInterface $ate, ?int $naipeId): array
    {
        $naipes = Naipe::orderBy('ordem')->get(['id', 'nome', 'sigla', 'ordem'])->keyBy('id');
        $porCoralista = Frequencia::porCoralista($de, $ate, $naipeId);
        $coralistas = Coralista::with('naipe:id,sigla')
            ->whereIn('id', $porCoralista->pluck('coralista_id'))
            ->get(['id', 'nome', 'naipe_id', 'anonimizado_em'])
            ->keyBy('id');

        return [
            'ensaios' => Ensaio::validos()->whereDate('data', '>=', $de)->whereDate('data', '<=', $ate)->whereHas('presencas')->count(),
            'porNaipe' => Frequencia::porNaipe($de, $ate, $naipeId)
                ->map(fn (array $l) => [...$l, 'naipe' => $naipes[$l['naipe_id']]->nome ?? '—'])
                ->sortBy(fn (array $l) => $naipes[$l['naipe_id']]->ordem ?? 99)
                ->values(),
            'porCoralista' => $porCoralista
                ->map(fn (array $l) => [
                    ...$l,
                    'nome' => $coralistas[$l['coralista_id']]->nome ?? '—',
                    'naipe' => $coralistas[$l['coralista_id']]?->naipe->sigla,
                ])
                ->sortBy([['percentual', 'asc'], ['nome', 'asc']])
                ->values(),
        ];
    }

    private static function data(mixed $valor): ?Carbon
    {
        if (! is_string($valor) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $valor);
        } catch (\Throwable) {
            return null;
        }
    }
}
