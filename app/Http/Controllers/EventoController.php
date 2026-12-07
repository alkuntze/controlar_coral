<?php

namespace App\Http\Controllers;

use App\Enums\Confirmacao;
use App\Enums\StatusObra;
use App\Enums\StatusPresenca;
use App\Enums\TipoEvento;
use App\Http\Requests\Eventos\EventoRequest;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Models\EventoEscala;
use App\Models\EventoObra;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\ObraSolista;
use App\Models\Ocasiao;
use App\Support\Paginacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Cultos, missas e apresentações. Setlist, escala e palco ficam nos controllers Evento*. */
class EventoController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Evento::class);

        $aba = $request->query('aba') === 'anteriores' ? 'anteriores' : 'proximos';

        $eventos = Evento::query()
            ->withCount([
                'setlist',
                'escala',
                'escala as confirmados' => fn (Builder $q) => $q->where('confirmacao', Confirmacao::Confirmado),
                'escala as pendentes' => fn (Builder $q) => $q->where('confirmacao', Confirmacao::Pendente),
            ])
            ->when($aba === 'anteriores', fn (Builder $q) => $q->anteriores(), fn (Builder $q) => $q->proximos())
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Evento $e) => [
                ...self::dados($e),
                'musicas' => $e->setlist_count,
                'escalados' => $e->escala_count,
                'confirmados' => $e->confirmados,
                'pendentes' => $e->pendentes,
            ]);

        return Inertia::render('eventos/index', [
            'eventos' => $eventos,
            'aba' => $aba,
            'podeGerenciar' => $request->user()->can('create', Evento::class),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Evento::class);

        $tipo = TipoEvento::tryFrom((string) $request->query('tipo')) ?? TipoEvento::Celebracao;
        // Sugere local, horários e traje do último evento do mesmo tipo.
        $ultimo = Evento::where('tipo', $tipo)->orderByDesc('data')->first();

        return Inertia::render('eventos/form', [
            'sugestao' => [
                'tipo' => $tipo->value,
                'titulo' => '',
                'data' => '',
                'hora_inicio' => Ensaio::hora($ultimo?->hora_inicio) ?? '',
                'horario_chegada' => Ensaio::hora($ultimo?->horario_chegada),
                'local' => $ultimo?->local,
                'traje' => $ultimo?->traje,
                'ocasiao_id' => null,
                'observacoes' => null,
            ],
            ...$this->opcoes(),
        ]);
    }

    public function store(EventoRequest $request): RedirectResponse
    {
        $evento = Evento::create($request->validated());

        return to_route('eventos.show', $evento)->with('sucesso', 'Evento cadastrado. Agora monte o setlist e a escala.');
    }

    public function show(Request $request, Evento $evento): Response
    {
        Gate::authorize('view', $evento);

        $user = $request->user();
        $podeEditar = $user->can('update', $evento);
        $podeEscala = $user->can('escala', $evento);
        $evento->load(['ocasiao:id,nome', 'setlist.obra.solistas.coralista:id,nome', 'escala.coralista.subnaipe:id,nome']);

        return Inertia::render('eventos/show', [
            'evento' => [
                ...self::dados($evento),
                'observacoes' => $evento->observacoes,
                'tem_palco' => $evento->temPalco(),
                'posicionados' => $evento->posicoes()->count(),
                'aceita_chamada' => $evento->aceitaChamada(),
                'chamada_registrada' => $evento->presencas()->count(),
                'chamada_presentes' => $evento->presencas()->whereIn('status', StatusPresenca::valoresDePresenca())->count(),
            ],
            'setlist' => $evento->setlist->map(fn (EventoObra $item) => [
                'obra_id' => $item->obra_id,
                'titulo' => $item->obra->titulo,
                'autoria' => $item->obra->autoria(),
                'status' => $item->obra->status->value,
                'status_label' => $item->obra->status->label(),
                'observacao' => $item->observacao,
                'solistas' => self::solistas($item->obra),
            ]),
            'escala' => $evento->escala
                ->map(fn (EventoEscala $e) => [
                    'coralista_id' => $e->coralista_id,
                    'nome' => $e->coralista->nome,
                    'naipe_id' => $e->coralista->naipe_id,
                    'subnaipe' => $e->coralista->subnaipe?->nome,
                    'confirmacao' => $e->confirmacao->value,
                    // Para perguntar no WhatsApp: só com consentimento e para quem pode falar com a pessoa.
                    'whatsapp' => $e->coralista->aceitaWhatsapp() && $user->can('contatar', $e->coralista)
                        ? $e->coralista->telefone : null,
                ])
                ->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
            'naipes' => Naipe::orderBy('ordem')->get(['id', 'nome', 'sigla']),
            'confirmacoes' => Confirmacao::opcoes(),
            // Obras que podem entrar no setlist (as arquivadas ficam de fora).
            'obras' => $podeEscala
                ? Obra::where('status', '!=', StatusObra::Arquivada)->orderBy('titulo')->get()
                    ->map(fn (Obra $o) => ['id' => $o->id, 'titulo' => $o->titulo, 'autoria' => $o->autoria()])
                : [],
            'podeEditar' => $podeEditar,
            'podeEscala' => $podeEscala,
            'podePalco' => $user->can('palco', $evento),
            'podeConfirmar' => $user->can('confirmar', $evento),
            'podeFazerChamada' => $user->can('chamada', $evento),
            'podeExcluir' => $user->can('delete', $evento),
            // Null = confirma todos os naipes; senão, só o naipe liderado.
            'naipeConfirmavel' => $user->restritoAoNaipe() ? $user->naipeRestrito() : null,
            'podeEnviarWhatsapp' => $user->can('enviar', GrupoWhatsapp::class),
        ]);
    }

    public function edit(Evento $evento): Response
    {
        Gate::authorize('update', $evento);

        return Inertia::render('eventos/form', [
            'evento' => [...self::dados($evento), 'observacoes' => $evento->observacoes],
            ...$this->opcoes(),
        ]);
    }

    public function update(EventoRequest $request, Evento $evento): RedirectResponse
    {
        $evento->update($request->validated());

        return to_route('eventos.show', $evento)->with('sucesso', 'Evento atualizado.');
    }

    public function destroy(Evento $evento): RedirectResponse
    {
        Gate::authorize('delete', $evento);

        $evento->delete();

        return to_route('eventos.index')->with('sucesso', 'Evento excluído.');
    }

    /** @return array<string, mixed> */
    public static function dados(Evento $evento): array
    {
        return [
            'id' => $evento->id,
            'tipo' => $evento->tipo->value,
            'tipo_label' => $evento->tipo->label(),
            'titulo' => $evento->titulo,
            'data' => $evento->data->toDateString(),
            'hora_inicio' => Ensaio::hora($evento->hora_inicio),
            'horario_chegada' => Ensaio::hora($evento->horario_chegada),
            'local' => $evento->local,
            'traje' => $evento->traje,
            'ocasiao_id' => $evento->ocasiao_id,
            'ocasiao' => $evento->ocasiao?->nome,
        ];
    }

    /** @return array<string, mixed> */
    private function opcoes(): array
    {
        return [
            'tipos' => TipoEvento::opcoes(),
            'ocasioes' => Ocasiao::orderBy('ordem')->get(['id', 'nome'])
                ->map(fn (Ocasiao $o) => ['value' => $o->id, 'label' => $o->nome]),
        ];
    }

    /**
     * Solistas da obra para mostrar no evento: "Maria Souza (estrofe 2)".
     *
     * @return list<string>
     */
    public static function solistas(Obra $obra): array
    {
        return $obra->solistas
            ->map(fn (ObraSolista $s) => $s->coralista->nome.($s->observacao ? " ({$s->observacao})" : ''))
            ->all();
    }
}
