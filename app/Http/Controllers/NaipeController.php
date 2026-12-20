<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Models\CoralistaNaipe;
use App\Models\Naipe;
use App\Models\Subnaipe;
use App\Support\CoralAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Os 4 naipes são fixos; o regente ajusta os subnaipes (S1, S2...). */
class NaipeController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Naipe::class);

        // "A definir" não tem líder nem subnaipes: a lista de quem está nele fica em Testes de voz.
        $naipes = Naipe::definitivos()->with(['subnaipes', 'lider:id,nome', 'coralistas' => fn ($q) => $q
            ->naoAnonimizados()
            ->where('situacao', '!=', SituacaoCoralista::Desligado)
            ->orderBy('nome')
            ->select('id', 'nome', 'naipe_id')])
            ->withCount(['coralistas' => fn ($q) => $q->ativos()])
            ->orderBy('ordem')
            ->get()
            ->map(fn (Naipe $n) => [
                'id' => $n->id,
                'nome' => $n->nome,
                'sigla' => $n->sigla,
                'ativos' => $n->coralistas_count,
                'lider' => $n->lider ? ['id' => $n->lider->id, 'nome' => $n->lider->nome] : null,
                'candidatos' => $n->coralistas->map(fn (Coralista $c) => ['value' => $c->id, 'label' => $c->nome]),
                'subnaipes' => $n->subnaipes->map(fn (Subnaipe $s) => [
                    'id' => $s->id,
                    'nome' => $s->nome,
                    'ativos' => Coralista::ativos()->where('subnaipe_id', $s->id)->count(),
                ]),
            ]);

        return Inertia::render('naipes/index', [
            'naipes' => $naipes,
            'podeEditar' => request()->user()->can('update', Naipe::class),
        ]);
    }

    /** Define (ou tira) o líder do naipe: um coralista do próprio naipe. */
    public function definirLider(Request $request, Naipe $naipe): RedirectResponse
    {
        Gate::authorize('update', Naipe::class);
        abort_if($naipe->provisorio, 404);

        $dados = $request->validate([
            'coralista_id' => ['nullable', 'integer', CoralAtual::existe('coralistas')
                ->where('naipe_id', $naipe->id)
                ->whereNull('anonimizado_em')
                ->whereNot('situacao', SituacaoCoralista::Desligado->value)],
        ], ['coralista_id.exists' => 'O líder precisa ser um coralista deste naipe.']);

        $naipe->lider_coralista_id = $dados['coralista_id'] ?? null;
        $naipe->save();

        $lider = $naipe->lider()->value('nome');

        return back()->with('sucesso', $lider ? "{$lider} agora lidera o naipe {$naipe->nome}." : "O naipe {$naipe->nome} ficou sem líder.");
    }

    public function storeSubnaipe(Naipe $naipe): RedirectResponse
    {
        Gate::authorize('update', Naipe::class);
        abort_if($naipe->provisorio, 404);

        $dados = request()->validate([
            'nome' => ['required', 'string', 'max:20', Rule::unique('subnaipes')->where('naipe_id', $naipe->id)],
        ], ['nome.unique' => 'Já existe um subnaipe com este nome neste naipe.']);

        $naipe->subnaipes()->create([...$dados, 'ordem' => $naipe->subnaipes()->max('ordem') + 1]);

        return back()->with('sucesso', "Subnaipe {$dados['nome']} criado.");
    }

    public function destroySubnaipe(Subnaipe $subnaipe): RedirectResponse
    {
        Gate::authorize('update', Naipe::class);

        $emUso = Coralista::where('subnaipe_id', $subnaipe->id)->exists()
            || CoralistaNaipe::where('subnaipe_id', $subnaipe->id)->exists();

        if ($emUso) {
            return back()->with('erro', "O subnaipe {$subnaipe->nome} tem coralistas ou histórico ligados e não pode ser removido.");
        }

        $subnaipe->delete();

        return back()->with('sucesso', "Subnaipe {$subnaipe->nome} removido.");
    }
}
