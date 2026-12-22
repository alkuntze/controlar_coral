<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAtividade;
use App\Enums\SituacaoCoralista;
use App\Http\Requests\Coralistas\CoralistaRequest;
use App\Models\Coralista;
use App\Models\CoralistaNaipe;
use App\Models\CoralistaSituacao;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\ObraSolista;
use App\Models\TesteVoz;
use App\Models\User;
use App\Services\Frequencia;
use App\Support\Acesso\AcessosDoUsuario;
use App\Support\Auditoria\Auditoria;
use App\Support\Idade;
use App\Support\Miniatura;
use App\Support\Paginacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CoralistaController extends Controller
{
    /** Versão do termo de consentimento registrada junto com a data. */
    private const VERSAO_CONSENTIMENTO = '2026-12';

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Coralista::class);

        $user = $request->user();
        $filtros = [
            'busca' => (string) $request->query('busca', ''),
            'naipe' => (string) $request->query('naipe', ''),
            'situacao' => (string) $request->query('situacao', SituacaoCoralista::Ativo->value),
            'solista' => $request->query('solista') === '1' ? '1' : '',
        ];

        $coralistas = Coralista::query()
            ->with(['naipe:id,nome,sigla,provisorio', 'subnaipe:id,nome', 'naipeLiderado:id,lider_coralista_id'])
            ->filtrados($user, $filtros)
            ->orderBy('nome')
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Coralista $c) => [
                'id' => $c->id,
                'nome' => $c->nome,
                'miniatura' => $c->miniaturaUrl(),
                'naipe' => $c->naipe->sigla,
                'subnaipe' => $c->subnaipe?->nome,
                'telefone' => $c->telefone,
                'email' => $c->email,
                'idade' => Idade::formatar($c->data_nascimento),
                'situacao' => $c->situacao->value,
                'situacao_label' => $c->situacao->label(),
                'lider' => $c->naipeLiderado !== null,
                'solista' => $c->solista,
                'teste_pendente' => $c->naipe->provisorio,
            ]);

        return Inertia::render('coralistas/index', [
            'coralistas' => $coralistas,
            'filtros' => $filtros,
            'naipes' => Naipe::orderBy('ordem')->get(['id', 'nome']),
            'situacoes' => SituacaoCoralista::opcoes(),
            'podeGerenciar' => $user->can('create', Coralista::class),
            // Para a tela diferenciar "nenhum cadastrado" de "a busca não achou" (só de apresentação).
            'semCadastro' => Coralista::query()->filtrados($user, [])->doesntExist(),
        ]);
    }

    public function aniversariantes(Request $request): Response
    {
        Gate::authorize('viewAny', Coralista::class);

        $user = $request->user();
        $mes = (int) $request->query('mes', (string) now()->month);
        $mes = $mes >= 1 && $mes <= 12 ? $mes : now()->month;

        $aniversariantes = Coralista::query()
            ->with('naipe:id,nome')
            ->naoAnonimizados()
            ->where('situacao', '!=', SituacaoCoralista::Desligado)
            ->when($user->restritoAoNaipe(), fn ($q) => $q->where('naipe_id', $user->naipeRestrito()))
            ->aniversariantesDoMes($mes)
            ->get()
            ->map(fn (Coralista $c) => [
                'id' => $c->id,
                'nome' => $c->nome,
                'dia' => $c->data_nascimento->day,
                'idade' => now()->year - $c->data_nascimento->year,
                'naipe' => $c->naipe->nome,
                // Só com consentimento (LGPD) e para quem pode falar com ele.
                'whatsapp' => $c->aceitaWhatsapp() && $user->can('contatar', $c) ? $c->telefone : null,
                'hoje' => $c->data_nascimento->isBirthday(today()),
            ]);

        return Inertia::render('coralistas/aniversariantes', [
            'mes' => $mes,
            'aniversariantes' => $aniversariantes,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Coralista::class);

        return Inertia::render('coralistas/form', $this->opcoes());
    }

    public function store(CoralistaRequest $request): RedirectResponse
    {
        $dados = $request->safe()->only(['nome', 'email', 'telefone', 'data_nascimento', 'data_entrada', 'observacoes', 'solista']);

        if ($request->validated('consentimento')) {
            $dados['consentimento_em'] = now();
            $dados['consentimento_versao'] = self::VERSAO_CONSENTIMENTO;
        }

        $coralista = Coralista::cadastrar(
            $dados,
            (int) $request->validated('naipe_id'),
            $request->validated('subnaipe_id') ? (int) $request->validated('subnaipe_id') : null,
            SituacaoCoralista::from($request->validated('situacao')),
            $request->user(),
        );

        $this->salvarFoto($request, $coralista);

        return to_route('coralistas.show', $coralista)->with('sucesso', "{$coralista->nome} cadastrado(a).");
    }

    public function show(Request $request, Coralista $coralista): Response
    {
        Gate::authorize('view', $coralista);

        // Visualização da ficha (LGPD). Não conta a volta para a mesma ficha depois de uma ação nela.
        if ($request->headers->get('referer') !== $request->fullUrl() && ! $request->header('X-Inertia-Partial-Data')) {
            Auditoria::registrar(AcaoAtividade::Visualizou, $coralista);
        }

        $user = $request->user();

        $coralista->load(['solos.obra:id,titulo', 'naipe', 'subnaipe', 'naipeLiderado', 'vinculo.user', 'vinculo.perfil', 'historicoNaipes.naipe', 'historicoNaipes.subnaipe', 'historicoNaipes.user', 'historicoSituacoes.user', 'testesVoz.naipe', 'testesVoz.subnaipe', 'testesVoz.user']);

        return Inertia::render('coralistas/show', [
            'coralista' => [
                ...$this->dadosFormulario($coralista),
                'naipe' => $coralista->naipe->nome,
                'subnaipe' => $coralista->subnaipe?->nome,
                'situacao_label' => $coralista->situacao->label(),
                'idade' => Idade::formatar($coralista->data_nascimento),
                'foto_url' => $coralista->foto_path ? route('coralistas.foto', $coralista) : null,
                'consentimento_em' => $coralista->consentimento_em?->format('d/m/Y H:i'),
                'anonimizado' => $coralista->anonimizado(),
                'lidera' => $coralista->naipeLiderado?->nome,
                'whatsapp' => $coralista->aceitaWhatsapp() && $user->can('contatar', $coralista) ? $coralista->telefone : null,
            ],
            'testesVoz' => $coralista->testesVoz->map(fn (TesteVoz $t) => [
                'id' => $t->id,
                'data' => $t->data?->format('d/m/Y'),
                'naipe' => $t->subnaipe ? "{$t->naipe->nome} ({$t->subnaipe->nome})" : $t->naipe->nome,
                'observacoes' => $user->can('testarVoz', Coralista::class) ? $t->observacoes : null,
                'por' => $t->user?->name,
            ]),
            'testePendente' => $coralista->naipe->provisorio && $coralista->situacao === SituacaoCoralista::Ativo,
            'podeTestarVoz' => ! $coralista->anonimizado() && $user->can('testarVoz', Coralista::class),
            // Acesso ao sistema: só o administrador vê e concede.
            'acesso' => $user->can('create', User::class) ? [
                'usuario' => $coralista->vinculo ? [
                    'id' => $coralista->vinculo->user->id,
                    'email' => $coralista->vinculo->user->email,
                    'perfil' => $coralista->vinculo->perfil->nome,
                    'restrito' => $coralista->vinculo->perfil->so_proprio_naipe,
                    'ativo' => $coralista->vinculo->ativo && $coralista->vinculo->user->ativo,
                ] : null,
            ] : null,
            // % de presença nos últimos 3 meses, ensaios e eventos em separado.
            'frequencia' => $user->can('verFrequencia') ? [
                'de' => today()->subMonths(3)->toDateString(),
                'ate' => today()->toDateString(),
                ...collect(Frequencia::origens())->mapWithKeys(fn (string $origem) => [
                    $origem => Frequencia::porCoralista(today()->subMonths(3), today(), origem: $origem, coralistaIds: [$coralista->id])->first(),
                ]),
            ] : null,
            // Dispositivos e último acesso da conta ligada: só o administrador geral.
            'acessos' => $coralista->vinculo && $user->isAdministradorGeral()
                ? AcessosDoUsuario::resumo($coralista->vinculo->user)
                : null,
            'historicoNaipes' => $coralista->historicoNaipes->map(fn (CoralistaNaipe $h) => [
                'id' => $h->id,
                'naipe' => $h->naipe->nome,
                'subnaipe' => $h->subnaipe?->nome,
                'inicio' => $h->inicio->format('d/m/Y'),
                'fim' => $h->fim?->format('d/m/Y'),
                'por' => $h->user?->name,
            ]),
            'historicoSituacoes' => $coralista->historicoSituacoes->map(fn (CoralistaSituacao $h) => [
                'id' => $h->id,
                'situacao' => $h->situacao->label(),
                'inicio' => $h->inicio->format('d/m/Y'),
                'motivo' => $h->motivo,
                'por' => $h->user?->name,
            ]),
            // Obras em que sola (só as que quem está vendo pode abrir).
            'solos' => $user->can('viewAny', Obra::class)
                ? $coralista->solos->sortBy(fn (ObraSolista $s) => mb_strtolower($s->obra->titulo))->values()
                    ->map(fn (ObraSolista $s) => ['obra_id' => $s->obra_id, 'titulo' => $s->obra->titulo, 'observacao' => $s->observacao])
                : [],
            'situacoes' => SituacaoCoralista::opcoes(),
            'podeGerenciar' => $user->can('update', $coralista),
        ]);
    }

    public function edit(Coralista $coralista): Response
    {
        Gate::authorize('update', $coralista);

        return Inertia::render('coralistas/form', [
            ...$this->opcoes(),
            'coralista' => [
                ...$this->dadosFormulario($coralista),
                'foto_url' => $coralista->foto_path ? route('coralistas.foto', $coralista) : null,
            ],
        ]);
    }

    public function update(CoralistaRequest $request, Coralista $coralista): RedirectResponse
    {
        $coralista->fill($request->safe()->only(['nome', 'email', 'telefone', 'data_nascimento', 'data_entrada', 'observacoes', 'solista']));

        if ($request->validated('consentimento') && ! $coralista->consentimento_em) {
            $coralista->consentimento_em = now();
            $coralista->consentimento_versao = self::VERSAO_CONSENTIMENTO;
        } elseif (! $request->validated('consentimento')) {
            $coralista->consentimento_em = null;
            $coralista->consentimento_versao = null;
        }

        $coralista->save();
        $eraLider = $coralista->naipeLiderado()->value('nome');

        // Troca de naipe/subnaipe vira histórico com a data de hoje.
        $coralista->trocarNaipe(
            (int) $request->validated('naipe_id'),
            $request->validated('subnaipe_id') ? (int) $request->validated('subnaipe_id') : null,
            today(),
            $request->user(),
        );

        $this->salvarFoto($request, $coralista);

        $mensagem = 'Dados atualizados.';

        if ($eraLider && ! $coralista->naipeLiderado()->exists()) {
            $mensagem .= " Como mudou de naipe, deixou de liderar o naipe {$eraLider}.";
        }

        return to_route('coralistas.show', $coralista)->with('sucesso', $mensagem);
    }

    public function mudarSituacao(Request $request, Coralista $coralista): RedirectResponse
    {
        Gate::authorize('update', $coralista);

        $dados = $request->validate([
            'situacao' => ['required', Rule::enum(SituacaoCoralista::class)],
            'data' => ['required', 'date'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $situacao = SituacaoCoralista::from($dados['situacao']);

        if ($situacao === $coralista->situacao) {
            return back()->withErrors(['situacao' => 'O coralista já está nesta situação.']);
        }

        $coralista->mudarSituacao($situacao, now()->parse($dados['data']), $dados['motivo'] ?? null, $request->user());

        return back()->with('sucesso', "Situação alterada para {$situacao->label()}.");
    }

    public function anonimizar(Request $request, Coralista $coralista): RedirectResponse
    {
        Gate::authorize('anonimizar', $coralista);

        $coralista->anonimizar($request->user());

        return to_route('coralistas.index')->with('sucesso', 'Os dados pessoais do coralista foram excluídos (LGPD).');
    }

    public function foto(Coralista $coralista): StreamedResponse
    {
        Gate::authorize('view', $coralista);

        abort_unless($coralista->foto_path && Storage::disk('local')->exists($coralista->foto_path), 404);

        return Storage::disk('local')->response($coralista->foto_path);
    }

    /** Miniatura da foto, para a lista de coralistas e a chamada. */
    public function miniatura(Coralista $coralista): StreamedResponse
    {
        Gate::authorize('view', $coralista);

        abort_unless($coralista->foto_path && Storage::disk('local')->exists($coralista->foto_path), 404);
        // Se o servidor não conseguir gerar a miniatura, vai a foto original (o navegador reduz).
        $caminho = Miniatura::obter($coralista->foto_path) ?? $coralista->foto_path;

        // O endereço muda junto com a foto (?v=), então pode ficar no cache do navegador.
        return Storage::disk('local')->response($caminho, headers: ['Cache-Control' => 'private, max-age=2592000']);
    }

    private function salvarFoto(CoralistaRequest $request, Coralista $coralista): void
    {
        $removerAnterior = $request->hasFile('foto') || $request->boolean('remover_foto');

        if ($removerAnterior && $coralista->foto_path) {
            Miniatura::apagar($coralista->foto_path);
            $coralista->foto_path = null;
        }

        if ($request->hasFile('foto')) {
            $coralista->foto_path = $request->file('foto')->store("corais/{$coralista->coral_id}/coralistas/fotos", 'local');
        }

        $coralista->save();
    }

    /** @return array<string, mixed> */
    private function dadosFormulario(Coralista $coralista): array
    {
        return [
            'id' => $coralista->id,
            'nome' => $coralista->nome,
            'email' => $coralista->email,
            'telefone' => $coralista->telefone,
            'data_nascimento' => $coralista->data_nascimento?->toDateString(),
            'data_entrada' => $coralista->data_entrada->toDateString(),
            'naipe_id' => $coralista->naipe_id,
            'subnaipe_id' => $coralista->subnaipe_id,
            'situacao' => $coralista->situacao->value,
            'observacoes' => $coralista->observacoes,
            'solista' => $coralista->solista,
            'consentimento' => $coralista->consentimento_em !== null,
        ];
    }

    /** @return array<string, mixed> */
    private function opcoes(): array
    {
        return [
            'naipes' => Naipe::with('subnaipes:id,naipe_id,nome')->orderBy('ordem')->get(['id', 'nome', 'sigla']),
            'situacoes' => SituacaoCoralista::opcoes(),
        ];
    }
}
