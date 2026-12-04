<?php

namespace App\Http\Controllers;

use App\Enums\Confirmacao;
use App\Models\Evento;
use App\Models\EventoEscala;
use App\Models\EventoPosicao;
use App\Models\Naipe;
use App\Support\Auditoria\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mapa de posições no palco: grade de fileiras (1 = frente) por colunas (1 = esquerda de quem olha o palco).
 * Só entra quem está na escala e não recusou.
 */
class EventoPalcoController extends Controller
{
    public const MAX_FILEIRAS = 10;

    public const MAX_COLUNAS = 30;

    public function show(Request $request, Evento $evento): Response
    {
        Gate::authorize('view', $evento);

        return Inertia::render('eventos/palco', [
            'evento' => [
                ...EventoController::dados($evento),
                'palco_fileiras' => $evento->palco_fileiras,
                'palco_colunas' => $evento->palco_colunas,
            ],
            'naipes' => Naipe::orderBy('ordem')->get(['id', 'nome', 'sigla']),
            'cantores' => $this->cantores($evento)
                ->map(fn (EventoEscala $e) => [
                    'id' => $e->coralista_id,
                    'nome' => $e->coralista->nome,
                    'miniatura' => $e->coralista->miniaturaUrl(),
                    'naipe_id' => $e->coralista->naipe_id,
                    'subnaipe' => $e->coralista->subnaipe?->nome,
                    'confirmacao' => $e->confirmacao->value,
                ])
                ->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
            'posicoes' => $evento->posicoes()->get(['coralista_id', 'fileira', 'coluna']),
            // Quem recusou: fica fora do palco, mas à vista de quem monta o mapa.
            'naoVao' => $evento->escala()
                ->with('coralista:id,nome,foto_path,naipe_id,subnaipe_id', 'coralista.subnaipe:id,nome')
                ->where('confirmacao', Confirmacao::Recusado)
                ->get()
                ->map(fn (EventoEscala $e) => [
                    'id' => $e->coralista_id,
                    'nome' => $e->coralista->nome,
                    'miniatura' => $e->coralista->miniaturaUrl(),
                    'naipe_id' => $e->coralista->naipe_id,
                    'subnaipe' => $e->coralista->subnaipe?->nome,
                ])
                ->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
            // Eventos com mapa salvo, para copiar a arrumação.
            'outros' => Evento::query()
                ->whereKeyNot($evento->id)
                ->whereHas('posicoes')
                ->orderByDesc('data')
                ->limit(20)
                ->get()
                ->map(fn (Evento $e) => ['value' => $e->id, 'label' => "{$e->data->format('d/m/Y')} – {$e->titulo}"]),
            'podeEditar' => $request->user()->can('update', $evento),
            'limites' => ['fileiras' => self::MAX_FILEIRAS, 'colunas' => self::MAX_COLUNAS],
        ]);
    }

    public function update(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('update', $evento);

        $dados = $request->validate([
            'fileiras' => ['required', 'integer', 'min:1', 'max:'.self::MAX_FILEIRAS],
            'colunas' => ['required', 'integer', 'min:1', 'max:'.self::MAX_COLUNAS],
            'posicoes' => ['present', 'array'],
            'posicoes.*.coralista_id' => ['required', 'integer', 'distinct'],
            'posicoes.*.fileira' => ['required', 'integer', 'min:1', 'lte:fileiras'],
            'posicoes.*.coluna' => ['required', 'integer', 'min:1', 'lte:colunas'],
        ], [
            'posicoes.*.fileira.lte' => 'Há gente fora da grade: aumente as fileiras ou tire do palco quem sobrou.',
            'posicoes.*.coluna.lte' => 'Há gente fora da grade: aumente as colunas ou tire do palco quem sobrou.',
        ]);

        $posicoes = collect($dados['posicoes']);
        $cantores = $this->cantores($evento)->pluck('coralista_id');

        if ($posicoes->pluck('coralista_id')->diff($cantores)->isNotEmpty()) {
            throw ValidationException::withMessages(['posicoes' => 'Só entra no palco quem está na escala e não recusou.']);
        }

        if ($posicoes->map(fn ($p) => "{$p['fileira']}-{$p['coluna']}")->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['posicoes' => 'Duas pessoas no mesmo lugar.']);
        }

        $antes = $this->mapa($evento);

        Auditoria::semRegistro(fn () => DB::transaction(function () use ($evento, $dados, $posicoes) {
            $evento->forceFill(['palco_fileiras' => $dados['fileiras'], 'palco_colunas' => $dados['colunas']])->save();
            $evento->posicoes()->delete();
            $evento->posicoes()->createMany($posicoes->map(fn ($p) => [
                'coralista_id' => $p['coralista_id'],
                'fileira' => $p['fileira'],
                'coluna' => $p['coluna'],
            ])->all());
        }));

        $depois = $this->mapa($evento->refresh());
        Auditoria::complementar($evento, $antes, $depois, 'Mapa do palco');

        return back()->with('sucesso', 'Mapa do palco salvo.');
    }

    /**
     * Copia a arrumação de outro evento. Leva só quem também canta neste evento;
     * os outros lugares ficam vazios e quem não estava lá fica para posicionar.
     */
    public function copiar(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('update', $evento);

        $dados = $request->validate(['origem_id' => ['required', 'integer']]);
        $origem = Evento::whereKeyNot($evento->id)->findOrFail($dados['origem_id']);
        $cantores = $this->cantores($evento)->pluck('coralista_id');
        $copiadas = $origem->posicoes()->whereIn('coralista_id', $cantores)->get();

        $antes = $this->mapa($evento);

        Auditoria::semRegistro(fn () => DB::transaction(function () use ($evento, $origem, $copiadas) {
            $evento->forceFill([
                'palco_fileiras' => $origem->palco_fileiras,
                'palco_colunas' => $origem->palco_colunas,
            ])->save();
            $evento->posicoes()->delete();
            $evento->posicoes()->createMany($copiadas->map(fn (EventoPosicao $p) => [
                'coralista_id' => $p->coralista_id,
                'fileira' => $p->fileira,
                'coluna' => $p->coluna,
            ])->all());
        }));

        $depois = $this->mapa($evento->refresh());
        Auditoria::complementar($evento, $antes, $depois, "Mapa do palco copiado de {$origem->descricaoAuditoria()}");

        $faltam = $cantores->count() - $copiadas->count();

        return back()->with('sucesso', "Mapa copiado de {$origem->titulo}: {$copiadas->count()} posicionado(s)"
            .($faltam > 0 ? ", {$faltam} para posicionar." : '.'));
    }

    /**
     * Tamanho do palco e lugar de cada um, para o log.
     *
     * @return array{'Tamanho do palco': string|null, 'Posições': list<string>}
     */
    private function mapa(Evento $evento): array
    {
        return [
            'Tamanho do palco' => $evento->palco_fileiras ? "{$evento->palco_fileiras} fileira(s) × {$evento->palco_colunas} coluna(s)" : null,
            'Posições' => $evento->posicoes()->with('coralista:id,nome')->orderBy('fileira')->orderBy('coluna')->get()
                ->map(fn (EventoPosicao $p) => "Fileira {$p->fileira}, coluna {$p->coluna}: {$p->coralista->nome}")
                ->all(),
        ];
    }

    /** @return Collection<int, EventoEscala> */
    private function cantores(Evento $evento)
    {
        return $evento->escala()
            ->with('coralista.subnaipe:id,nome')
            ->where('confirmacao', '!=', Confirmacao::Recusado)
            ->get();
    }
}
