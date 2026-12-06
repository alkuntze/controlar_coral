<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAtividade;
use App\Enums\Canal;
use App\Http\Requests\Avisos\AvisoRequest;
use App\Jobs\EnviarAvisoPorEmail;
use App\Models\Aviso;
use App\Models\Envio;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Support\Auditoria\Auditoria;
use App\Support\Paginacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Avisos para todo o coral ou por naipe, com histórico, e-mail e mensagem pronta para o WhatsApp. */
class AvisoController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Aviso::class);

        $user = $request->user();
        $naipeDoChefe = $user->restritoAoNaipe() ? $user->naipeRestrito() : null;
        $busca = trim((string) $request->query('busca', ''));

        $avisos = Aviso::query()
            ->with(['naipes:id,sigla', 'autor:id,name'])
            ->when($naipeDoChefe, fn (Builder $q, int $id) => $q->visiveisParaNaipe($id))
            ->when($busca !== '', fn (Builder $q) => $q->where(fn (Builder $b) => $b
                ->whereLike('titulo', "%{$busca}%")
                ->orWhereLike('corpo', "%{$busca}%")))
            ->latest()
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Aviso $a) => [
                'id' => $a->id,
                'titulo' => $a->titulo,
                'resumo' => str($a->corpo)->squish()->limit(140)->value(),
                'publico' => $this->publico($a),
                'por' => $a->autor?->name,
                'em' => $a->created_at->format('d/m/Y H:i'),
                'email_enviado' => $a->email_enviado_em !== null,
            ]);

        return Inertia::render('avisos/index', [
            'avisos' => $avisos,
            'busca' => $busca,
            'podeCriar' => $user->can('create', Aviso::class),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Aviso::class);

        return Inertia::render('avisos/form', $this->opcoes($request));
    }

    public function store(AvisoRequest $request): RedirectResponse
    {
        $aviso = DB::transaction(function () use ($request) {
            $aviso = Aviso::create([
                ...$request->safe()->only(['titulo', 'corpo', 'para_todos']),
                'user_id' => $request->user()->id,
            ]);
            $aviso->naipes()->sync($aviso->para_todos ? [] : $request->validated('naipes'));
            Auditoria::complementar($aviso, [], ['Naipes' => $aviso->naipes()->orderBy('ordem')->pluck('nome')->all()]);

            return $aviso;
        });

        return to_route('avisos.show', $aviso)->with('sucesso', 'Aviso salvo. Agora envie por e-mail ou pelo WhatsApp.');
    }

    public function show(Request $request, Aviso $aviso): Response
    {
        Gate::authorize('view', $aviso);

        $user = $request->user();
        $aviso->load(['naipes:id,nome,sigla', 'autor:id,name']);

        return Inertia::render('avisos/show', [
            'aviso' => [
                'id' => $aviso->id,
                'titulo' => $aviso->titulo,
                'corpo' => $aviso->corpo,
                'publico' => $this->publico($aviso),
                'por' => $aviso->autor?->name,
                'em' => $aviso->created_at->format('d/m/Y H:i'),
                'email_enviado_em' => $aviso->email_enviado_em?->format('d/m/Y H:i'),
            ],
            'email' => [
                'destinatarios' => $aviso->destinatariosEmail()->count(),
                'publico' => $aviso->publico()->count(),
            ],
            'envios' => $aviso->envios()
                ->with(['grupo:id,nome', 'user:id,name'])
                ->latest()
                ->get()
                ->map(fn (Envio $e) => [
                    'id' => $e->id,
                    'canal' => $e->canal->value,
                    'grupo' => $e->grupo?->nome,
                    'por' => $e->user?->name,
                    'em' => $e->created_at->format('d/m/Y H:i'),
                ]),
            'podeEditar' => $user->can('update', $aviso),
            'podeEnviarEmail' => $user->can('enviarEmail', $aviso),
            'podeEnviarWhatsapp' => $user->can('enviar', GrupoWhatsapp::class),
        ]);
    }

    public function edit(Request $request, Aviso $aviso): Response
    {
        Gate::authorize('update', $aviso);

        $aviso->load('naipes:id');

        return Inertia::render('avisos/form', [
            'aviso' => [
                'id' => $aviso->id,
                'titulo' => $aviso->titulo,
                'corpo' => $aviso->corpo,
                'para_todos' => $aviso->para_todos,
                'naipes' => $aviso->naipes->pluck('id'),
                'email_enviado' => $aviso->email_enviado_em !== null,
            ],
            ...$this->opcoes($request),
        ]);
    }

    public function update(AvisoRequest $request, Aviso $aviso): RedirectResponse
    {
        DB::transaction(function () use ($request, $aviso) {
            $antes = $aviso->naipes()->orderBy('ordem')->pluck('nome')->all();
            $aviso->update($request->safe()->only(['titulo', 'corpo', 'para_todos']));
            $aviso->naipes()->sync($aviso->para_todos ? [] : $request->validated('naipes'));
            Auditoria::complementar($aviso, ['Naipes' => $antes], ['Naipes' => $aviso->naipes()->orderBy('ordem')->pluck('nome')->all()]);
        });

        return to_route('avisos.show', $aviso)->with('sucesso', 'Aviso atualizado.');
    }

    public function destroy(Aviso $aviso): RedirectResponse
    {
        Gate::authorize('delete', $aviso);

        DB::transaction(function () use ($aviso) {
            // O registro de envio fica, sem o vínculo: o texto mandado continua no histórico do WhatsApp.
            $aviso->envios()->update(['enviavel_type' => null, 'enviavel_id' => null]);
            $aviso->delete();
        });

        return to_route('avisos.index')->with('sucesso', 'Aviso excluído.');
    }

    public function enviarEmail(Request $request, Aviso $aviso): RedirectResponse
    {
        Gate::authorize('enviarEmail', $aviso);

        $aviso->load('naipes');
        $total = $aviso->destinatariosEmail()->count();

        if ($total === 0) {
            return back()->with('erro', 'Nenhum coralista desse público tem e-mail cadastrado com consentimento.');
        }

        Auditoria::semRegistro(fn () => DB::transaction(function () use ($aviso, $request) {
            $aviso->forceFill(['email_enviado_em' => now()])->save();
            $aviso->envios()->create([
                'canal' => Canal::Email,
                'texto' => "{$aviso->titulo}\n\n{$aviso->corpo}",
                'user_id' => $request->user()->id,
            ]);
        }));

        Auditoria::registrar(AcaoAtividade::EnviouEmail, $aviso, detalhes: [
            'Público' => $this->publico($aviso),
            'Destinatários' => $total,
            'Texto' => "{$aviso->titulo}\n\n{$aviso->corpo}",
        ]);

        EnviarAvisoPorEmail::dispatchAfterResponse($aviso);

        return back()->with('sucesso', "Enviando o aviso por e-mail para {$total} coralista(s).");
    }

    private function publico(Aviso $aviso): string
    {
        return $aviso->para_todos ? 'Todos' : $aviso->naipes->pluck('sigla')->join(', ');
    }

    /** @return array<string, mixed> */
    private function opcoes(Request $request): array
    {
        $user = $request->user();

        return [
            'naipes' => Naipe::orderBy('ordem')->get(['id', 'nome', 'sigla']),
            // O líder de naipe só escreve para o próprio naipe.
            'naipeFixo' => $user->restritoAoNaipe() ? $user->naipeRestrito() : null,
        ];
    }
}
