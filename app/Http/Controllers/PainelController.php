<?php

namespace App\Http\Controllers;

use App\Enums\Confirmacao;
use App\Enums\SituacaoInscricao;
use App\Enums\StatusPresenca;
use App\Models\AusenciaAvisada;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Naipe;
use App\Models\Presenca;
use App\Services\Frequencia;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Painel do regente. O chefe de naipe vê os mesmos blocos, só do próprio naipe. */
class PainelController extends Controller
{
    /** A partir de quantos atrasos nos últimos ensaios a pessoa fica em destaque (premissa, em aberto). */
    private const DESTAQUE_ATRASOS = 2;

    private const ENSAIOS_RECENTES = 3;

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        if (! $user->can('viewAny', Ensaio::class)) {
            return Inertia::render('dashboard', [
                'vazio' => true,
                'mensagem' => $user->restritoAoNaipe()
                    ? 'Você não lidera nenhum naipe no momento. Fale com o regente.'
                    : 'Nada para mostrar no seu perfil.',
            ]);
        }

        $naipeId = $user->restritoAoNaipe() ? $user->naipeRestrito() : null;
        $ultimos = Frequencia::ultimosEnsaios(self::ENSAIOS_RECENTES);
        // Eventos medidos à parte; null quando o perfil não vê eventos.
        $ultimosEventos = $user->can('viewAny', Evento::class) ? Frequencia::ultimosEventos(self::ENSAIOS_RECENTES) : null;
        $naipes = Naipe::orderBy('ordem')->get(['id', 'nome', 'sigla', 'ordem'])->keyBy('id');
        $proximos = Ensaio::validos()->proximos()->limit(4)->get();
        $proximo = $proximos->first();

        $atrasos = Presenca::query()
            ->whereIn('ensaio_id', $ultimos)
            ->where('status', StatusPresenca::Atraso)
            ->when($naipeId, fn ($q) => $q->where('naipe_id', $naipeId))
            ->selectRaw('coralista_id, count(*) as atrasos')
            ->groupBy('coralista_id')
            ->orderByDesc('atrasos')
            ->get();
        $nomes = Coralista::with('naipe:id,sigla')->whereIn('id', $atrasos->pluck('coralista_id'))->get()->keyBy('id');

        return Inertia::render('dashboard', [
            'vazio' => false,
            // Null: o perfil não vê inscrições, ou não há nenhuma nova (o aviso some).
            'inscricoesNovas' => $user->can('viewAny', Inscricao::class)
                ? (Inscricao::where('situacao', SituacaoInscricao::Nova)->count() ?: null)
                : null,
            'ensaiosRecentes' => count($ultimos),
            'destaqueAtrasos' => self::DESTAQUE_ATRASOS,
            'proximosEnsaios' => $proximos->map(fn (Ensaio $e) => [
                'id' => $e->id,
                'data' => $e->data->toDateString(),
                'hora_inicio' => Ensaio::hora($e->hora_inicio),
                'local' => $e->local,
            ]),
            // Confirmações a lançar: o líder vê só as do próprio naipe.
            'proximosEventos' => Evento::query()
                ->proximos()
                ->limit(4)
                ->withCount([
                    'escala as pendentes' => fn ($q) => $q
                        ->where('confirmacao', Confirmacao::Pendente)
                        ->when($naipeId, fn ($q) => $q->whereHas('coralista', fn ($c) => $c->where('naipe_id', $naipeId))),
                ])
                ->get()
                ->map(fn (Evento $e) => [
                    'id' => $e->id,
                    'titulo' => $e->titulo,
                    'data' => $e->data->toDateString(),
                    'hora_inicio' => Ensaio::hora($e->hora_inicio),
                    'pendentes' => $e->pendentes,
                ]),
            // Null: o perfil não vê ausências (o cartão some).
            'ausenciasProximo' => ! $user->pode('ausencias.ver') ? null : ($proximo
                ? AusenciaAvisada::query()
                    ->with('coralista.naipe:id,sigla')
                    ->cobrindo($proximo->data)
                    ->whereHas('coralista', fn ($q) => $q->naoAnonimizados()->when($naipeId, fn ($q) => $q->where('naipe_id', $naipeId)))
                    ->get()
                    ->map(fn (AusenciaAvisada $a) => [
                        'id' => $a->id,
                        'nome' => $a->coralista->nome,
                        'naipe' => $a->coralista->naipe->sigla,
                        'motivo' => $a->motivo,
                    ])
                    ->sortBy('nome')
                    ->values()
                : []),
            'presencaNaipes' => Frequencia::porNaipe(null, null, $naipeId, $ultimos)
                ->map(fn (array $l) => [...$l, 'naipe' => $naipes[$l['naipe_id']]->nome ?? '—', 'ordem' => $naipes[$l['naipe_id']]->ordem ?? 99])
                ->sortBy('ordem')
                ->values(),
            'eventosRecentes' => $ultimosEventos === null ? null : count($ultimosEventos),
            'presencaNaipesEventos' => $ultimosEventos === null ? null : Frequencia::porNaipe(null, null, $naipeId, $ultimosEventos, Frequencia::EVENTOS)
                ->map(fn (array $l) => [...$l, 'naipe' => $naipes[$l['naipe_id']]->nome ?? '—', 'ordem' => $naipes[$l['naipe_id']]->ordem ?? 99])
                ->sortBy('ordem')
                ->values(),
            'atrasos' => $atrasos->map(fn ($l) => [
                'coralista_id' => $l->coralista_id,
                'nome' => $nomes[$l->coralista_id]->nome ?? '—',
                'naipe' => $nomes[$l->coralista_id]?->naipe->sigla,
                'atrasos' => (int) $l->atrasos,
            ])->values(),
        ]);
    }
}
