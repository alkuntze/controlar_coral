<?php

namespace App\Http\Controllers;

use App\Models\PerfilAcesso;
use App\Support\Acesso\Permissoes;
use App\Support\CoralAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Perfis de acesso do coral atual: nome, permissões e alcance (todos os naipes ou só o próprio). */
class PerfilController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', PerfilAcesso::class);

        return Inertia::render('perfis/index', [
            'perfis' => PerfilAcesso::doCoralAtual()
                ->withCount('vinculos')
                ->orderByDesc('administrador')
                ->orderBy('nome')
                ->get()
                ->map(fn (PerfilAcesso $p) => [
                    'id' => $p->id,
                    'nome' => $p->nome,
                    'descricao' => $p->descricao,
                    'administrador' => $p->administrador,
                    'so_proprio_naipe' => $p->so_proprio_naipe,
                    'permissoes' => $p->administrador ? count(Permissoes::todas()) : count(Permissoes::filtrar($p->permissoes ?? [])),
                    'usuarios' => $p->vinculos_count,
                ]),
            'totalPermissoes' => count(Permissoes::todas()),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', PerfilAcesso::class);

        return Inertia::render('perfis/form', ['modulos' => Permissoes::paraTela()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', PerfilAcesso::class);

        $perfil = new PerfilAcesso($this->validar($request));
        $perfil->coral_id = CoralAtual::exigirId();
        $perfil->save();

        return to_route('perfis.index')->with('sucesso', "Perfil {$perfil->nome} criado.");
    }

    public function edit(PerfilAcesso $perfil): Response
    {
        $this->doCoral($perfil);
        Gate::authorize('update', $perfil);

        return Inertia::render('perfis/form', [
            'modulos' => Permissoes::paraTela(),
            'perfil' => [
                'id' => $perfil->id,
                'nome' => $perfil->nome,
                'descricao' => $perfil->descricao,
                'permissoes' => Permissoes::filtrar($perfil->permissoes ?? []),
                'so_proprio_naipe' => $perfil->so_proprio_naipe,
                'usuarios' => $perfil->vinculos()->count(),
            ],
        ]);
    }

    public function update(Request $request, PerfilAcesso $perfil): RedirectResponse
    {
        $this->doCoral($perfil);
        Gate::authorize('update', $perfil);

        $perfil->update($this->validar($request, $perfil));

        return to_route('perfis.index')->with('sucesso', "Perfil {$perfil->nome} atualizado.");
    }

    public function destroy(PerfilAcesso $perfil): RedirectResponse
    {
        $this->doCoral($perfil);
        Gate::authorize('delete', $perfil);

        if ($perfil->vinculos()->exists()) {
            return back()->with('erro', "O perfil {$perfil->nome} está em uso. Troque o perfil desses usuários antes de excluir.");
        }

        $perfil->delete();

        return to_route('perfis.index')->with('sucesso', "Perfil {$perfil->nome} excluído.");
    }

    /** @return array{nome: string, descricao: string|null, permissoes: list<string>, so_proprio_naipe: bool} */
    private function validar(Request $request, ?PerfilAcesso $perfil = null): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:60',
                Rule::unique('perfis')->where('coral_id', CoralAtual::exigirId())->ignore($perfil)],
            'descricao' => ['nullable', 'string', 'max:255'],
            'permissoes' => ['nullable', 'array'],
            'permissoes.*' => ['string', Rule::in(Permissoes::todas())],
            'so_proprio_naipe' => ['boolean'],
        ], [
            'nome.unique' => 'Já existe um perfil com este nome.',
        ]);

        $permissoes = Permissoes::filtrar($dados['permissoes'] ?? []);

        if ($permissoes === []) {
            throw ValidationException::withMessages(['permissoes' => 'Marque pelo menos uma permissão.']);
        }

        return [
            'nome' => $dados['nome'],
            'descricao' => $dados['descricao'] ?? null,
            'permissoes' => $permissoes,
            'so_proprio_naipe' => $request->boolean('so_proprio_naipe'),
        ];
    }

    /**
     * Perfil de outro coral não existe para quem está neste. O Administrador é fixo
     * (conferido aqui porque o Gate::before libera tudo para o administrador do coral).
     */
    private function doCoral(PerfilAcesso $perfil): void
    {
        abort_unless($perfil->coral_id === CoralAtual::id(), 404);
        abort_if($perfil->administrador, 403, 'O perfil Administrador não pode ser alterado.');
    }
}
