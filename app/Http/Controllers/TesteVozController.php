<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Models\Inscricao;
use App\Models\InscricaoPeriodo;
use App\Models\Naipe;
use App\Models\TesteVoz;
use App\Support\Auditoria\Auditoria;
use App\Support\CoralAtual;
use App\Support\Idade;
use App\Support\Paginacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Teste de voz, feito uma única vez por pessoa. Nos novos (naipe "A definir") ele direciona ao naipe;
 * nos veteranos, confirma o naipe em que já cantam.
 */
class TesteVozController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('testarVoz', Coralista::class);

        $aba = $request->query('aba') === 'veteranos' ? 'veteranos' : 'novos';
        $filtros = [
            'aba' => $aba,
            'busca' => (string) $request->query('busca', ''),
            'ano' => $aba === 'novos' ? (string) $request->query('ano', '') : '',
            'naipe' => $aba === 'veteranos' ? (string) $request->query('naipe', '') : '',
            'feitos' => $request->query('feitos') === '1' ? '1' : '',
        ];

        // "Novo" continua sendo novo depois do teste: é quem entrou por uma inscrição ou ainda está em "A definir".
        $novos = fn (Builder $q) => $q->where(fn (Builder $w) => $w
            ->whereHas('naipe', fn ($n) => $n->where('provisorio', true))
            ->orWhereHas('inscricao'));
        $grupo = fn (string $qual) => Coralista::query()->ativos()->naoAnonimizados()
            ->when($qual === 'novos', $novos, fn (Builder $q) => $q
                ->whereHas('naipe', fn ($n) => $n->where('provisorio', false))->whereDoesntHave('inscricao'))
            ->when($qual === 'novos' && $filtros['ano'], fn (Builder $q) => $q
                ->whereHas('inscricao.periodo', fn ($p) => $p->where('ano', (int) $filtros['ano'])));

        $coralistas = $grupo($aba)
            ->with(['naipe:id,nome,sigla', 'subnaipe:id,nome', 'inscricao.periodo:id,ano', 'ultimoTesteVoz'])
            ->when($filtros['feitos'], fn ($q) => $q->whereHas('testesVoz'), fn ($q) => $q->whereDoesntHave('testesVoz'))
            ->when($filtros['naipe'], fn ($q, $naipe) => $q->where('naipe_id', $naipe))
            ->when($filtros['busca'], fn ($q, $busca) => $q->whereLike('nome', "%{$busca}%"))
            ->orderBy('nome')
            ->paginate(Paginacao::porPagina($request))->onEachSide(1)->withQueryString()
            ->through(fn (Coralista $c) => [
                'id' => $c->id,
                'nome' => $c->nome,
                'miniatura' => $c->miniaturaUrl(),
                'naipe' => $c->subnaipe ? "{$c->naipe->nome} ({$c->subnaipe->nome})" : $c->naipe->nome,
                'ano' => $c->inscricao?->periodo->ano,
                'testado' => $c->ultimoTesteVoz !== null,
                'testado_em' => $c->ultimoTesteVoz?->data?->format('d/m/Y'),
            ]);

        return Inertia::render('testes-voz/index', [
            'coralistas' => $coralistas,
            'filtros' => $filtros,
            'totais' => collect(['novos', 'veteranos'])->mapWithKeys(fn (string $g) => [$g => [
                'total' => $grupo($g)->count(),
                'feitos' => $grupo($g)->whereHas('testesVoz')->count(),
            ]]),
            'anos' => InscricaoPeriodo::orderByDesc('ano')->pluck('ano'),
            'naipes' => Naipe::definitivos()->orderBy('ordem')->get(['id', 'nome']),
        ]);
    }

    public function create(Coralista $coralista): Response
    {
        $this->podeTestar($coralista);

        $coralista->load(['naipe', 'naipeLiderado', 'testesVoz.naipe']);

        return Inertia::render('testes-voz/form', [
            'coralista' => [
                'id' => $coralista->id,
                'nome' => $coralista->nome,
                'idade' => Idade::formatar($coralista->data_nascimento),
                'naipe' => $coralista->naipe->nome,
                'novo' => $coralista->naipe->provisorio,
                'naipe_id' => $coralista->naipe->provisorio ? null : $coralista->naipe_id,
                'subnaipe_id' => $coralista->subnaipe_id,
                'lidera' => $coralista->naipeLiderado?->nome,
                'testes' => $coralista->testesVoz->count(),
                'experiencia' => Gate::allows('viewAny', Inscricao::class) ? $coralista->inscricao?->experiencia : null,
            ],
            'naipes' => Naipe::definitivos()->with('subnaipes:id,naipe_id,nome')->orderBy('ordem')->get(['id', 'nome', 'sigla']),
            'hoje' => today()->toDateString(),
        ]);
    }

    public function store(Request $request, Coralista $coralista): RedirectResponse
    {
        $this->podeTestar($coralista);

        $request->merge(['subnaipe_id' => $request->input('subnaipe_id') ?: null]);
        $dados = $request->validate([
            'data' => ['required', 'date', 'before_or_equal:today'],
            // "A definir" não é resultado de teste.
            'naipe_id' => ['required', CoralAtual::existe('naipes')->where('provisorio', '0')],
            'subnaipe_id' => ['nullable', Rule::exists('subnaipes', 'id')->where('naipe_id', $request->input('naipe_id'))],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ], [
            'subnaipe_id.exists' => 'O subnaipe escolhido não pertence a este naipe.',
            'data.before_or_equal' => 'A data do teste não pode ser no futuro.',
        ], ['naipe_id' => 'naipe', 'subnaipe_id' => 'subnaipe', 'observacoes' => 'observações']);

        $eraLider = $coralista->naipeLiderado()->value('nome');

        DB::transaction(function () use ($coralista, $dados, $request) {
            $teste = $coralista->testesVoz()->create([...$dados, 'user_id' => $request->user()->id]);
            $coralista->trocarNaipe(
                (int) $dados['naipe_id'],
                isset($dados['subnaipe_id']) ? (int) $dados['subnaipe_id'] : null,
                $teste->data,
                $request->user(),
            );
            $this->registrar($coralista, $teste);
        });

        $mensagem = "{$coralista->nome}: ".Naipe::find($dados['naipe_id'])->nome.'.';

        if ($eraLider && ! $coralista->naipeLiderado()->exists()) {
            $mensagem .= " Como mudou de naipe, deixou de liderar o naipe {$eraLider}.";
        }

        return to_route('testes-voz.index', ['aba' => $coralista->inscricao()->exists() ? 'novos' : 'veteranos'])
            ->with('sucesso', $mensagem);
    }

    /** Veteranos que já tinham feito o teste antes do sistema: mantém o naipe, sem data. */
    public function jaFeito(Request $request): RedirectResponse
    {
        Gate::authorize('testarVoz', Coralista::class);

        $dados = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer', CoralAtual::existe('coralistas')],
        ], ['ids.required' => 'Marque pelo menos um coralista.']);

        $coralistas = Coralista::whereKey($dados['ids'])->where('situacao', SituacaoCoralista::Ativo)->naoAnonimizados()
            ->whereHas('naipe', fn ($q) => $q->where('provisorio', false))
            ->whereDoesntHave('testesVoz')
            ->get();

        DB::transaction(fn () => $coralistas->each(function (Coralista $c) use ($request) {
            $this->registrar($c, $c->testesVoz()->create([
                'naipe_id' => $c->naipe_id, 'subnaipe_id' => $c->subnaipe_id, 'user_id' => $request->user()->id,
            ]));
        }));

        return back()->with($coralistas->isEmpty() ? 'erro' : 'sucesso', $coralistas->isEmpty()
            ? 'Ninguém foi marcado: quem está em "A definir" precisa fazer o teste.'
            : "{$coralistas->count()} coralista(s) marcado(s) com o teste já feito.");
    }

    private function podeTestar(Coralista $coralista): void
    {
        Gate::authorize('testarVoz', Coralista::class);
        abort_if($coralista->anonimizado(), 404);
    }

    private function registrar(Coralista $coralista, TesteVoz $teste): void
    {
        $naipe = Naipe::find($teste->naipe_id)->nome;

        Auditoria::complementar($coralista, [], [
            'Teste de voz' => $teste->data ? "{$naipe}, em {$teste->data->format('d/m/Y')}" : "{$naipe}, feito antes do sistema",
        ], 'Teste de voz');
    }
}
