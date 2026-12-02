<?php

namespace App\Http\Controllers;

use App\Models\ObraArquivo;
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
            'coral' => config('app.name'),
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

    private function buscar(string $token): ObraArquivo
    {
        return ObraArquivo::with(['obra', 'naipe', 'subnaipe'])->where('token_publico', $token)->firstOrFail();
    }
}
