<?php

namespace App\Http\Controllers;

use App\Enums\Confirmacao;
use App\Enums\SituacaoCoralista;
use App\Models\AusenciaAvisada;
use App\Models\Coralista;
use App\Models\Evento;
use App\Models\Naipe;
use App\Services\Chamada;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Chamada depois do evento, para a frequência nos eventos.
 * Entra só quem está na escala; evento sem escala abre com todos os coralistas ativos.
 */
class EventoChamadaController extends Controller
{
    public function edit(Request $request, Evento $evento): Response
    {
        Gate::authorize('view', $evento);

        $user = $request->user();
        $naipeDoChefe = $user->restritoAoNaipe() ? $user->naipeRestrito() : null;
        $chamada = $evento->presencas()->get()->keyBy('coralista_id');
        $escala = $evento->escala()->get(['coralista_id', 'confirmacao'])->keyBy('coralista_id');

        $coralistas = Coralista::query()
            ->with('subnaipe:id,nome')
            ->naoAnonimizados()
            ->whereIn('id', $this->lista($evento, $escala, $chamada->keys()))
            ->orderBy('nome')
            ->get()
            ->map(fn (Coralista $c) => [
                'id' => $c->id,
                'nome' => $c->nome,
                'miniatura' => $c->miniaturaUrl(),
                // Quem já tem chamada aparece no naipe em que estava naquele dia.
                'naipe_id' => $chamada->get($c->id)?->naipe_id ?? $c->naipe_id,
                'subnaipe' => $c->subnaipe?->nome,
            ])
            ->when($naipeDoChefe, fn ($lista) => $lista->where('naipe_id', $naipeDoChefe))
            ->values();

        // Ausência avisada na data e "não vai" na confirmação já chegam como falta justificada.
        $avisos = AusenciaAvisada::query()
            ->cobrindo($evento->data)
            ->whereIn('coralista_id', $coralistas->pluck('id'))
            ->get()
            // toBase: a lista recebe textos a seguir (uma coleção de models vazia quebraria no only()).
            ->toBase()
            ->mapWithKeys(fn (AusenciaAvisada $a) => [$a->coralista_id => 'Avisou: '.($a->motivo ?: 'ausência')]);

        foreach ($escala->where('confirmacao', Confirmacao::Recusado) as $id => $e) {
            $avisos[$id] ??= 'Confirmação: não vai';
        }

        return Inertia::render('eventos/chamada', [
            'evento' => [
                ...EventoController::dados($evento),
                'aceita_chamada' => $evento->aceitaChamada(),
                'tem_escala' => $escala->isNotEmpty(),
            ],
            'naipes' => Naipe::orderBy('ordem')
                ->when($naipeDoChefe, fn ($q, $id) => $q->whereKey($id))
                ->get(['id', 'nome', 'sigla']),
            'coralistas' => $coralistas,
            'chamada' => $chamada->map(fn ($p) => $p->status->value),
            'avisos' => $avisos->only($coralistas->pluck('id')->all()),
            'podeFazerChamada' => $user->can('chamada', $evento),
        ]);
    }

    public function update(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('chamada', $evento);

        if (! $evento->aceitaChamada()) {
            return back()->with('erro', 'A chamada só pode ser feita a partir do dia do evento.');
        }

        $dados = $request->validate(Chamada::regras());
        $escala = $evento->escala()->pluck('coralista_id');

        Chamada::salvar($evento, $dados['presencas'], $request->user(), $this->lista($evento, $escala->flip(), collect()));

        return back()->with('sucesso', 'Chamada salva.');
    }

    /**
     * Quem pode estar na chamada: a escala (ou, sem escala, os ativos) e quem já tem registro.
     *
     * @param  Collection<int, mixed>  $escala  chaves = coralista_id
     * @param  Collection<int, int>  $jaRegistrados
     * @return Collection<int, int>
     */
    private function lista(Evento $evento, Collection $escala, Collection $jaRegistrados): Collection
    {
        $base = $escala->isNotEmpty()
            ? $escala->keys()
            : Coralista::where('situacao', SituacaoCoralista::Ativo)->pluck('id');

        return $base->merge($jaRegistrados)->unique()->values();
    }
}
