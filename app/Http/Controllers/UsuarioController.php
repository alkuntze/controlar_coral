<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Http\Requests\Usuarios\UsuarioRequest;
use App\Models\Coralista;
use App\Models\Naipe;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Usuários do sistema (administrador, regente, chefe de naipe). Só o administrador acessa. */
class UsuarioController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', User::class);

        $usuarios = User::with(['naipe:id,nome', 'coralista:id,nome'])
            ->orderByDesc('master')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'perfil' => $u->perfil->label(),
                'naipe' => $u->naipe?->nome,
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
                'naipe_id' => $usuario->naipe_id,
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

        if ($usuario->perfil !== Perfil::ChefeNaipe) {
            $usuario->naipe_id = null;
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
            'perfis' => Perfil::opcoes(),
            'naipes' => Naipe::orderBy('ordem')->get(['id', 'nome']),
            // Coralistas ainda sem usuário (ou o já ligado a este usuário).
            'coralistas' => Coralista::naoAnonimizados()
                ->where(fn ($q) => $q->whereDoesntHave('usuario')
                    ->when($usuario?->coralista_id, fn ($q, $id) => $q->orWhere('id', $id)))
                ->orderBy('nome')
                ->get(['id', 'nome']),
        ];
    }
}
