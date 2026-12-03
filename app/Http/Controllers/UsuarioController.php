<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Http\Requests\Usuarios\UsuarioRequest;
use App\Models\Coralista;
use App\Models\User;
use App\Support\Paginacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Usuários do sistema (administrador, regente, chefe de naipe). Só o administrador acessa. */
class UsuarioController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $usuarios = User::with(['coralista:id,nome', 'coralista.naipeLiderado:id,nome,lider_coralista_id'])
            ->orderByDesc('master')
            ->orderBy('name')
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'perfil' => $u->perfil->label(),
                // Chefe de naipe: o naipe que o coralista dele lidera.
                'naipe' => $u->isChefeNaipe() ? ($u->coralista?->naipeLiderado?->nome ?? false) : null,
                'coralista' => $u->coralista?->nome,
                'ativo' => $u->ativo,
                'master' => $u->master,
            ]);

        return Inertia::render('usuarios/index', ['usuarios' => $usuarios]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('usuarios/form', $this->opcoes());
    }

    /** Dá acesso ao sistema a um líder de naipe, a partir da ficha do coralista. */
    public function storeParaLider(Request $request, Coralista $coralista): RedirectResponse
    {
        Gate::authorize('create', User::class);

        if (! $coralista->naipeLiderado()->exists()) {
            return back()->with('erro', 'Só líderes de naipe recebem acesso por aqui. Defina o líder na tela Naipes.');
        }

        if ($coralista->usuario()->exists()) {
            return back()->with('erro', "{$coralista->nome} já tem acesso ao sistema.");
        }

        $dados = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ], attributes: ['password' => 'senha']);

        $usuario = new User([
            'name' => $coralista->nome,
            'email' => $dados['email'],
            'perfil' => Perfil::ChefeNaipe,
            'ativo' => true,
            'coralista_id' => $coralista->id,
        ]);
        $usuario->password = $dados['password'];
        $usuario->email_verified_at = now();
        $usuario->save();

        return back()->with('sucesso', "{$coralista->nome} já pode entrar no sistema com {$usuario->email}.");
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        $usuario = new User($request->safe()->except('password'));
        $usuario->password = $request->validated('password');
        $usuario->email_verified_at = now();
        $usuario->save();

        return to_route('usuarios.index')->with('sucesso', "Usuário {$usuario->name} cadastrado.");
    }

    public function edit(User $usuario): Response
    {
        Gate::authorize('update', $usuario);

        return Inertia::render('usuarios/form', [
            ...$this->opcoes($usuario),
            'usuario' => [
                'id' => $usuario->id,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'perfil' => $usuario->perfil->value,
                'coralista_id' => $usuario->coralista_id,
                'ativo' => $usuario->ativo,
                'master' => $usuario->master,
            ],
        ]);
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        $usuario->fill($request->safe()->except('password'));

        if ($request->filled('password')) {
            $usuario->password = $request->validated('password');
        }

        $usuario->save();

        return to_route('usuarios.index')->with('sucesso', "Usuário {$usuario->name} atualizado.");
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('delete', $usuario);

        if ($usuario->isMaster()) {
            return back()->with('erro', 'O administrador master não pode ser excluído.');
        }

        if ($usuario->is($request->user())) {
            return back()->with('erro', 'Você não pode excluir o próprio usuário por aqui.');
        }

        $usuario->delete();

        return to_route('usuarios.index')->with('sucesso', "Usuário {$usuario->name} excluído.");
    }

    /** @return array<string, mixed> */
    private function opcoes(?User $usuario = null): array
    {
        return [
            // Chefe de naipe só aparece para quem já é: o acesso de líder é dado pela ficha do coralista.
            'perfis' => array_values(array_filter(
                Perfil::opcoes(),
                fn (array $p) => $p['value'] !== Perfil::ChefeNaipe->value || $usuario?->isChefeNaipe(),
            )),
            // Coralistas ainda sem usuário (ou o já ligado a este usuário).
            'coralistas' => Coralista::naoAnonimizados()
                ->where(fn ($q) => $q->whereDoesntHave('usuario')
                    ->when($usuario?->coralista_id, fn ($q, $id) => $q->orWhere('id', $id)))
                ->orderBy('nome')
                ->get(['id', 'nome']),
        ];
    }
}
