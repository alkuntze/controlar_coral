<?php

namespace App\Http\Controllers;

use App\Models\Coralista;
use App\Models\CoralistaNaipe;
use App\Models\Naipe;
use App\Models\Subnaipe;
use Illuminate\Http\RedirectResponse;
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

        $naipes = Naipe::with('subnaipes')
            ->withCount(['coralistas' => fn ($q) => $q->ativos()])
            ->orderBy('ordem')
            ->get()
            ->map(fn (Naipe $n) => [
                'id' => $n->id,
                'nome' => $n->nome,
                'sigla' => $n->sigla,
                'ativos' => $n->coralistas_count,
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

    public function storeSubnaipe(Naipe $naipe): RedirectResponse
    {
        Gate::authorize('update', Naipe::class);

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
