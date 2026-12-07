<?php

namespace App\Http\Controllers;

use App\Http\Requests\Usuarios\UsuarioRequest;
use App\Models\Coralista;
use App\Models\PerfilAcesso;
use App\Models\User;
use App\Models\Vinculo;
use App\Support\Acesso\AcessosDoUsuario;
use App\Support\CoralAtual;
use App\Support\Paginacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Usuários do coral atual. Cada um é um vínculo (perfil, coralista, ativo) com uma conta de login,
 * que pode estar em outros corais também. Remover do coral desfaz o vínculo, não apaga a conta.
 */
class UsuarioController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $usuarios = Vinculo::query()
            ->where('coral_usuarios.coral_id', CoralAtual::exigirId())
            ->join('users', 'users.id', '=', 'coral_usuarios.user_id')
            ->select('coral_usuarios.*')
            ->with(['user', 'perfil', 'coralista:id,nome', 'coralista.naipeLiderado:id,nome,lider_coralista_id'])
            ->orderByDesc('users.master')
            ->orderBy('users.name')
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Vinculo $v) => [
                'id' => $v->user->id,
                'name' => $v->user->name,
                'email' => $v->user->email,
                'perfil' => $v->perfil->nome,
                // Perfil restrito a um naipe: o naipe que o coralista ligado lidera (false = nenhum).
                'naipe' => $v->perfil->so_proprio_naipe ? ($v->coralista?->naipeLiderado?->nome ?? false) : null,
                'coralista' => $v->coralista?->nome,
                'ativo' => $v->ativo && $v->user->ativo,
                'master' => $v->user->master,
            ]);

        return Inertia::render('usuarios/index', ['usuarios' => $usuarios]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('usuarios/form', $this->opcoes());
    }

    /** Conta nova, ou conta que já existe (de outro coral) entrando neste. */
    public function store(UsuarioRequest $request): RedirectResponse
    {
        $existente = User::where('email', $request->validated('email'))->first();

        if ($existente && $existente->vinculos()->where('coral_id', CoralAtual::id())->exists()) {
            throw ValidationException::withMessages(['email' => 'Esta pessoa já é usuária deste coral.']);
        }

        $usuario = DB::transaction(function () use ($request, $existente) {
            $usuario = $existente ?? $this->novaConta(
                $request->validated('name'),
                $request->validated('email'),
                $request->validated('password'),
            );

            $this->novoVinculo($usuario, $request->safe()->only(['perfil_id', 'coralista_id', 'ativo']));

            return $usuario;
        });

        $mensagem = $existente
            ? "{$usuario->name} já tinha conta e agora também faz parte deste coral, com a mesma senha."
            : "Usuário {$usuario->name} cadastrado.";

        return to_route('usuarios.index')->with('sucesso', $mensagem);
    }

    /** Dá acesso a um líder de naipe, a partir da ficha do coralista. */
    public function storeParaLider(Request $request, Coralista $coralista): RedirectResponse
    {
        Gate::authorize('create', User::class);

        if (! $coralista->naipeLiderado()->exists()) {
            return back()->with('erro', 'Só líderes de naipe recebem acesso por aqui. Defina o líder na tela Naipes.');
        }

        if ($coralista->vinculo()->exists()) {
            return back()->with('erro', "{$coralista->nome} já tem acesso ao sistema.");
        }

        $perfil = CoralAtual::coral()->perfilPorNome('Chefe de naipe')
            ?? PerfilAcesso::doCoralAtual()->where('so_proprio_naipe', true)->orderBy('id')->first();

        if (! $perfil) {
            return back()->with('erro', 'Nenhum perfil "só o próprio naipe" neste coral. Crie um em Perfis de acesso.');
        }

        $existente = User::where('email', $request->input('email'))->first();

        $dados = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => [$existente ? 'nullable' : 'required', 'string', Password::default(), 'confirmed'],
        ], attributes: ['password' => 'senha']);

        if ($existente && $existente->vinculos()->where('coral_id', CoralAtual::id())->exists()) {
            throw ValidationException::withMessages(['email' => 'Este e-mail já é de um usuário deste coral.']);
        }

        $usuario = DB::transaction(function () use ($existente, $coralista, $dados, $perfil) {
            $usuario = $existente ?? $this->novaConta($coralista->nome, $dados['email'], $dados['password']);
            $this->novoVinculo($usuario, ['perfil_id' => $perfil->id, 'coralista_id' => $coralista->id, 'ativo' => true]);

            return $usuario;
        });

        return back()->with('sucesso', "{$coralista->nome} já pode entrar no sistema com {$usuario->email}.");
    }

    public function edit(User $usuario): Response
    {
        Gate::authorize('update', $usuario);
        $vinculo = $this->vinculo($usuario);

        return Inertia::render('usuarios/form', [
            ...$this->opcoes($vinculo),
            'usuario' => [
                'id' => $usuario->id,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'perfil_id' => $vinculo->perfil_id,
                'coralista_id' => $vinculo->coralista_id,
                'ativo' => $vinculo->ativo,
                'master' => $usuario->master,
                'editaConta' => self::editaConta($usuario, request()->user()),
            ],
            'acessos' => request()->user()->isAdministradorGeral() ? AcessosDoUsuario::resumo($usuario) : null,
        ]);
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        $vinculo = $this->vinculo($usuario);
        $dados = $request->safe()->only(['perfil_id', 'coralista_id', 'ativo']);

        $this->garantirAdministrador($vinculo, (int) $dados['perfil_id'], (bool) $dados['ativo']);

        DB::transaction(function () use ($request, $usuario, $vinculo, $dados) {
            if (self::editaConta($usuario, $request->user())) {
                $usuario->fill($request->safe()->only(['name', 'email']));

                if ($request->filled('password')) {
                    $usuario->password = $request->validated('password');
                }

                $usuario->save();
            }

            $vinculo->update($dados);
        });

        $usuario->esquecerVinculo();

        return to_route('usuarios.index')->with('sucesso', "Usuário {$usuario->name} atualizado.");
    }

    /** Tira a pessoa deste coral. A conta continua existindo (pode estar em outros corais). */
    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('delete', $usuario);
        $vinculo = $this->vinculo($usuario);

        if ($usuario->is($request->user())) {
            return back()->with('erro', 'Você não pode se remover do coral.');
        }

        $this->garantirAdministrador($vinculo, null, false);

        $vinculo->delete();

        return to_route('usuarios.index')->with('sucesso', "{$usuario->name} não faz mais parte deste coral.");
    }

    /**
     * Nome, e-mail e senha só se mudam aqui quando a conta é só deste coral
     * (senão o administrador de um coral mexeria no login usado em outro). Master só o próprio master muda.
     */
    public static function editaConta(User $usuario, User $editor): bool
    {
        if ($usuario->isMaster()) {
            return $editor->is($usuario);
        }

        return $editor->isAdministradorGeral() || $usuario->vinculos()->count() <= 1;
    }

    private function vinculo(User $usuario): Vinculo
    {
        return $usuario->vinculos()->with('perfil')->where('coral_id', CoralAtual::exigirId())->firstOr(fn () => abort(404));
    }

    private function novaConta(string $nome, string $email, string $senha): User
    {
        $usuario = new User(['name' => $nome, 'email' => $email, 'ativo' => true]);
        $usuario->password = $senha;
        $usuario->email_verified_at = now();
        $usuario->save();

        return $usuario;
    }

    /** @param  array<string, mixed>  $dados */
    private function novoVinculo(User $usuario, array $dados): Vinculo
    {
        $vinculo = new Vinculo($dados);
        $vinculo->coral_id = CoralAtual::exigirId();
        $vinculo->user_id = $usuario->id;
        $vinculo->save();

        return $vinculo;
    }

    /** O coral nunca fica sem um administrador ativo. */
    private function garantirAdministrador(Vinculo $vinculo, ?int $novoPerfilId, bool $ativo): void
    {
        if (! $vinculo->ativo || ! $vinculo->perfil->administrador) {
            return;
        }

        $continuaAdmin = $ativo && $novoPerfilId !== null
            && PerfilAcesso::whereKey($novoPerfilId)->value('administrador');

        if ($continuaAdmin) {
            return;
        }

        $outros = Vinculo::query()
            ->where('coral_id', $vinculo->coral_id)
            ->whereKeyNot($vinculo->id)
            ->where('ativo', true)
            ->whereHas('perfil', fn ($q) => $q->where('administrador', true))
            ->whereHas('user', fn ($q) => $q->where('ativo', true))
            ->exists();

        if (! $outros) {
            throw ValidationException::withMessages([
                'perfil_id' => 'O coral precisa de pelo menos um administrador ativo. Defina outro antes.',
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function opcoes(?Vinculo $vinculo = null): array
    {
        return [
            'perfis' => PerfilAcesso::doCoralAtual()
                ->orderByDesc('administrador')
                ->orderBy('nome')
                ->get()
                ->map(fn (PerfilAcesso $p) => [
                    'value' => $p->id,
                    'label' => $p->nome,
                    'so_proprio_naipe' => $p->so_proprio_naipe,
                ]),
            // Coralistas ainda sem usuário neste coral (ou o já ligado a este vínculo).
            'coralistas' => Coralista::naoAnonimizados()
                ->where(fn ($q) => $q->whereDoesntHave('vinculo')
                    ->when($vinculo?->coralista_id, fn ($q, $id) => $q->orWhere('id', $id)))
                ->orderBy('nome')
                ->get(['id', 'nome']),
        ];
    }
}
