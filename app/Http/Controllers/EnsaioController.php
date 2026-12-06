<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoCoralista;
use App\Enums\StatusPresenca;
use App\Http\Requests\Ensaios\EnsaioRequest;
use App\Models\AusenciaAvisada;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Models\Presenca;
use App\Support\Auditoria\Auditoria;
use App\Support\Paginacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EnsaioController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Ensaio::class);

        $aba = $request->query('aba') === 'anteriores' ? 'anteriores' : 'proximos';

        $ensaios = Ensaio::query()
            ->withCount('presencas')
            ->when($aba === 'anteriores', fn (Builder $q) => $q->anteriores(), fn (Builder $q) => $q->proximos())
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Ensaio $e) => [
                ...$this->dados($e),
                'chamada' => $e->presencas_count,
            ]);

        return Inertia::render('ensaios/index', [
            'ensaios' => $ensaios,
            'aba' => $aba,
            'podeGerenciar' => $request->user()->can('create', Ensaio::class),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Ensaio::class);

        // Sem recorrência: sugere horário e local do último ensaio e a data uma semana depois dele.
        $ultimo = Ensaio::validos()->orderByDesc('data')->first();
        $data = $ultimo ? $ultimo->data->copy()->addWeek() : today();

        return Inertia::render('ensaios/form', [
            'sugestao' => [
                'data' => $data->max(today())->toDateString(),
                'hora_inicio' => Ensaio::hora($ultimo?->hora_inicio) ?? '19:30',
                'hora_fim' => Ensaio::hora($ultimo?->hora_fim),
                'local' => $ultimo?->local,
            ],
        ]);
    }

    public function store(EnsaioRequest $request): RedirectResponse
    {
        $ensaio = Ensaio::create($request->validated());

        return to_route('ensaios.index')->with('sucesso', "Ensaio de {$ensaio->data->format('d/m/Y')} cadastrado.");
    }

    public function show(Request $request, Ensaio $ensaio): Response
    {
        Gate::authorize('view', $ensaio);

        $user = $request->user();
        $naipeDoChefe = $user->restritoAoNaipe() ? $user->naipeRestrito() : null;
        $chamada = $ensaio->presencas()->get()->keyBy('coralista_id');

        // Lista da chamada: coralistas ativos, mais quem já tem registro neste ensaio (ex.: afastado depois).
        $coralistas = Coralista::query()
            ->with('subnaipe:id,nome')
            ->naoAnonimizados()
            ->where(fn (Builder $q) => $q
                ->where('situacao', SituacaoCoralista::Ativo)
                ->orWhereIn('id', $chamada->keys()))
            ->orderBy('nome')
            ->get()
            ->map(fn (Coralista $c) => [
                'id' => $c->id,
                'nome' => $c->nome,
                'miniatura' => $c->miniaturaUrl(),
                // Quem já tem chamada aparece no naipe em que estava naquele dia.
                'naipe_id' => $chamada->get($c->id)?->naipe_id ?? $c->naipe_id,
                'subnaipe' => $c->subnaipe?->nome,
            ])
            ->when($naipeDoChefe, fn ($lista) => $lista->where('naipe_id', $naipeDoChefe))
            ->values();

        $ausencias = AusenciaAvisada::query()
            ->cobrindo($ensaio->data)
            ->whereIn('coralista_id', $coralistas->pluck('id'))
            ->get()
            ->mapWithKeys(fn (AusenciaAvisada $a) => [$a->coralista_id => $a->motivo ?: 'Ausência avisada']);

        return Inertia::render('ensaios/show', [
            'ensaio' => [
                ...$this->dados($ensaio),
                'observacoes' => $ensaio->observacoes,
                'aceita_chamada' => $ensaio->aceitaChamada(),
            ],
            'naipes' => Naipe::orderBy('ordem')
                ->when($naipeDoChefe, fn ($q, $id) => $q->whereKey($id))
                ->get(['id', 'nome', 'sigla']),
            'coralistas' => $coralistas,
            'chamada' => $chamada->map(fn (Presenca $p) => $p->status->value),
            'ausencias' => $ausencias,
            'status' => StatusPresenca::opcoes(),
            'podeEditar' => $user->can('update', $ensaio),
            'podeExcluir' => $user->can('delete', $ensaio),
            'podeFazerChamada' => $user->can('chamada', $ensaio),
            'podeEnviarWhatsapp' => $user->can('enviar', GrupoWhatsapp::class),
        ]);
    }

    public function edit(Ensaio $ensaio): Response
    {
        Gate::authorize('update', $ensaio);

        return Inertia::render('ensaios/form', [
            'ensaio' => [...$this->dados($ensaio), 'observacoes' => $ensaio->observacoes],
        ]);
    }

    public function update(EnsaioRequest $request, Ensaio $ensaio): RedirectResponse
    {
        $ensaio->update($request->validated());

        return to_route('ensaios.show', $ensaio)->with('sucesso', 'Ensaio atualizado.');
    }

    public function destroy(Ensaio $ensaio): RedirectResponse
    {
        Gate::authorize('update', $ensaio);

        if ($ensaio->presencas()->exists()) {
            return back()->with('erro', 'Este ensaio já tem chamada. Cancele em vez de excluir.');
        }

        $ensaio->delete();

        return to_route('ensaios.index')->with('sucesso', 'Ensaio excluído.');
    }

    /** Cancela ou reativa. Ensaio cancelado não entra no % de presença. */
    public function cancelar(Ensaio $ensaio): RedirectResponse
    {
        Gate::authorize('update', $ensaio);

        $ensaio->cancelado = ! $ensaio->cancelado;
        $ensaio->save();

        return back()->with('sucesso', $ensaio->cancelado ? 'Ensaio cancelado.' : 'Ensaio reativado.');
    }

    public function salvarChamada(Request $request, Ensaio $ensaio): RedirectResponse
    {
        Gate::authorize('chamada', $ensaio);

        if (! $ensaio->aceitaChamada()) {
            return back()->with('erro', $ensaio->cancelado
                ? 'Ensaio cancelado não tem chamada.'
                : 'A chamada só pode ser feita a partir do dia do ensaio.');
        }

        $dados = $request->validate([
            'presencas' => ['required', 'array'],
            'presencas.*.coralista_id' => ['required', 'integer', 'distinct'],
            'presencas.*.status' => ['nullable', Rule::enum(StatusPresenca::class)],
        ]);

        $user = $request->user();
        $linhas = collect($dados['presencas']);
        $existentes = $ensaio->presencas()->get()->keyBy('coralista_id');
        $coralistas = Coralista::query()
            ->naoAnonimizados()
            ->whereIn('id', $linhas->pluck('coralista_id'))
            ->get()
            ->keyBy('id');

        // Chefe de naipe só marca o próprio naipe (o do dia da chamada, se já houver registro).
        $permitido = fn (Coralista $c) => ! $user->restritoAoNaipe()
            || ($existentes->get($c->id)?->naipe_id ?? $c->naipe_id) === $user->naipeRestrito();

        abort_if($coralistas->count() !== $linhas->count() || $coralistas->contains(fn ($c) => ! $permitido($c)), 403);

        $antes = $existentes->mapWithKeys(fn (Presenca $p) => [$p->coralista_id => $p->status->label()]);

        Auditoria::semRegistro(fn () => DB::transaction(function () use ($linhas, $ensaio, $existentes, $coralistas, $user) {
            foreach ($linhas as $linha) {
                $id = (int) $linha['coralista_id'];
                $existente = $existentes->get($id);

                if (empty($linha['status'])) {
                    $existente?->delete();

                    continue;
                }

                Presenca::updateOrCreate(
                    ['ensaio_id' => $ensaio->id, 'coralista_id' => $id],
                    [
                        'status' => $linha['status'],
                        'naipe_id' => $existente?->naipe_id ?? $coralistas[$id]->naipe_id,
                        'user_id' => $user->id,
                    ],
                );
            }
        }));

        // Um registro por chamada, só com quem mudou: "Maria Silva" → Falta / Presente.
        $depois = $ensaio->presencas()->get()->mapWithKeys(fn (Presenca $p) => [$p->coralista_id => $p->status->label()]);
        $nomes = Coralista::whereIn('id', $antes->keys()->merge($depois->keys()))->pluck('nome', 'id');
        $mudou = $antes->keys()->merge($depois->keys())->unique()->filter(fn ($id) => $antes->get($id) !== $depois->get($id));

        Auditoria::complementar(
            $ensaio,
            $mudou->mapWithKeys(fn ($id) => [$nomes[$id] ?? "#{$id}" => $antes->get($id)])->all(),
            $mudou->mapWithKeys(fn ($id) => [$nomes[$id] ?? "#{$id}" => $depois->get($id)])->all(),
            'Chamada',
        );

        return back()->with('sucesso', 'Chamada salva.');
    }

    /** @return array<string, mixed> */
    private function dados(Ensaio $ensaio): array
    {
        return [
            'id' => $ensaio->id,
            'data' => $ensaio->data->toDateString(),
            'hora_inicio' => Ensaio::hora($ensaio->hora_inicio),
            'hora_fim' => Ensaio::hora($ensaio->hora_fim),
            'local' => $ensaio->local,
            'cancelado' => $ensaio->cancelado,
        ];
    }
}
