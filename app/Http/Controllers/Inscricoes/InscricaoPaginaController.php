<?php

namespace App\Http\Controllers\Inscricoes;

use App\Http\Controllers\Controller;
use App\Models\Inscricao;
use App\Models\InscricaoPagina;
use App\Models\InscricaoPeriodo;
use App\Support\CoralAtual;
use App\Support\Inscricao\ImagemPublica;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Visual da página pública: logo, foto de fundo, cor e textos, com pré-visualização. */
class InscricaoPaginaController extends Controller
{
    /** Lado maior de cada imagem, em pixels. */
    private const LADOS = ['logo' => 600, 'fundo' => 1920];

    public function edit(): Response
    {
        Gate::authorize('configurar', Inscricao::class);

        $pagina = InscricaoPagina::doCoralAtual();
        $periodo = InscricaoPeriodo::orderByDesc('ano')->first();
        $coral = CoralAtual::coral();

        return Inertia::render('inscricoes/pagina', [
            'pagina' => self::paraAdmin($pagina),
            'textos' => $pagina->only(['chamada', 'apoio', 'informacoes']),
            'coral' => ['nome' => $coral->nome, 'local' => collect([$coral->igreja, $coral->cidade])->filter()->join(', ') ?: null],
            'ano' => $periodo?->ano ?? today()->year + 1,
            'encerra_em' => $periodo?->encerra_em->toDateString(),
            'link' => $coral->urlInscricao(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('configurar', Inscricao::class);

        $dados = $request->validate([
            'cor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'foco' => ['required', Rule::in(['esquerda', 'centro', 'direita'])],
            'chamada' => ['nullable', 'string', 'max:80'],
            'apoio' => ['nullable', 'string', 'max:300'],
            'informacoes' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png'],
            'fundo' => ['nullable', 'file', 'max:8192', 'mimes:jpg,jpeg,png'],
            'remover_logo' => ['boolean'],
            'remover_fundo' => ['boolean'],
        ], [
            'cor.regex' => 'Escolha uma cor válida.',
            'logo.mimes' => 'O logo precisa ser PNG ou JPG.',
            'fundo.mimes' => 'A foto precisa ser JPG ou PNG.',
        ], ['informacoes' => 'informações', 'fundo' => 'foto de fundo']);

        $pagina = InscricaoPagina::doCoralAtual();
        $pagina->fill([...collect($dados)->only(['foco', 'chamada', 'apoio', 'informacoes'])->all(), 'cor' => strtolower($dados['cor'])]);
        $sobras = [];

        foreach (InscricaoPagina::IMAGENS as $imagem => $coluna) {
            if ($request->hasFile($imagem)) {
                $caminho = ImagemPublica::guardar($request->file($imagem), 'corais/'.CoralAtual::exigirId().'/inscricao', self::LADOS[$imagem]);

                if ($caminho === null) {
                    throw ValidationException::withMessages([$imagem => 'Não foi possível usar esta imagem. Tente outra, em JPG ou PNG.']);
                }

                $sobras[] = $pagina->getAttribute($coluna);
                $pagina->setAttribute($coluna, $caminho);
            } elseif ($request->boolean("remover_{$imagem}")) {
                $sobras[] = $pagina->getAttribute($coluna);
                $pagina->setAttribute($coluna, null);
            }
        }

        $pagina->save();
        Storage::disk('local')->delete(array_values(array_filter($sobras)));

        return back()->with('sucesso', 'Página de inscrição salva.');
    }

    /** A imagem pelo próprio sistema (mesma origem), para a pré-visualização e as artes do QR Code. */
    public function imagem(string $imagem): StreamedResponse
    {
        Gate::authorize('viewAny', Inscricao::class);

        return InscricaoPublicaController::responderImagem(InscricaoPagina::doCoralAtual(), $imagem, 'private');
    }

    /** @return array<string, string|null> */
    public static function paraAdmin(InscricaoPagina $pagina): array
    {
        return $pagina->paraTela(fn (string $imagem, string $versao) => route('inscricoes.pagina.imagem', ['imagem' => $imagem, 'v' => $versao], false));
    }
}
