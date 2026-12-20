<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoCoralista;
use App\Enums\StatusObra;
use App\Enums\TipoArquivo;
use App\Http\Requests\Repertorio\ObraRequest;
use App\Models\Coralista;
use App\Models\EventoObra;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\ObraArquivo;
use App\Models\ObraSolista;
use App\Models\Ocasiao;
use App\Support\Auditoria\Auditoria;
use App\Support\Paginacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Repertório: obras, com ocasiões, partituras e kits de áudio. */
class ObraController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Obra::class);

        // Sem filtro de situação, mostra o repertório em uso (em estudo e pronta).
        $filtros = [
            'busca' => (string) $request->query('busca', ''),
            'status' => (string) $request->query('status', ''),
            'ocasiao' => (string) $request->query('ocasiao', ''),
        ];

        $obras = Obra::query()
            ->with('ocasioes:id,nome')
            ->withCount([
                'arquivos as partituras' => fn (Builder $q) => $q->where('tipo', TipoArquivo::Partitura),
                'arquivos as audios' => fn (Builder $q) => $q->where('tipo', TipoArquivo::KitAudio),
            ])
            ->buscar($filtros['busca'])
            ->when(
                StatusObra::tryFrom($filtros['status']),
                fn (Builder $q, StatusObra $s) => $q->where('status', $s),
                fn (Builder $q) => $q->where('status', '!=', StatusObra::Arquivada),
            )
            ->when($filtros['ocasiao'], fn (Builder $q, $id) => $q->whereHas('ocasioes', fn ($o) => $o->whereKey($id)))
            ->orderBy('titulo')
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Obra $o) => [
                'id' => $o->id,
                'titulo' => $o->titulo,
                'autoria' => $o->autoria(),
                'formacao' => $o->formacao,
                'status' => $o->status->value,
                'status_label' => $o->status->label(),
                'ocasioes' => $o->ocasioes->pluck('nome'),
                'partituras' => $o->partituras,
                'audios' => $o->audios,
            ]);

        return Inertia::render('repertorio/index', [
            'obras' => $obras,
            'filtros' => $filtros,
            'status' => StatusObra::opcoes(),
            'ocasioes' => Ocasiao::orderBy('ordem')->get()->map(fn (Ocasiao $o) => ['value' => $o->id, 'label' => $o->nome]),
            'podeGerenciar' => $request->user()->can('create', Obra::class),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Obra::class);

        return Inertia::render('repertorio/form', $this->opcoes());
    }

    public function store(ObraRequest $request): RedirectResponse
    {
        $obra = DB::transaction(function () use ($request) {
            $obra = Obra::create($request->safe()->except('ocasioes'));
            $obra->ocasioes()->sync($request->validated('ocasioes', []));
            Auditoria::complementar($obra, [], ['Ocasiões' => $obra->ocasioes()->orderBy('ordem')->pluck('nome')->all()]);

            return $obra;
        });

        return to_route('obras.show', $obra)->with('sucesso', "{$obra->titulo} entrou no repertório. Agora adicione a partitura e os kits.");
    }

    public function show(Request $request, Obra $obra): Response
    {
        Gate::authorize('view', $obra);

        $obra->load(['ocasioes:id,nome', 'arquivos.naipe:id,nome,ordem', 'arquivos.subnaipe:id,nome', 'solistas.coralista.naipe:id,sigla', 'solistas.coralista.subnaipe:id,nome']);
        $podeEditar = $request->user()->can('update', $obra);
        $arquivos = $obra->arquivos
            ->sortBy(fn (ObraArquivo $a) => [$a->tipo === TipoArquivo::Partitura ? 0 : 1, $a->naipe?->ordem ?? 0, $a->subnaipe?->nome ?? '', $a->titulo])
            ->values()
            ->map(fn (ObraArquivo $a) => [
                'id' => $a->id,
                'tipo' => $a->tipo->value,
                'titulo' => $a->titulo,
                'destino' => $a->destino(),
                'tamanho' => $a->tamanho,
                'audio' => $a->ehAudio(),
                'link_publico' => $a->linkPublico(),
                'url' => route('arquivos.show', $a),
            ]);

        return Inertia::render('repertorio/show', [
            'obra' => [
                ...$this->dados($obra),
                'autoria' => $obra->autoria(),
                'status_label' => $obra->status->label(),
                'ocasioes' => $obra->ocasioes->pluck('nome'),
            ],
            'arquivos' => $arquivos,
            'solistas' => $obra->solistas->map(fn (ObraSolista $s) => [
                'coralista_id' => $s->coralista_id,
                'nome' => $s->coralista->nome,
                'voz' => $s->coralista->subnaipe?->nome ?? $s->coralista->naipe->sigla,
                'observacao' => $s->observacao,
                'ainda_solista' => $s->coralista->solista,
            ]),
            // Quem pode entrar: solistas que não saíram do coral.
            'candidatos' => $podeEditar
                ? Coralista::query()->naoAnonimizados()->where('solista', true)
                    ->where('situacao', '!=', SituacaoCoralista::Desligado)
                    ->with(['naipe:id,sigla', 'subnaipe:id,nome'])->orderBy('nome')->get()
                    ->map(fn (Coralista $c) => ['coralista_id' => $c->id, 'nome' => $c->nome, 'voz' => $c->subnaipe?->nome ?? $c->naipe->sigla])
                : [],
            'naipes' => Naipe::definitivos()->with('subnaipes:id,naipe_id,nome')->orderBy('ordem')->get(['id', 'nome']),
            'podeEditar' => $podeEditar,
            'podeEnviarWhatsapp' => $request->user()->can('enviar', GrupoWhatsapp::class),
        ]);
    }

    public function edit(Obra $obra): Response
    {
        Gate::authorize('update', $obra);

        return Inertia::render('repertorio/form', [
            ...$this->opcoes(),
            'obra' => [...$this->dados($obra), 'ocasioes' => $obra->ocasioes()->pluck('ocasioes.id')],
        ]);
    }

    public function update(ObraRequest $request, Obra $obra): RedirectResponse
    {
        DB::transaction(function () use ($request, $obra) {
            $antes = $obra->ocasioes()->orderBy('ordem')->pluck('nome')->all();
            $obra->update($request->safe()->except('ocasioes'));
            $obra->ocasioes()->sync($request->validated('ocasioes', []));
            Auditoria::complementar($obra, ['Ocasiões' => $antes], ['Ocasiões' => $obra->ocasioes()->orderBy('ordem')->pluck('nome')->all()]);
        });

        return to_route('obras.show', $obra)->with('sucesso', 'Obra atualizada.');
    }

    public function destroy(Obra $obra): RedirectResponse
    {
        Gate::authorize('delete', $obra);

        if (EventoObra::where('obra_id', $obra->id)->exists()) {
            return back()->with('erro', 'Esta obra está no setlist de algum evento. Para tirar do repertório, use a situação “Arquivada”.');
        }

        $obra->delete();

        return to_route('obras.index')->with('sucesso', "{$obra->titulo} foi excluída do repertório, com os arquivos.");
    }

    /** @return array<string, mixed> */
    private function dados(Obra $obra): array
    {
        return [
            'id' => $obra->id,
            'titulo' => $obra->titulo,
            'compositor' => $obra->compositor,
            'arranjador' => $obra->arranjador,
            'formacao' => $obra->formacao,
            'idioma' => $obra->idioma,
            'status' => $obra->status->value,
            'observacoes' => $obra->observacoes,
        ];
    }

    /** @return array<string, mixed> */
    private function opcoes(): array
    {
        return [
            'status' => StatusObra::opcoes(),
            'ocasioes' => Ocasiao::orderBy('ordem')->get(['id', 'nome']),
            // Sugestões (o campo aceita outro valor).
            'formacoes' => ['SATB', 'SAB', 'SSA', 'SSAA', 'TTBB', 'Uníssono', '2 vozes', '3 vozes'],
            'idiomas' => ['Português', 'Latim', 'Inglês', 'Espanhol', 'Italiano', 'Alemão', 'Francês'],
        ];
    }
}
