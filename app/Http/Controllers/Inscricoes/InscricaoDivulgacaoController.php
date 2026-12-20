<?php

namespace App\Http\Controllers\Inscricoes;

use App\Http\Controllers\Controller;
use App\Models\Inscricao;
use App\Models\InscricaoPagina;
use App\Models\InscricaoPeriodo;
use App\Support\CoralAtual;
use App\Support\Inscricao\DominioDeInscricao;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Link, QR Code e artes para as redes sociais. O navegador desenha (resources/js/lib/qrcode.ts). */
class InscricaoDivulgacaoController extends Controller
{
    public function __invoke(): Response
    {
        Gate::authorize('viewAny', Inscricao::class);

        $coral = CoralAtual::coral();
        $link = $coral->urlInscricao();
        $periodo = InscricaoPeriodo::abertos()->first()
            ?? InscricaoPeriodo::whereDate('abre_em', '>', today())->orderBy('abre_em')->first();

        return Inertia::render('inscricoes/divulgacao', [
            'link' => $link,
            'definitivo' => DominioDeInscricao::host() !== null,
            'matriz' => self::matriz($link),
            'coral' => $coral->nome,
            'slug' => $coral->slug,
            'ano' => $periodo?->ano,
            'encerra_em' => $periodo?->encerra_em->toDateString(),
            'pagina' => InscricaoPaginaController::paraAdmin(InscricaoPagina::doCoralAtual()),
        ]);
    }

    /**
     * Uma linha por texto, "1" = ponto escuro. Correção de erro no nível mais alto (30%),
     * que é o que permite pôr o logo no centro.
     *
     * @return list<string>
     */
    public static function matriz(string $texto): array
    {
        $qr = Encoder::encode($texto, ErrorCorrectionLevel::H())->getMatrix();
        $linhas = [];

        for ($y = 0; $y < $qr->getHeight(); $y++) {
            $linha = '';

            for ($x = 0; $x < $qr->getWidth(); $x++) {
                $linha .= $qr->get($x, $y) === 1 ? '1' : '0';
            }

            $linhas[] = $linha;
        }

        return $linhas;
    }
}
