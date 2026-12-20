<?php

namespace App\Http\Controllers\Inscricoes;

use App\Enums\AcaoAtividade;
use App\Enums\SituacaoCoralista;
use App\Enums\SituacaoInscricao;
use App\Http\Controllers\Controller;
use App\Models\Coralista;
use App\Models\Inscricao;
use App\Models\InscricaoPeriodo;
use App\Models\Naipe;
use App\Support\Auditoria\Auditoria;
use App\Support\CoralAtual;
use App\Support\Csv;
use App\Support\Idade;
use App\Support\Paginacao;
use App\Support\Telefone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Análise das inscrições recebidas pela página pública. Aprovar cria o coralista no naipe "A definir". */
class InscricaoController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Inscricao::class);

        $filtros = $this->filtros($request);
        $user = $request->user();
        $totais = Inscricao::filtradas(['ano' => $filtros['ano']])->toBase()
            ->selectRaw('situacao, count(*) as total')->groupBy('situacao')->pluck('total', 'situacao');

        return Inertia::render('inscricoes/index', [
            'inscricoes' => Inscricao::with('periodo:id,ano')->filtradas($filtros)
                ->latest()->latest('id')
                ->paginate(Paginacao::porPagina($request))->onEachSide(1)->withQueryString()
                ->through(fn (Inscricao $i) => [
                    'id' => $i->id,
                    'nome' => $i->nome,
                    'telefone' => $i->telefone,
                    'idade' => Idade::calcular($i->data_nascimento)['anos'] ?? null,
                    'menor' => $i->menor(),
                    'ano' => $i->periodo->ano,
                    'situacao' => $i->situacao->value,
                    'situacao_label' => $i->situacao->label(),
                    'em' => $i->created_at->format('d/m/Y H:i'),
                ]),
            'filtros' => $filtros,
            'totais' => $totais,
            'situacoes' => SituacaoInscricao::opcoes(),
            'periodos' => InscricaoPeriodo::orderByDesc('ano')->get()->map(fn (InscricaoPeriodo $p) => [
                'id' => $p->id,
                'ano' => $p->ano,
                'abre_em' => $p->abre_em->toDateString(),
                'encerra_em' => $p->encerra_em->toDateString(),
                'estado' => $p->aberto() ? 'aberto' : ($p->encerrado() ? 'encerrado' : 'agendado'),
            ]),
            'link' => CoralAtual::coral()->urlInscricao(),
            'podeConfigurar' => $user->can('configurar', Inscricao::class),
            'podeGerenciar' => $user->can('gerenciar', Inscricao::class),
        ]);
    }

    public function show(Request $request, Inscricao $inscricao): Response
    {
        Gate::authorize('viewAny', Inscricao::class);

        if ($request->headers->get('referer') !== $request->fullUrl() && ! $request->header('X-Inertia-Partial-Data')) {
            Auditoria::registrar(AcaoAtividade::Visualizou, $inscricao);
        }

        $inscricao->load(['periodo', 'analista', 'coralista']);
        $existente = $inscricao->coralistaExistente();
        $user = $request->user();

        return Inertia::render('inscricoes/show', [
            'inscricao' => [
                'id' => $inscricao->id,
                'nome' => $inscricao->nome,
                'telefone' => $inscricao->telefone,
                'email' => $inscricao->email,
                'data_nascimento' => $inscricao->data_nascimento->toDateString(),
                'idade' => Idade::formatar($inscricao->data_nascimento),
                'menor' => $inscricao->menor(),
                'responsavel_nome' => $inscricao->responsavel_nome,
                'responsavel_telefone' => $inscricao->responsavel_telefone,
                'contato_nome' => $inscricao->nomeContato(),
                'contato_telefone' => $inscricao->telefoneContato(),
                'experiencia' => $inscricao->experiencia,
                'anotacoes' => $inscricao->anotacoes,
                'ano' => $inscricao->periodo->ano,
                'situacao' => $inscricao->situacao->value,
                'situacao_label' => $inscricao->situacao->label(),
                'em' => $inscricao->created_at->format('d/m/Y H:i'),
                'consentimento_em' => $inscricao->consentimento_em->format('d/m/Y H:i'),
                'analisado_por' => $inscricao->analista?->name,
                'analisado_em' => $inscricao->analisado_em?->format('d/m/Y H:i'),
                'coralista' => $inscricao->coralista?->only(['id', 'nome']),
            ],
            'existente' => $existente?->only(['id', 'nome']),
            'coral' => CoralAtual::coral()->nome,
            'situacoes' => collect(SituacaoInscricao::opcoes())->reject(fn ($o) => $o['value'] === SituacaoInscricao::Aprovada->value)->values(),
            'podeGerenciar' => $user->can('gerenciar', Inscricao::class),
            'podeAprovar' => $user->can('aprovar', Inscricao::class),
        ]);
    }

    /** Situação (menos "aprovada", que tem tela própria) e anotações internas. */
    public function update(Request $request, Inscricao $inscricao): RedirectResponse
    {
        Gate::authorize('gerenciar', Inscricao::class);

        $aprovada = $inscricao->situacao === SituacaoInscricao::Aprovada;
        $dados = $request->validate([
            'situacao' => $aprovada
                ? ['exclude']
                : ['required', Rule::enum(SituacaoInscricao::class)->except(SituacaoInscricao::Aprovada)],
            'anotacoes' => ['nullable', 'string', 'max:3000'],
        ], attributes: ['situacao' => 'situação', 'anotacoes' => 'anotações']);

        $inscricao->anotacoes = $dados['anotacoes'] ?? null;

        if (! $aprovada && $inscricao->situacao->value !== $dados['situacao']) {
            $inscricao->situacao = SituacaoInscricao::from($dados['situacao']);
            $inscricao->analisado_por = $request->user()->id;
            $inscricao->analisado_em = now();
        }

        $inscricao->save();

        return back()->with('sucesso', 'Inscrição atualizada.');
    }

    public function aprovacao(Inscricao $inscricao): Response|RedirectResponse
    {
        Gate::authorize('aprovar', Inscricao::class);

        if ($inscricao->situacao === SituacaoInscricao::Aprovada) {
            return to_route('inscricoes.show', $inscricao);
        }

        return Inertia::render('inscricoes/aprovar', [
            'inscricao' => [
                'id' => $inscricao->id,
                'nome' => $inscricao->nome,
                'telefone' => $inscricao->telefone,
                'email' => $inscricao->email,
                'idade' => Idade::formatar($inscricao->data_nascimento),
            ],
            'existente' => $inscricao->coralistaExistente()?->only(['id', 'nome']),
            'hoje' => today()->toDateString(),
        ]);
    }

    /** Cria o coralista, no naipe "A definir", com os dados e o consentimento da inscrição. */
    public function aprovar(Request $request, Inscricao $inscricao): RedirectResponse
    {
        Gate::authorize('aprovar', Inscricao::class);

        $dados = $request->validate(['data_entrada' => ['required', 'date']], attributes: ['data_entrada' => 'data de entrada']);

        $coralista = DB::transaction(function () use ($inscricao, $dados, $request) {
            // Trava a linha: dois cliques (ou duas pessoas) não criam dois coralistas.
            $atual = Inscricao::lockForUpdate()->findOrFail($inscricao->id);

            if ($atual->situacao === SituacaoInscricao::Aprovada) {
                return null;
            }

            $coralista = Coralista::cadastrar([
                'nome' => $atual->nome,
                'email' => $atual->email,
                'telefone' => $atual->telefone,
                'data_nascimento' => $atual->data_nascimento,
                'data_entrada' => $dados['data_entrada'],
                'observacoes' => $atual->menor() && $atual->responsavel_nome
                    ? "Responsável: {$atual->responsavel_nome}, ".Telefone::formatar($atual->responsavel_telefone)
                    : null,
                'consentimento_em' => $atual->consentimento_em,
                'consentimento_versao' => $atual->consentimento_versao,
            ], Naipe::aDefinir()->id, null, SituacaoCoralista::Ativo, $request->user());

            $atual->situacao = SituacaoInscricao::Aprovada;
            $atual->coralista_id = $coralista->id;
            $atual->analisado_por = $request->user()->id;
            $atual->analisado_em = now();
            $atual->save();

            return $coralista;
        });

        return to_route('inscricoes.show', $inscricao)->with('sucesso', $coralista
            ? "{$coralista->nome} agora é coralista. Falta o teste de voz para definir o naipe."
            : 'Esta inscrição já tinha sido aprovada.');
    }

    /** Exclusão definitiva (LGPD). O coralista criado na aprovação continua. */
    public function destroy(Inscricao $inscricao): RedirectResponse
    {
        Gate::authorize('gerenciar', Inscricao::class);

        $inscricao->apagar();

        return to_route('inscricoes.index')->with('sucesso', 'Inscrição excluída.');
    }

    public function csv(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Inscricao::class);

        $inscricoes = Inscricao::with('periodo:id,ano')->filtradas($this->filtros($request))->orderBy('nome')->get();
        Auditoria::registrar(AcaoAtividade::Exportou, detalhes: [
            'O quê' => 'Inscrições', 'Formato' => 'CSV', 'Linhas' => $inscricoes->count(),
        ], descricao: 'Inscrições');

        return Csv::baixar('inscricoes-'.today()->format('Y-m-d').'.csv',
            ['Ano', 'Nome', 'WhatsApp', 'E-mail', 'Nascimento', 'Idade', 'Responsável', 'WhatsApp do responsável', 'Experiência', 'Situação', 'Inscrição em'],
            $inscricoes->map(fn (Inscricao $i) => [
                $i->periodo->ano,
                $i->nome,
                Telefone::formatar($i->telefone),
                $i->email,
                $i->data_nascimento->format('d/m/Y'),
                Idade::formatar($i->data_nascimento),
                $i->responsavel_nome,
                Telefone::formatar($i->responsavel_telefone),
                $i->experiencia,
                $i->situacao->label(),
                $i->created_at->format('d/m/Y H:i'),
            ]),
        );
    }

    /** @return array{ano: string, situacao: string, busca: string} */
    private function filtros(Request $request): array
    {
        return [
            'ano' => (string) $request->query('ano', (string) InscricaoPeriodo::max('ano')),
            'situacao' => (string) $request->query('situacao', ''),
            'busca' => (string) $request->query('busca', ''),
        ];
    }
}
