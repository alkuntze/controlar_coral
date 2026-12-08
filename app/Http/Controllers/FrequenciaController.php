<?php

namespace App\Http\Controllers;

use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Evento;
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

/** % de presença por naipe e por coralista num período, nos ensaios ou nos eventos (abas). A exportação usa o mesmo relatório. */
class FrequenciaController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('verFrequencia');

        $user = $request->user();
        [$de, $ate, $naipeId] = self::periodo($request);
        $origem = self::origem($request);
        $evento = self::evento($request, $de, $ate, $origem);
        $naipes = Naipe::orderBy('ordem')->get(['id', 'nome']);
        $relatorio = self::relatorio($de, $ate, $naipeId, $origem, $evento?->id);

        return Inertia::render('ensaios/frequencia', [
            'filtros' => [
                'de' => $de->toDateString(),
                'ate' => $ate->toDateString(),
                'naipe' => $naipeId ? (string) $naipeId : '',
                'origem' => $origem,
                'evento' => $evento ? (string) $evento->id : '',
            ],
            // Aba Eventos: os eventos do período com chamada, para filtrar um só (pode haver mais de um no mesmo dia).
            'eventos' => $origem === Frequencia::EVENTOS
                ? self::eventosComChamada($de, $ate)->map(fn (Evento $e) => ['value' => $e->id, 'label' => self::rotuloEvento($e)])->values()
                : [],
            ...$relatorio,
            'porCoralista' => Paginacao::colecao($relatorio['porCoralista'], $request),
            'naipes' => $user->restritoAoNaipe() ? [] : $naipes->map(fn (Naipe $n) => ['value' => $n->id, 'label' => $n->nome]),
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
            $user->restritoAoNaipe() ? $user->naipeRestrito() : ($request->integer('naipe') ?: null),
        ];
    }

    /** Ensaios (padrão) ou eventos. */
    public static function origem(Request $request): string
    {
        $origem = (string) $request->query('origem');

        return in_array($origem, Frequencia::origens(), true) ? $origem : Frequencia::ENSAIOS;
    }

    /** Evento escolhido na aba Eventos: precisa ser do período e ter chamada; senão, vale "Todos". */
    public static function evento(Request $request, CarbonInterface $de, CarbonInterface $ate, string $origem): ?Evento
    {
        $id = $request->integer('evento');

        return $origem === Frequencia::EVENTOS && $id > 0
            ? self::eventosComChamada($de, $ate)->firstWhere('id', $id)
            : null;
    }

    /** "24/12/2026 às 19:30 · Cantata de Natal" */
    public static function rotuloEvento(Evento $evento): string
    {
        return $evento->data->format('d/m/Y').' às '.Ensaio::hora($evento->hora_inicio).' · '.$evento->titulo;
    }

    /** @return Collection<int, Evento> */
    private static function eventosComChamada(CarbonInterface $de, CarbonInterface $ate): Collection
    {
        return Evento::query()
            ->whereDate('data', '>=', $de)
            ->whereDate('data', '<=', $ate)
            ->whereHas('presencas')
            ->orderBy('data')
            ->orderBy('hora_inicio')
            ->get(['id', 'titulo', 'data', 'hora_inicio']);
    }

    /** @return array{realizados: int, porNaipe: Collection<int, array<string, mixed>>, porCoralista: Collection<int, array<string, mixed>>} */
    public static function relatorio(CarbonInterface $de, CarbonInterface $ate, ?int $naipeId, string $origem = Frequencia::ENSAIOS, ?int $eventoId = null): array
    {
        $naipes = Naipe::orderBy('ordem')->get(['id', 'nome', 'sigla', 'ordem'])->keyBy('id');
        $ids = $eventoId ? [$eventoId] : null;
        $porCoralista = Frequencia::porCoralista($de, $ate, $naipeId, $ids, $origem);
        $coralistas = Coralista::with('naipe:id,sigla')
            ->whereIn('id', $porCoralista->pluck('coralista_id'))
            ->get(['id', 'nome', 'naipe_id', 'anonimizado_em'])
            ->keyBy('id');

        return [
            'realizados' => $eventoId ? 1 : Frequencia::realizados($de, $ate, $origem),
            'porNaipe' => Frequencia::porNaipe($de, $ate, $naipeId, $ids, $origem)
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
