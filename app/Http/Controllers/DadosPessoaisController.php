<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAtividade;
use App\Models\AusenciaAvisada;
use App\Models\Coralista;
use App\Models\CoralistaNaipe;
use App\Models\CoralistaSituacao;
use App\Models\Envio;
use App\Models\EventoEscala;
use App\Models\Inscricao;
use App\Models\Presenca;
use App\Models\TesteVoz;
use App\Support\Auditoria\Auditoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * LGPD, direito de acesso (art. 18): tudo o que o coral guarda sobre o coralista, num arquivo para entregar a ele.
 * A exclusão é a anonimização (CoralistaController::anonimizar).
 */
class DadosPessoaisController extends Controller
{
    public function __invoke(Coralista $coralista): JsonResponse
    {
        Gate::authorize('exportarDados', $coralista);

        $coralista->load(['naipe', 'subnaipe', 'historicoNaipes.naipe', 'historicoNaipes.subnaipe', 'historicoSituacoes']);

        $dados = [
            'gerado_em' => now()->format('d/m/Y H:i'),
            'coral' => $coralista->coral->nome,
            'dados_pessoais' => [
                'nome' => $coralista->nome,
                'whatsapp' => $coralista->telefone,
                'email' => $coralista->email,
                'data_nascimento' => $coralista->data_nascimento?->format('d/m/Y'),
                'entrada_no_coral' => $coralista->data_entrada->format('d/m/Y'),
                'naipe' => $coralista->naipe->nome,
                'subnaipe' => $coralista->subnaipe?->nome,
                'situacao' => $coralista->situacao->label(),
                'observacoes' => $coralista->observacoes,
                'tem_foto' => $coralista->foto_path !== null,
            ],
            'consentimento' => [
                'registrado_em' => $coralista->consentimento_em?->format('d/m/Y H:i'),
                'versao_do_termo' => $coralista->consentimento_versao,
            ],
            'historico_de_naipe' => $coralista->historicoNaipes->map(fn (CoralistaNaipe $h) => [
                'naipe' => $h->naipe->nome,
                'subnaipe' => $h->subnaipe?->nome,
                'inicio' => $h->inicio->format('d/m/Y'),
                'fim' => $h->fim?->format('d/m/Y'),
            ]),
            'historico_de_situacao' => $coralista->historicoSituacoes->map(fn (CoralistaSituacao $h) => [
                'situacao' => $h->situacao->label(),
                'inicio' => $h->inicio->format('d/m/Y'),
                'motivo' => $h->motivo,
            ]),
            'inscricao' => Inscricao::with('periodo')->where('coralista_id', $coralista->id)->get()
                ->map(fn (Inscricao $i) => [
                    'ano' => $i->periodo->ano,
                    'enviada_em' => $i->created_at->format('d/m/Y H:i'),
                    'nome' => $i->nome,
                    'whatsapp' => $i->telefone,
                    'email' => $i->email,
                    'experiencia' => $i->experiencia,
                    'responsavel' => $i->responsavel_nome,
                    'whatsapp_do_responsavel' => $i->responsavel_telefone,
                    'anotacoes' => $i->anotacoes,
                    'no_grupo_do_whatsapp_desde' => $i->no_grupo_em?->format('d/m/Y'),
                ]),
            'testes_de_voz' => $coralista->testesVoz()->with(['naipe', 'subnaipe'])->get()
                ->map(fn (TesteVoz $t) => [
                    'data' => $t->data?->format('d/m/Y'),
                    'naipe' => $t->naipe->nome,
                    'subnaipe' => $t->subnaipe?->nome,
                    'observacoes' => $t->observacoes,
                ]),
            'presencas_nos_ensaios' => Presenca::with('ensaio')->where('coralista_id', $coralista->id)->get()
                ->sortBy(fn (Presenca $p) => $p->ensaio->data)
                ->map(fn (Presenca $p) => ['ensaio' => $p->ensaio->data->format('d/m/Y'), 'registro' => $p->status->label()])
                ->values(),
            'ausencias_avisadas' => AusenciaAvisada::where('coralista_id', $coralista->id)->orderBy('data_inicio')->get()
                ->map(fn (AusenciaAvisada $a) => [
                    'de' => $a->data_inicio->format('d/m/Y'),
                    'ate' => $a->data_fim->format('d/m/Y'),
                    'motivo' => $a->motivo,
                ]),
            'escalas_em_eventos' => EventoEscala::with('evento')->where('coralista_id', $coralista->id)->get()
                ->sortBy(fn (EventoEscala $e) => $e->evento->data)
                ->map(fn (EventoEscala $e) => [
                    'evento' => $e->evento->titulo,
                    'data' => $e->evento->data->format('d/m/Y'),
                    'confirmacao' => $e->confirmacao->label(),
                ])
                ->values(),
            'mensagens_individuais' => Envio::where('coralista_id', $coralista->id)->orderBy('created_at')->get()
                ->map(fn (Envio $e) => ['em' => $e->created_at->format('d/m/Y H:i'), 'canal' => $e->canal->value, 'texto' => $e->texto]),
        ];

        Auditoria::registrar(AcaoAtividade::Exportou, $coralista, detalhes: [
            'O quê' => 'Dados pessoais (LGPD)',
            'Formato' => 'JSON',
        ]);

        return response()->json($dados, 200, [
            'Content-Disposition' => 'attachment; filename="dados-'.Str::slug($coralista->nome).'.json"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
