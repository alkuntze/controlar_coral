<?php

namespace App\Http\Controllers;

use App\Enums\Canal;
use App\Models\Envio;
use App\Models\GrupoWhatsapp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mensagem pronta para um grupo do WhatsApp (sem API oficial):
 * o navegador copia o texto e abre o grupo; aqui só registramos o envio.
 */
class WhatsappController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('enviar', GrupoWhatsapp::class);

        return Inertia::render('whatsapp/index', [
            // Mensagem já montada por outra tela (ex.: links dos kits de uma obra).
            'textoInicial' => mb_substr((string) $request->query('texto', ''), 0, 5000),
            // De onde veio a mensagem (ex.: "aviso:3"), para o histórico do aviso ou do evento.
            'referencia' => $this->referencia((string) $request->query('ref', '')) ? $request->query('ref') : null,
            'grupos' => GrupoWhatsapp::ativos()->orderBy('nome')->get(['id', 'nome', 'descricao', 'link_convite']),
            'envios' => Envio::query()
                ->with(['grupo:id,nome', 'user:id,name'])
                ->where('canal', Canal::Whatsapp)
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn (Envio $e) => [
                    'id' => $e->id,
                    'grupo' => $e->grupo?->nome,
                    'texto' => $e->texto,
                    'por' => $e->user?->name,
                    'em' => $e->created_at->format('d/m/Y H:i'),
                ]),
        ]);
    }

    public function registrar(Request $request): RedirectResponse
    {
        Gate::authorize('enviar', GrupoWhatsapp::class);

        $dados = $request->validate([
            'grupo_whatsapp_id' => ['required', Rule::exists('grupos_whatsapp', 'id')->where('ativo', true)],
            'texto' => ['required', 'string', 'max:5000'],
            'referencia' => ['nullable', 'string', 'max:40'],
        ], ['grupo_whatsapp_id.required' => 'Escolha o grupo.'], ['grupo_whatsapp_id' => 'grupo', 'texto' => 'mensagem']);

        $envio = new Envio([
            ...collect($dados)->except('referencia')->all(),
            'canal' => Canal::Whatsapp,
            'user_id' => $request->user()->id,
        ]);

        $origem = $this->referencia((string) ($dados['referencia'] ?? ''));

        if ($origem && $request->user()->can('view', $origem)) {
            $envio->enviavel()->associate($origem);
        }

        $envio->save();

        return back()->with('sucesso', "Mensagem copiada. Cole no grupo {$envio->grupo->nome} e envie.");
    }

    /** "aviso:3" ou "evento:5" → o registro, se existir. */
    private function referencia(string $ref): ?Model
    {
        if (! preg_match('/^(aviso|evento):(\d+)$/', $ref, $m)) {
            return null;
        }

        $classe = Relation::getMorphedModel($m[1]);

        return $classe ? $classe::find((int) $m[2]) : null;
    }
}
