<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Setlist do evento: a tela manda a lista inteira, na ordem, a cada mudança. */
class EventoSetlistController extends Controller
{
    public function update(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('update', $evento);

        $dados = $request->validate([
            'itens' => ['present', 'array', 'max:60'],
            'itens.*.obra_id' => ['required', 'integer', Rule::exists('obras', 'id')],
            'itens.*.observacao' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($evento, $dados) {
            $evento->setlist()->delete();

            foreach (array_values($dados['itens']) as $i => $item) {
                $evento->setlist()->create([
                    'obra_id' => $item['obra_id'],
                    'ordem' => $i + 1,
                    'observacao' => $item['observacao'] ?? null,
                ]);
            }
        });

        return back()->with('sucesso', 'Setlist salvo.');
    }
}
