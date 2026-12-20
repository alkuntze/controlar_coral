<?php

namespace App\Http\Controllers;

use App\Enums\TipoArquivo;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\ObraArquivo;
use App\Models\Subnaipe;
use App\Support\CoralAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Partituras e kits de áudio de uma obra. */
class ObraArquivoController extends Controller
{
    /** Limite por arquivo, em KB (o nginx aceita até 20 MB). */
    public const LIMITE_KB = 20 * 1024;

    public function store(Request $request, Obra $obra): RedirectResponse
    {
        Gate::authorize('update', $obra);

        $tipo = TipoArquivo::tryFrom((string) $request->input('tipo')) ?? TipoArquivo::Partitura;

        $dados = $request->validate([
            'tipo' => ['required', Rule::enum(TipoArquivo::class)],
            'naipe_id' => ['nullable', CoralAtual::existe('naipes')->where('provisorio', '0')],
            'subnaipe_id' => ['nullable', Rule::exists('subnaipes', 'id')->where('naipe_id', $request->input('naipe_id'))],
            'titulo' => ['nullable', 'string', 'max:120'],
            'arquivo' => ['required', 'file', 'max:'.self::LIMITE_KB, 'mimes:'.implode(',', $tipo->extensoes())],
        ], [
            'arquivo.mimes' => $tipo === TipoArquivo::Partitura
                ? 'A partitura precisa ser PDF ou imagem (JPG, PNG).'
                : 'O kit precisa ser um áudio (MP3, M4A, OGG/OPUS do WhatsApp, WAV).',
            'arquivo.max' => 'O arquivo passa de 20 MB.',
            'subnaipe_id.exists' => 'O subnaipe escolhido não pertence a este naipe.',
        ], ['arquivo' => 'arquivo', 'naipe_id' => 'naipe', 'subnaipe_id' => 'subnaipe', 'titulo' => 'título']);

        $arquivo = $request->file('arquivo');
        $naipe = isset($dados['naipe_id']) ? Naipe::find($dados['naipe_id']) : null;
        $subnaipe = isset($dados['subnaipe_id']) ? Subnaipe::find($dados['subnaipe_id']) : null;

        $obra->arquivos()->create([
            'tipo' => $tipo,
            'naipe_id' => $naipe?->id,
            'subnaipe_id' => $subnaipe?->id,
            'titulo' => $dados['titulo'] ?? $this->tituloPadrao($tipo, $naipe, $subnaipe),
            'path' => $arquivo->store("corais/{$obra->coral_id}/obras/{$obra->id}", 'local'),
            'mime' => $arquivo->getMimeType() ?? 'application/octet-stream',
            'tamanho' => $arquivo->getSize(),
        ]);

        return back()->with('sucesso', "{$tipo->label()} adicionado(a).");
    }

    /** Abre o arquivo para quem está logado (no navegador, sem baixar). */
    public function show(ObraArquivo $arquivo): BinaryFileResponse
    {
        Gate::authorize('view', $arquivo->obra);

        return self::responder($arquivo);
    }

    public function destroy(ObraArquivo $arquivo): RedirectResponse
    {
        Gate::authorize('update', $arquivo->obra);

        $arquivo->delete();

        return back()->with('sucesso', "{$arquivo->titulo} removido(a).");
    }

    public function novoLink(ObraArquivo $arquivo): RedirectResponse
    {
        Gate::authorize('update', $arquivo->obra);

        $arquivo->novoLink();

        return back()->with('sucesso', 'Link novo gerado. O link anterior deixou de funcionar.');
    }

    /** Resposta com suporte a Range (avançar o áudio) e nome amigável no download. */
    public static function responder(ObraArquivo $arquivo, bool $baixar = false): BinaryFileResponse
    {
        abort_unless(Storage::disk('local')->exists($arquivo->path), 404);

        $extensao = pathinfo($arquivo->path, PATHINFO_EXTENSION);
        $nome = str($arquivo->obra->titulo.' - '.$arquivo->titulo)->slug(' ')->append('.'.$extensao)->value();
        $resposta = response()->file(Storage::disk('local')->path($arquivo->path), ['Content-Type' => $arquivo->mime]);
        $resposta->setContentDisposition($baixar ? 'attachment' : 'inline', $nome, str($nome)->ascii()->value());

        return $resposta;
    }

    private function tituloPadrao(TipoArquivo $tipo, ?Naipe $naipe, ?Subnaipe $subnaipe): string
    {
        $destino = $subnaipe ? $subnaipe->nome : ($naipe?->nome ?? null);

        return match ($tipo) {
            TipoArquivo::Partitura => $destino ? "Partitura – {$destino}" : 'Partitura',
            TipoArquivo::KitAudio => $destino ? "Kit – {$destino}" : 'Kit – Tutti',
        };
    }
}
