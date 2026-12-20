<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAtividade;
use App\Http\Middleware\DefinirCoral;
use App\Models\Coral;
use App\Models\User;
use App\Models\Vinculo;
use App\Support\Auditoria\Auditoria;
use App\Support\CoralAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Corais: a escolha e a troca de coral (qualquer usuário) e o cadastro de corais (só o administrador geral).
 */
class CoralController extends Controller
{
    /** Tela de escolha, para quem está em mais de um coral (ou em nenhum). */
    public function escolher(Request $request): Response
    {
        $user = $request->user();
        $vinculos = $user->vinculosAtivos()->with(['coral', 'perfil'])->get()->keyBy('coral_id');

        $corais = ($user->isAdministradorGeral() ? Coral::orderBy('nome')->get() : $vinculos->pluck('coral')->sortBy('nome'))
            ->map(fn (Coral $c) => [
                'id' => $c->id,
                'nome' => $c->nome,
                'local' => collect([$c->igreja, $c->cidade])->filter()->join(' · ') ?: null,
                'perfil' => $vinculos->get($c->id)?->perfil->nome ?? 'Administrador geral',
                'ativo' => $c->ativo,
                'atual' => CoralAtual::id() === $c->id,
            ])
            ->values();

        return Inertia::render('corais/escolher', [
            'corais' => $corais,
            'podeCriar' => $user->can('administrarPlataforma'),
        ]);
    }

    public function entrar(Request $request, Coral $coral): RedirectResponse
    {
        $resolvido = DefinirCoral::resolver($request->user(), $coral->id);
        abort_unless($resolvido !== null, 403);

        $request->session()->put(DefinirCoral::SESSAO, $coral->id);
        CoralAtual::definir(...$resolvido);
        $request->user()->esquecerVinculo();

        // No log do coral em que entrou (o administrador geral sem vínculo fica visível para o coral).
        Auditoria::registrar(AcaoAtividade::EntrouNoCoral, descricao: $coral->nome, detalhes: [
            'Como' => $resolvido[1] ? $resolvido[1]->perfil->nome : 'Administrador geral',
        ]);

        return to_route('dashboard')->with('sucesso', "Você está no coral {$coral->nome}.");
    }

    public function index(): Response
    {
        Gate::authorize('administrarPlataforma');

        $coralistas = DB::table('coralistas')->whereNull('anonimizado_em')->where('situacao', '!=', 'desligado')
            ->selectRaw('coral_id, count(*) as total')->groupBy('coral_id')->pluck('total', 'coral_id');

        return Inertia::render('corais/index', [
            'corais' => Coral::withCount(['vinculos' => fn ($q) => $q->where('ativo', true)])->orderBy('nome')->get()
                ->map(fn (Coral $c) => [
                    'id' => $c->id,
                    'nome' => $c->nome,
                    'local' => collect([$c->igreja, $c->cidade])->filter()->join(' · ') ?: null,
                    'ativo' => $c->ativo,
                    'usuarios' => $c->vinculos_count,
                    'coralistas' => (int) ($coralistas[$c->id] ?? 0),
                ]),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('administrarPlataforma');

        return Inertia::render('corais/form');
    }

    /** Cria o coral (naipes, ocasiões e perfis padrão) e o primeiro administrador. */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('administrarPlataforma');

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'igreja' => ['nullable', 'string', 'max:255'],
            'cidade' => ['nullable', 'string', 'max:255'],
            'admin_email' => ['required', 'string', 'email', 'max:255'],
            'admin_nome' => ['nullable', 'string', 'max:255'],
            'admin_password' => ['nullable', 'string', Password::default(), 'confirmed'],
        ], attributes: [
            'admin_email' => 'e-mail do administrador',
            'admin_nome' => 'nome do administrador',
            'admin_password' => 'senha',
        ]);

        $existente = User::where('email', $dados['admin_email'])->first();

        // E-mail novo: a conta nasce aqui, com nome e senha. E-mail que já tem conta: só ganha o vínculo.
        if (! $existente) {
            $faltando = array_filter([
                'admin_nome' => blank($dados['admin_nome'] ?? null) ? 'Informe o nome do administrador: este e-mail ainda não tem conta.' : null,
                'admin_password' => blank($dados['admin_password'] ?? null) ? 'Defina a senha do administrador: este e-mail ainda não tem conta.' : null,
            ]);

            if ($faltando) {
                return back()->withErrors($faltando)->withInput();
            }
        }

        $coral = DB::transaction(function () use ($dados, $existente) {
            $coral = Coral::criarComPadroes([
                'nome' => $dados['nome'],
                'igreja' => $dados['igreja'] ?? null,
                'cidade' => $dados['cidade'] ?? null,
                'ativo' => true,
            ]);

            $admin = $existente ?? tap(new User(['name' => $dados['admin_nome'], 'email' => $dados['admin_email'], 'ativo' => true]), function (User $u) use ($dados) {
                $u->password = $dados['admin_password'];
                $u->email_verified_at = now();
                $u->save();
            });

            $vinculo = new Vinculo(['perfil_id' => $coral->perfilAdministrador()->id, 'ativo' => true]);
            $vinculo->coral_id = $coral->id;
            $vinculo->user_id = $admin->id;
            CoralAtual::em($coral, fn () => $vinculo->save());

            return $coral;
        });

        $quem = $existente ? "{$existente->name} (conta que já existia)" : $dados['admin_email'];

        return to_route('corais.index')->with('sucesso', "Coral {$coral->nome} criado. Administrador: {$quem}.");
    }

    public function edit(Coral $coral): Response
    {
        Gate::authorize('administrarPlataforma');

        return Inertia::render('corais/form', [
            'coral' => $coral->only(['id', 'nome', 'slug', 'igreja', 'cidade', 'ativo']),
            // Início do endereço público, para mostrar ao lado do campo.
            'inicioDoLink' => Str::beforeLast($coral->urlInscricao(), $coral->slug),
        ]);
    }

    public function update(Request $request, Coral $coral): RedirectResponse
    {
        Gate::authorize('administrarPlataforma');

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'igreja' => ['nullable', 'string', 'max:255'],
            'cidade' => ['nullable', 'string', 'max:255'],
            'ativo' => ['boolean'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('corais')->ignore($coral->id),
                function (string $campo, mixed $valor, \Closure $falha) {
                    if (Coral::slugReservado((string) $valor)) {
                        $falha('Este endereço é usado pelo sistema. Escolha outro.');
                    }
                }],
        ], [
            'slug.regex' => 'Use só letras minúsculas sem acento, números e hífen. Ex.: adventus.',
            'slug.unique' => 'Outro coral já usa este endereço.',
        ], ['slug' => 'endereço da inscrição']);

        $coral->update([...$dados, 'ativo' => $request->boolean('ativo')]);

        return to_route('corais.index')->with('sucesso', "Coral {$coral->nome} atualizado.");
    }
}
