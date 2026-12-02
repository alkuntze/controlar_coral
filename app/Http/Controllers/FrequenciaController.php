<?php

namespace App\Http\Controllers;

use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Naipe;
use App\Services\Frequencia;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** % de presença por naipe e por coralista num período. */
class FrequenciaController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', Ensaio::class);

        $user = $request->user();
        $de = $this->data($request->query('de')) ?? today()->subMonths(3);
        $ate = $this->data($request->query('ate')) ?? today();
        $naipeId = $user->isChefeNaipe() ? $user->naipeLideradoId() : ($request->integer('naipe') ?: null);

        $naipes = Naipe::orderBy('ordem')->get(['id', 'nome', 'sigla', 'ordem'])->keyBy('id');
        $porCoralista = Frequencia::porCoralista($de, $ate, $naipeId);
        $coralistas = Coralista::with('naipe:id,sigla')
            ->whereIn('id', $porCoralista->pluck('coralista_id'))
            ->get(['id', 'nome', 'naipe_id', 'anonimizado_em'])
            ->keyBy('id');

        return Inertia::render('ensaios/frequencia', [
            'filtros' => [
                'de' => $de->toDateString(),
                'ate' => $ate->toDateString(),
                'naipe' => $naipeId ? (string) $naipeId : '',
            ],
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
            'naipes' => $user->isChefeNaipe() ? [] : $naipes->values()->map(fn (Naipe $n) => ['value' => $n->id, 'label' => $n->nome]),
        ]);
    }

    private function data(mixed $valor): ?Carbon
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
