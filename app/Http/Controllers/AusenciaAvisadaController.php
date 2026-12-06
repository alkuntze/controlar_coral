<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoCoralista;
use App\Enums\StatusPresenca;
use App\Models\AusenciaAvisada;
use App\Models\Coralista;
use App\Models\Presenca;
use App\Support\Auditoria\Auditoria;
use App\Support\CoralAtual;
use App\Support\Paginacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AusenciaAvisadaController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AusenciaAvisada::class);

        $user = $request->user();
        $doNaipe = fn (Builder $q) => $q->where('naipe_id', $user->naipeRestrito());
        $anteriores = $request->query('aba') === 'anteriores';

        $ausencias = AusenciaAvisada::query()
            ->with(['coralista.naipe:id,sigla', 'user:id,name'])
            ->when($user->restritoAoNaipe(), fn ($q) => $q->whereHas('coralista', $doNaipe))
            ->when(
                $anteriores,
                fn ($q) => $q->whereDate('data_fim', '<', today())->orderByDesc('data_inicio'),
                fn ($q) => $q->whereDate('data_fim', '>=', today())->orderBy('data_inicio'),
            )
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (AusenciaAvisada $a) => [
                'id' => $a->id,
                'coralista' => $a->coralista->nome,
                'naipe' => $a->coralista->naipe->sigla,
                'data_inicio' => $a->data_inicio->toDateString(),
                'data_fim' => $a->data_fim->toDateString(),
                'motivo' => $a->motivo,
                'por' => $a->user?->name,
            ]);

        return Inertia::render('ausencias/index', [
            'ausencias' => $ausencias,
            'aba' => $anteriores ? 'anteriores' : 'proximas',
            'coralistas' => Coralista::query()
                ->naoAnonimizados()
                ->where('situacao', '!=', SituacaoCoralista::Desligado)
                ->when($user->restritoAoNaipe(), $doNaipe)
                ->orderBy('nome')
                ->get(['id', 'nome'])
                ->map(fn (Coralista $c) => ['value' => $c->id, 'label' => $c->nome]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', AusenciaAvisada::class);

        $user = $request->user();
        $coralistaExiste = CoralAtual::existe('coralistas')->whereNull('anonimizado_em');

        if ($user->restritoAoNaipe()) {
            $coralistaExiste->where('naipe_id', $user->naipeRestrito());
        }

        $dados = $request->validate([
            'coralista_id' => ['required', $coralistaExiste],
            'data_inicio' => ['required', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ], attributes: ['coralista_id' => 'coralista', 'data_inicio' => 'data inicial', 'data_fim' => 'data final']);

        $ausencia = AusenciaAvisada::create([
            ...$dados,
            'data_fim' => $dados['data_fim'] ?? $dados['data_inicio'],
            'user_id' => $user->id,
        ]);

        // Avisou depois da chamada: a falta já lançada no período vira justificada.
        $ajustadas = Presenca::query()
            ->where('coralista_id', $ausencia->coralista_id)
            ->where('status', StatusPresenca::Falta)
            ->whereHas('ensaio', fn ($q) => $q
                ->whereDate('data', '>=', $ausencia->data_inicio)
                ->whereDate('data', '<=', $ausencia->data_fim))
            ->update(['status' => StatusPresenca::FaltaJustificada]);

        if ($ajustadas > 0) {
            Auditoria::complementar($ausencia, [], ['Faltas que passaram a justificadas' => $ajustadas]);
        }

        $mensagem = 'Ausência registrada.'.($ajustadas > 0 ? " {$ajustadas} falta(s) já lançada(s) passaram a justificada(s)." : '');

        return back()->with('sucesso', $mensagem);
    }

    public function destroy(AusenciaAvisada $ausencia): RedirectResponse
    {
        Gate::authorize('delete', $ausencia);

        $ausencia->delete();

        return back()->with('sucesso', 'Ausência removida.');
    }
}
