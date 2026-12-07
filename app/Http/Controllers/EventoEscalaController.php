<?php

namespace App\Http\Controllers;

use App\Enums\Confirmacao;
use App\Enums\SituacaoCoralista;
use App\Models\AusenciaAvisada;
use App\Models\Coralista;
use App\Models\Evento;
use App\Models\Naipe;
use App\Support\Auditoria\Auditoria;
use App\Support\CoralAtual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Quem canta no evento e a confirmação de cada um. */
class EventoEscalaController extends Controller
{
    public function edit(Evento $evento): Response
    {
        Gate::authorize('escala', $evento);

        $escalados = $evento->escala()->pluck('coralista_id');

        $coralistas = Coralista::query()
            ->with('subnaipe:id,nome')
            ->naoAnonimizados()
            ->where(fn (Builder $q) => $q
                ->where('situacao', SituacaoCoralista::Ativo)
                ->orWhereIn('id', $escalados))
            ->orderBy('nome')
            ->get();

        $ausencias = AusenciaAvisada::query()
            ->cobrindo($evento->data)
            ->whereIn('coralista_id', $coralistas->pluck('id'))
            ->get()
            ->mapWithKeys(fn (AusenciaAvisada $a) => [$a->coralista_id => $a->motivo ?: 'Ausência avisada']);

        return Inertia::render('eventos/escala', [
            'evento' => EventoController::dados($evento),
            'naipes' => Naipe::orderBy('ordem')->get(['id', 'nome', 'sigla']),
            'coralistas' => $coralistas->map(fn (Coralista $c) => [
                'id' => $c->id,
                'nome' => $c->nome,
                'naipe_id' => $c->naipe_id,
                'subnaipe' => $c->subnaipe?->nome,
                'ativo' => $c->situacao === SituacaoCoralista::Ativo,
            ]),
            'escalados' => $escalados,
            'ausencias' => $ausencias,
        ]);
    }

    /** Recebe a lista completa: quem entra fica pendente, quem sai perde também o lugar no palco. */
    public function update(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('escala', $evento);

        $dados = $request->validate([
            'coralistas' => ['present', 'array'],
            'coralistas.*' => ['integer', 'distinct'],
        ]);

        $ids = collect($dados['coralistas'])->map(fn ($id) => (int) $id);
        $atuais = $evento->escala()->pluck('coralista_id');
        $novos = $ids->diff($atuais);

        if (Coralista::naoAnonimizados()->whereIn('id', $ids)->count() !== $ids->count()
            || Coralista::whereIn('id', $novos)->where('situacao', '!=', SituacaoCoralista::Ativo)->exists()) {
            throw ValidationException::withMessages(['coralistas' => 'Só coralistas ativos entram na escala.']);
        }

        Auditoria::semRegistro(fn () => DB::transaction(function () use ($evento, $ids, $atuais, $novos, $request) {
            $saem = $atuais->diff($ids);
            $evento->escala()->whereIn('coralista_id', $saem)->delete();
            $evento->posicoes()->whereIn('coralista_id', $saem)->delete();

            foreach ($novos as $id) {
                $evento->escala()->create([
                    'coralista_id' => $id,
                    'confirmacao' => Confirmacao::Pendente,
                    'user_id' => $request->user()->id,
                ]);
            }
        }));

        $nomes = Coralista::whereIn('id', $atuais->merge($ids))->orderBy('nome')->pluck('nome', 'id');
        Auditoria::complementar(
            $evento,
            ['Escala' => $nomes->only($atuais->all())->values()->all()],
            ['Escala' => $nomes->only($ids->all())->values()->all()],
            'Escala',
        );

        return to_route('eventos.show', $evento)->with('sucesso', "Escala salva: {$ids->count()} coralista(s).");
    }

    /** Lança a confirmação de um coralista. O líder de naipe só lança a do próprio naipe. */
    public function confirmar(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('confirmar', $evento);

        $dados = $request->validate([
            'coralista_id' => ['required', 'integer'],
            'confirmacao' => ['required', Rule::enum(Confirmacao::class)],
        ]);

        $escala = $evento->escala()->with('coralista')->where('coralista_id', $dados['coralista_id'])->firstOrFail();
        $user = $request->user();

        abort_if($user->restritoAoNaipe() && $escala->coralista->naipe_id !== $user->naipeRestrito(), 403);

        $confirmacao = Confirmacao::from($dados['confirmacao']);

        DB::transaction(function () use ($escala, $confirmacao, $evento, $user) {
            $escala->update([
                'confirmacao' => $confirmacao,
                'confirmado_em' => $confirmacao === Confirmacao::Pendente ? null : now(),
                'user_id' => $user->id,
            ]);

            // Quem não vai sai do mapa de palco.
            if ($confirmacao === Confirmacao::Recusado) {
                $evento->posicoes()->where('coralista_id', $escala->coralista_id)->delete();
            }
        });

        return back();
    }

    /**
     * "Confirmar todos": quem está a confirmar passa a confirmado (quem disse que não vai continua).
     * Opcionalmente só um naipe; o perfil restrito fica sempre no próprio naipe. Um registro só no log.
     */
    public function confirmarTodos(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('confirmar', $evento);

        $user = $request->user();
        $dados = $request->validate(['naipe_id' => ['nullable', 'integer', CoralAtual::existe('naipes')]]);
        $naipeId = $user->restritoAoNaipe() ? $user->naipeRestrito() : ($dados['naipe_id'] ?? null);

        $pendentes = $evento->escala()
            ->with('coralista:id,nome,naipe_id')
            ->where('confirmacao', Confirmacao::Pendente)
            ->when($naipeId, fn ($q, $id) => $q->whereHas('coralista', fn ($c) => $c->where('naipe_id', $id)))
            ->get();

        if ($pendentes->isEmpty()) {
            return back()->with('erro', 'Não há ninguém a confirmar.');
        }

        Auditoria::semRegistro(fn () => $evento->escala()
            ->whereKey($pendentes->modelKeys())
            ->update(['confirmacao' => Confirmacao::Confirmado, 'confirmado_em' => now(), 'user_id' => $user->id]));

        $nomes = $pendentes->mapWithKeys(fn ($e) => [$e->coralista->nome => null]);
        Auditoria::complementar(
            $evento,
            $nomes->map(fn () => Confirmacao::Pendente->label())->all(),
            $nomes->map(fn () => Confirmacao::Confirmado->label())->all(),
            'Confirmar todos',
        );

        return back()->with('sucesso', $pendentes->count() === 1 ? '1 coralista confirmado.' : "{$pendentes->count()} coralistas confirmados.");
    }
}
