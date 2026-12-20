<?php

namespace App\Http\Controllers\Inscricoes;

use App\Enums\SituacaoInscricao;
use App\Http\Controllers\Controller;
use App\Models\Inscricao;
use App\Models\InscricaoPeriodo;
use App\Support\CoralAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Quando as inscrições abrem e encerram (um período por ano). */
class InscricaoPeriodoController extends Controller
{
    public function create(): Response
    {
        Gate::authorize('configurar', Inscricao::class);

        return Inertia::render('inscricoes/periodo', [
            'anoSugerido' => (int) (InscricaoPeriodo::max('ano') ?? today()->year) + 1,
            'hoje' => today()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('configurar', Inscricao::class);

        $periodo = InscricaoPeriodo::create($this->validar($request));

        return to_route('inscricoes.index')->with('sucesso', "Período de {$periodo->ano} criado.");
    }

    public function edit(InscricaoPeriodo $periodo): Response
    {
        Gate::authorize('configurar', Inscricao::class);

        return Inertia::render('inscricoes/periodo', [
            'periodo' => [
                'id' => $periodo->id,
                'ano' => $periodo->ano,
                'abre_em' => $periodo->abre_em->toDateString(),
                'encerra_em' => $periodo->encerra_em->toDateString(),
                'mensagem' => $periodo->mensagem,
                'encerrado' => $periodo->encerrado(),
                'nao_aprovadas' => $this->naoAprovadas($periodo)->count(),
            ],
            'podeApagar' => request()->user()->can('gerenciar', Inscricao::class),
        ]);
    }

    public function update(Request $request, InscricaoPeriodo $periodo): RedirectResponse
    {
        Gate::authorize('configurar', Inscricao::class);

        $periodo->update($this->validar($request, $periodo));

        return to_route('inscricoes.index')->with('sucesso', "Período de {$periodo->ano} atualizado.");
    }

    /** LGPD: depois do período, os dados de quem não entrou no coral não têm mais uso. */
    public function limpar(InscricaoPeriodo $periodo): RedirectResponse
    {
        Gate::authorize('gerenciar', Inscricao::class);

        if (! $periodo->encerrado()) {
            return back()->with('erro', 'O período ainda não encerrou.');
        }

        $inscricoes = $this->naoAprovadas($periodo)->get();
        $inscricoes->each(fn (Inscricao $i) => $i->apagar());

        return back()->with('sucesso', "{$inscricoes->count()} inscrição(ões) não aprovada(s) apagada(s).");
    }

    private function naoAprovadas(InscricaoPeriodo $periodo)
    {
        return $periodo->inscricoes()->where('situacao', '!=', SituacaoInscricao::Aprovada);
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?InscricaoPeriodo $periodo = null): array
    {
        return $request->validate([
            'ano' => ['required', 'integer', 'between:2020,2100', Rule::unique('inscricao_periodos')
                ->where('coral_id', CoralAtual::exigirId())->ignore($periodo?->id)],
            'abre_em' => ['required', 'date'],
            'encerra_em' => ['required', 'date', 'after_or_equal:abre_em'],
            'mensagem' => ['nullable', 'string', 'max:500'],
        ], [
            'ano.unique' => 'Já existe um período para este ano.',
            'encerra_em.after_or_equal' => 'O encerramento não pode ser antes da abertura.',
        ], ['abre_em' => 'abertura', 'encerra_em' => 'encerramento']);
    }
}
