<?php

namespace App\Http\Controllers;

use App\Models\Coralista;
use App\Models\Obra;
use App\Support\Auditoria\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Solistas da obra: a tela manda a lista inteira, na ordem, a cada mudança (como o setlist). */
class ObraSolistaController extends Controller
{
    public function update(Request $request, Obra $obra): RedirectResponse
    {
        Gate::authorize('update', $obra);

        $dados = $request->validate([
            'itens' => ['present', 'array', 'max:30'],
            'itens.*.coralista_id' => ['required', 'integer', 'distinct'],
            'itens.*.observacao' => ['nullable', 'string', 'max:120'],
        ]);

        $ids = collect($dados['itens'])->pluck('coralista_id')->map(fn ($id) => (int) $id);
        $atuais = $obra->solistas()->pluck('coralista_id');

        // Entra quem é solista; quem já estava na obra e deixou de ser pode continuar.
        $validos = Coralista::query()
            ->naoAnonimizados()
            ->whereIn('id', $ids)
            ->where(fn ($q) => $q->where('solista', true)->orWhereIn('id', $atuais))
            ->pluck('id');

        if ($ids->diff($validos)->isNotEmpty()) {
            throw ValidationException::withMessages(['itens' => 'Só coralistas marcados como solistas entram na obra.']);
        }

        $antes = $obra->solistasTexto();

        DB::transaction(function () use ($obra, $dados) {
            $obra->solistas()->delete();

            foreach (array_values($dados['itens']) as $i => $item) {
                $obra->solistas()->create([
                    'coralista_id' => $item['coralista_id'],
                    'observacao' => filled($item['observacao'] ?? null) ? trim($item['observacao']) : null,
                    'ordem' => $i + 1,
                ]);
            }
        });

        Auditoria::complementar($obra, ['Solistas' => $antes], ['Solistas' => $obra->solistasTexto()], 'Solistas');

        return back()->with('sucesso', 'Solistas salvos.');
    }
}
