<?php

namespace App\Http\Controllers;

use App\Models\Coral;
use App\Models\Obra;
use App\Models\ObraArquivo;
use App\Support\CoralAtual;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Link público de partitura/kit (/k/{token}), mandado no WhatsApp para quem não faz login.
 * Trocar o token (botão "Gerar link novo") invalida o link antigo.
 */
class KitPublicoController extends Controller
{
    public function show(string $token): Response
    {
        $arquivo = $this->buscar($token);

        return Inertia::render('kit', [
            'coral' => CoralAtual::coral()?->nome,
            'obra' => [
                'titulo' => $arquivo->obra->titulo,
                'compositor' => $arquivo->obra->compositor,
            ],
            'arquivo' => [
                'titulo' => $arquivo->titulo,
                'tipo' => $arquivo->tipo->value,
                'destino' => $arquivo->destino(),
                'audio' => $arquivo->ehAudio(),
                'pdf' => $arquivo->mime === 'application/pdf',
                'tamanho' => $arquivo->tamanho,
                'url' => route('kit.arquivo', $token),
                'download' => route('kit.arquivo', ['token' => $token, 'baixar' => 1]),
            ],
        ]);
    }

    public function arquivo(Request $request, string $token): BinaryFileResponse
    {
        return ObraArquivoController::responder($this->buscar($token), $request->boolean('baixar'));
    }

    /** Quem abre o link não tem login nem coral: o coral vem da obra do arquivo. */
    private function buscar(string $token): ObraArquivo
    {
        $arquivo = ObraArquivo::withoutGlobalScope('coral')->where('token_publico', $token)->firstOrFail();
        $obra = Obra::withoutGlobalScope('coral')->findOrFail($arquivo->obra_id);

        CoralAtual::definir(Coral::findOrFail($obra->coral_id));

        return $arquivo->load(['obra', 'naipe', 'subnaipe']);
    }
}
