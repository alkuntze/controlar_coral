<?php

namespace App\Http\Controllers\Inscricoes;

use App\Enums\AcaoAtividade;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inscricoes\InscricaoRequest;
use App\Models\Coral;
use App\Models\Inscricao;
use App\Models\InscricaoPagina;
use App\Models\InscricaoPeriodo;
use App\Support\Auditoria\Auditoria;
use App\Support\CoralAtual;
use App\Support\Inscricao\AntiRobo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Páginas públicas de inscrição, sem login. O coral vem do endereço (/adventus).
 * As telas recebem as URLs prontas: o domínio só é conhecido em produção, depois do build do front.
 */
class InscricaoPublicaController extends Controller
{
    /** Corais com inscrição aberta. Com um só, vai direto para ele. */
    public function index(): Response|RedirectResponse
    {
        $corais = Coral::where('ativo', true)->orderBy('nome')->get()
            ->map(fn (Coral $c) => CoralAtual::em($c, function () use ($c) {
                $periodo = InscricaoPeriodo::abertos()->first();

                return $periodo ? [
                    'nome' => $c->nome,
                    'local' => collect([$c->igreja, $c->cidade])->filter()->join(', ') ?: null,
                    'ano' => $periodo->ano,
                    'encerra_em' => $periodo->encerra_em->toDateString(),
                    'url' => $c->urlInscricao(),
                    'pagina' => $this->pagina($c),
                ] : null;
            }))
            ->filter()
            ->values();

        return $corais->count() === 1
            ? redirect()->to($corais[0]['url'])
            : Inertia::render('inscricao/index', ['corais' => $corais]);
    }

    public function show(string $slug): Response
    {
        $coral = $this->coral($slug);
        $aberto = InscricaoPeriodo::abertos()->first();

        if (! $aberto) {
            $proximo = InscricaoPeriodo::whereDate('abre_em', '>', today())->orderBy('abre_em')->first();

            return Inertia::render('inscricao/fechada', [
                ...$this->dados($coral, $proximo?->ano),
                'abre_em' => $proximo?->abre_em->toDateString(),
            ]);
        }

        return Inertia::render('inscricao/form', [
            ...$this->dados($coral, $aberto->ano),
            'periodo' => [
                'ano' => $aberto->ano,
                'encerra_em' => $aberto->encerra_em->toDateString(),
                'mensagem' => $aberto->mensagem,
            ],
            'enviarPara' => route('inscricao.store', ['slug' => $coral->slug]),
            'marca' => AntiRobo::marca(),
            'maioridade' => Inscricao::MAIORIDADE,
        ]);
    }

    /**
     * A resposta é a mesma para inscrição nova, repetida ou de robô: assim ninguém descobre
     * quem já se inscreveu testando contatos.
     */
    public function store(InscricaoRequest $request, string $slug): RedirectResponse
    {
        $coral = $this->coral($slug);
        $periodo = InscricaoPeriodo::abertos()->first();

        if (! $periodo) {
            return to_route('inscricao.show', ['slug' => $slug]);
        }

        if (! AntiRobo::pareceRobo($request)) {
            $this->gravar($request, $periodo);
        }

        return to_route('inscricao.enviada', ['slug' => $coral->slug]);
    }

    public function enviada(string $slug): Response
    {
        $coral = $this->coral($slug);
        $periodo = InscricaoPeriodo::orderByDesc('ano')->first();

        return Inertia::render('inscricao/enviada', $this->dados($coral, $periodo?->ano));
    }

    /** Logo ou foto da página: as únicas imagens que saem sem login por aqui. */
    public function imagem(string $slug, string $imagem, string $versao): StreamedResponse
    {
        $this->coral($slug);

        return self::responderImagem(InscricaoPagina::doCoralAtual(), $imagem, 'public');
    }

    public static function responderImagem(InscricaoPagina $pagina, string $imagem, string $visibilidade): StreamedResponse
    {
        $caminho = $pagina->getAttribute(InscricaoPagina::IMAGENS[$imagem] ?? abort(404));
        abort_unless($caminho && Storage::disk('local')->exists($caminho), 404);

        // O endereço muda junto com a imagem: pode ficar no cache.
        return Storage::disk('local')->response($caminho, headers: ['Cache-Control' => "{$visibilidade}, max-age=31536000, immutable"]);
    }

    private function gravar(InscricaoRequest $request, InscricaoPeriodo $periodo): void
    {
        $inscricao = new Inscricao($request->safe()->except('consentimento'));
        $inscricao->periodo_id = $periodo->id;
        $inscricao->consentimento_em = now();
        $inscricao->consentimento_versao = Inscricao::VERSAO_TERMO;

        try {
            // O índice único é quem decide: vale também para dois envios no mesmo instante.
            DB::transaction(fn () => Auditoria::semRegistro(fn () => $inscricao->save()));
        } catch (UniqueConstraintViolationException) {
            return;
        }

        Auditoria::registrar(AcaoAtividade::Criou, $inscricao, detalhes: ['Origem' => 'Página pública de inscrição']);
    }

    /** Coral do endereço, já definido como o atual. Coral inexistente ou desativado: 404. */
    private function coral(string $slug): Coral
    {
        $coral = Coral::where('slug', $slug)->where('ativo', true)->firstOrFail();
        CoralAtual::definir($coral);

        return $coral;
    }

    /** @return array<string, string|null> */
    private function pagina(Coral $coral): array
    {
        return InscricaoPagina::doCoralAtual()->paraTela(fn (string $imagem, string $versao) => route('inscricao.imagem', [
            'slug' => $coral->slug, 'imagem' => $imagem, 'versao' => $versao,
        ]));
    }

    /** @return array<string, mixed> */
    private function dados(Coral $coral, ?int $ano): array
    {
        $pagina = $this->pagina($coral);
        $titulo = $ano ? "Inscrições {$ano} – {$coral->nome}" : $coral->nome;

        return [
            'coral' => [
                'nome' => $coral->nome,
                'local' => collect([$coral->igreja, $coral->cidade])->filter()->join(', ') ?: null,
            ],
            'ano' => $ano,
            'pagina' => $pagina,
            'inicio' => $coral->urlInscricao(),
            // Prévia do link no WhatsApp e nas redes (app.blade.php): elas não executam JavaScript.
            'og' => [
                'titulo' => $titulo,
                'descricao' => $pagina['apoio'] ?: "{$pagina['chamada']}. Faça a sua inscrição pelo celular.",
                'imagem' => $pagina['fundo'] ?? $pagina['logo'],
                'url' => $coral->urlInscricao(),
            ],
        ];
    }
}
