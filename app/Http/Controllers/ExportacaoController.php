<?php

namespace App\Http\Controllers;

use App\Enums\Confirmacao;
use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Models\EventoEscala;
use App\Models\EventoObra;
use App\Models\Naipe;
use App\Support\Csv;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportação em CSV (planilha) e em página de impressão, que o navegador salva em PDF.
 * Os filtros e o recorte por naipe do líder são os mesmos das telas.
 */
class ExportacaoController extends Controller
{
    public function coralistasCsv(Request $request): StreamedResponse
    {
        $coralistas = $this->coralistas($request);

        return Csv::baixar('coralistas-'.today()->format('Y-m-d').'.csv',
            ['Nome', 'Naipe', 'Subnaipe', 'Situação', 'WhatsApp', 'E-mail', 'Nascimento', 'Entrada', 'Consentimento LGPD'],
            $coralistas->map(fn (Coralista $c) => [
                $c->nome,
                $c->naipe->nome,
                $c->subnaipe?->nome,
                $c->situacao->label(),
                $c->telefone,
                $c->email,
                $c->data_nascimento?->format('d/m/Y'),
                $c->data_entrada->format('d/m/Y'),
                $c->consentimento_em?->format('d/m/Y') ?? 'Não',
            ]),
        );
    }

    public function coralistasImpressao(Request $request): View
    {
        $coralistas = $this->coralistas($request);
        $situacao = SituacaoCoralista::tryFrom((string) $request->query('situacao', SituacaoCoralista::Ativo->value));

        return view('impressao.coralistas', [
            'titulo' => 'Coralistas',
            'subtitulo' => ($situacao ? $situacao->label().'s' : 'Todas as situações')." · {$coralistas->count()} coralista(s)",
            'porNaipe' => Naipe::orderBy('ordem')->get()
                ->map(fn (Naipe $n) => ['naipe' => $n, 'coralistas' => $coralistas->where('naipe_id', $n->id)->values()])
                ->filter(fn ($g) => $g['coralistas']->isNotEmpty()),
        ]);
    }

    public function frequenciaCsv(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Ensaio::class);

        [$de, $ate, $naipeId] = FrequenciaController::periodo($request);
        $relatorio = FrequenciaController::relatorio($de, $ate, $naipeId);

        return Csv::baixar("frequencia-{$de->format('Y-m-d')}-a-{$ate->format('Y-m-d')}.csv",
            ['Coralista', 'Naipe', 'Chamadas', 'Presenças', 'Atrasos', 'Faltas', 'Faltas justificadas', '% de presença'],
            $relatorio['porCoralista']->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE)->map(fn (array $l) => [
                $l['nome'],
                $l['naipe'],
                $l['total'],
                $l['presentes'],
                $l['atrasos'],
                $l['faltas'],
                $l['justificadas'],
                number_format($l['percentual'], 1, ',', ''),
            ]),
        );
    }

    public function frequenciaImpressao(Request $request): View
    {
        Gate::authorize('viewAny', Ensaio::class);

        [$de, $ate, $naipeId] = FrequenciaController::periodo($request);

        return view('impressao.frequencia', [
            'titulo' => 'Frequência nos ensaios',
            'subtitulo' => "De {$de->format('d/m/Y')} a {$ate->format('d/m/Y')}"
                .($naipeId ? ' · '.Naipe::find($naipeId)?->nome : ''),
            ...FrequenciaController::relatorio($de, $ate, $naipeId),
        ]);
    }

    public function eventoCsv(Evento $evento): StreamedResponse
    {
        Gate::authorize('view', $evento);

        return Csv::baixar("escala-{$evento->data->format('Y-m-d')}.csv",
            ['Naipe', 'Coralista', 'Subnaipe', 'Confirmação'],
            $this->escala($evento)->map(fn (EventoEscala $e) => [
                $e->coralista->naipe->nome,
                $e->coralista->nome,
                $e->coralista->subnaipe?->nome,
                $e->confirmacao->label(),
            ]),
        );
    }

    /** Folha do evento: dados, setlist, escala e mapa do palco. */
    public function eventoImpressao(Evento $evento): View
    {
        Gate::authorize('view', $evento);

        $evento->load(['ocasiao', 'setlist.obra']);
        $escala = $this->escala($evento);
        $nomes = $escala->mapWithKeys(fn (EventoEscala $e) => [$e->coralista_id => $e->coralista]);

        return view('impressao.evento', [
            'titulo' => $evento->titulo,
            'subtitulo' => "{$evento->tipo->label()} · ".ucfirst($evento->data->translatedFormat('l, d/m/Y')).' às '.Ensaio::hora($evento->hora_inicio),
            'evento' => $evento,
            'setlist' => $evento->setlist->map(fn (EventoObra $i) => [
                'titulo' => $i->obra->titulo,
                'autoria' => $i->obra->autoria(),
                'observacao' => $i->observacao,
            ]),
            'cantam' => $escala->where('confirmacao', '!=', Confirmacao::Recusado)
                ->groupBy(fn (EventoEscala $e) => $e->coralista->naipe->nome),
            'naoVao' => $escala->where('confirmacao', Confirmacao::Recusado)->values(),
            'palco' => $evento->temPalco() ? [
                'fileiras' => $evento->palco_fileiras,
                'colunas' => $evento->palco_colunas,
                'lugares' => $evento->posicoes()->get()
                    ->mapWithKeys(fn ($p) => ["{$p->fileira}-{$p->coluna}" => $nomes[$p->coralista_id] ?? null]),
            ] : null,
        ]);
    }

    /** @return Collection<int, Coralista> */
    private function coralistas(Request $request): Collection
    {
        Gate::authorize('exportar', Coralista::class);

        $filtros = [
            'busca' => (string) $request->query('busca', ''),
            'naipe' => (string) $request->query('naipe', ''),
            'situacao' => (string) $request->query('situacao', SituacaoCoralista::Ativo->value),
        ];

        return Coralista::query()
            ->with(['naipe:id,nome,sigla,ordem', 'subnaipe:id,nome'])
            ->filtrados($request->user(), $filtros)
            ->orderBy('nome')
            ->get();
    }

    /** @return Collection<int, EventoEscala> */
    private function escala(Evento $evento): Collection
    {
        return $evento->escala()
            ->with(['coralista.naipe:id,nome,sigla,ordem', 'coralista.subnaipe:id,nome'])
            ->get()
            ->sortBy([
                fn ($a, $b) => $a->coralista->naipe->ordem <=> $b->coralista->naipe->ordem,
                fn ($a, $b) => strnatcasecmp($a->coralista->nome, $b->coralista->nome),
            ])
            ->values();
    }
}
