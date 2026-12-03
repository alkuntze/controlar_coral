<?php

namespace App\Http\Controllers;

use App\Http\Requests\Whatsapp\GrupoWhatsappRequest;
use App\Models\GrupoWhatsapp;
use App\Support\Paginacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Cadastro dos grupos do coral no WhatsApp. */
class GrupoWhatsappController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', GrupoWhatsapp::class);

        return Inertia::render('whatsapp/grupos/index', [
            'grupos' => GrupoWhatsapp::withCount('envios')
                ->orderByDesc('ativo')
                ->orderBy('nome')
                ->paginate(Paginacao::porPagina($request))
                ->onEachSide(1)
                ->withQueryString()
                ->through(fn (GrupoWhatsapp $g) => [
                    ...$this->dados($g),
                    'envios' => $g->envios_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', GrupoWhatsapp::class);

        return Inertia::render('whatsapp/grupos/form');
    }

    public function store(GrupoWhatsappRequest $request): RedirectResponse
    {
        $grupo = GrupoWhatsapp::create($request->validated());

        return to_route('whatsapp.grupos.index')->with('sucesso', "Grupo {$grupo->nome} cadastrado.");
    }

    public function edit(GrupoWhatsapp $grupo): Response
    {
        Gate::authorize('update', $grupo);

        return Inertia::render('whatsapp/grupos/form', ['grupo' => $this->dados($grupo)]);
    }

    public function update(GrupoWhatsappRequest $request, GrupoWhatsapp $grupo): RedirectResponse
    {
        $grupo->update($request->validated());

        return to_route('whatsapp.grupos.index')->with('sucesso', "Grupo {$grupo->nome} atualizado.");
    }

    public function destroy(GrupoWhatsapp $grupo): RedirectResponse
    {
        Gate::authorize('update', $grupo);

        if ($grupo->envios()->exists()) {
            return back()->with('erro', "O grupo {$grupo->nome} já recebeu mensagens. Desative-o em vez de excluir, para manter o histórico.");
        }

        $grupo->delete();

        return back()->with('sucesso', "Grupo {$grupo->nome} excluído.");
    }

    /** @return array<string, mixed> */
    private function dados(GrupoWhatsapp $grupo): array
    {
        return [
            'id' => $grupo->id,
            'nome' => $grupo->nome,
            'descricao' => $grupo->descricao,
            'link_convite' => $grupo->link_convite,
            'ativo' => $grupo->ativo,
        ];
    }
}
