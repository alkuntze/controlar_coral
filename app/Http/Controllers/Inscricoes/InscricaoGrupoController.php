<?php

namespace App\Http\Controllers\Inscricoes;

use App\Enums\AcaoAtividade;
use App\Enums\SituacaoCoralista;
use App\Enums\SituacaoInscricao;
use App\Http\Controllers\Controller;
use App\Models\Coralista;
use App\Models\GrupoWhatsapp;
use App\Models\Inscricao;
use App\Models\InscricaoPeriodo;
use App\Support\Auditoria\Auditoria;
use App\Support\CoralAtual;
use App\Support\Csv;
use App\Support\Idade;
use App\Support\Telefone;
use App\Support\Vcard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as Arquivo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Novos coralistas (aprovados na inscrição do ano), para colocar no grupo do WhatsApp.
 * Sem a API oficial, quem adiciona é a pessoa: o sistema entrega os contatos, o convite pronto e o controle.
 * Nome e telefone vêm do coralista, que pode ter sido corrigido depois da aprovação.
 */
class InscricaoGrupoController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('gerenciar', Inscricao::class);

        $ano = $this->ano($request);
        $novos = $this->novos($ano);

        return Inertia::render('inscricoes/novos', [
            'novos' => $novos->map(fn (Inscricao $i) => [
                'id' => $i->id,
                'coralista_id' => $i->coralista_id,
                'nome' => $i->coralista->nome,
                'telefone' => $i->coralista->telefone,
                'idade' => Idade::calcular($i->data_nascimento)['anos'] ?? null,
                'responsavel' => $i->menor() ? $i->responsavel_nome : null,
                // O convite do menor vai para o responsável.
                'contato' => $i->menor() && $i->responsavel_telefone ? $i->responsavel_telefone : $i->coralista->telefone,
                'aprovada_em' => $i->analisado_em?->format('d/m/Y'),
                'no_grupo_em' => $i->no_grupo_em?->format('d/m/Y'),
            ])->values(),
            'ano' => $ano,
            'anos' => InscricaoPeriodo::orderByDesc('ano')->pluck('ano'),
            'grupos' => GrupoWhatsapp::ativos()->orderBy('nome')->get(['id', 'nome', 'link_convite']),
            'coral' => CoralAtual::coral()->nome,
            'podeVerCoralista' => $request->user()->can('viewAny', Coralista::class),
        ]);
    }

    /** Marca ou desmarca quem já está no grupo (uma pessoa ou várias). */
    public function marcar(Request $request): RedirectResponse
    {
        Gate::authorize('gerenciar', Inscricao::class);

        $dados = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer', CoralAtual::existe('inscricoes')],
            'no_grupo' => ['required', 'boolean'],
        ]);
        $marcar = $request->boolean('no_grupo');

        $inscricoes = Inscricao::whereKey($dados['ids'])->where('situacao', SituacaoInscricao::Aprovada)
            ->when($marcar, fn ($q) => $q->whereNull('no_grupo_em'), fn ($q) => $q->whereNotNull('no_grupo_em'))
            ->get();

        Auditoria::semRegistro(fn () => $inscricoes->each(fn (Inscricao $i) => $i->forceFill([
            'no_grupo_em' => $marcar ? now() : null,
            'no_grupo_por' => $marcar ? $request->user()->id : null,
        ])->save()));

        if ($inscricoes->isNotEmpty()) {
            Auditoria::registrar(AcaoAtividade::Alterou, detalhes: [
                'O quê' => $marcar ? 'Marcou como no grupo do WhatsApp' : 'Desmarcou do grupo do WhatsApp',
                'Inscrições' => $inscricoes->pluck('id')->join(', '),
            ], descricao: 'Novos coralistas no grupo');
        }

        return back();
    }

    /** Contatos para importar no celular de uma vez: só quem ainda não está no grupo. */
    public function contatos(Request $request): Arquivo|RedirectResponse
    {
        Gate::authorize('gerenciar', Inscricao::class);

        $ano = $this->ano($request);
        $faltam = $this->novos($ano)->whereNull('no_grupo_em');

        if ($faltam->isEmpty()) {
            return back()->with('erro', 'Todos os novos coralistas já estão marcados no grupo.');
        }

        $this->registrar('Contatos dos novos coralistas', 'VCF', $faltam->count());
        // "Maria Silva - Coral 2027": fácil de achar e de selecionar na hora de adicionar ao grupo.
        $vcf = Vcard::gerar($faltam->map(fn (Inscricao $i) => [
            'nome' => "{$i->coralista->nome} - Coral {$ano}",
            'telefone' => $i->coralista->telefone,
        ]));

        return response($vcf, 200, [
            'Content-Type' => 'text/vcard; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"novos-coralistas-{$ano}.vcf\"",
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        Gate::authorize('gerenciar', Inscricao::class);

        $ano = $this->ano($request);
        $novos = $this->novos($ano);
        $this->registrar('Novos coralistas', 'CSV', $novos->count());

        return Csv::baixar("novos-coralistas-{$ano}.csv", ['Nome', 'WhatsApp', 'Responsável', 'WhatsApp do responsável', 'Aprovação', 'No grupo desde'],
            $novos->map(fn (Inscricao $i) => [
                $i->coralista->nome,
                Telefone::formatar($i->coralista->telefone),
                $i->menor() ? $i->responsavel_nome : null,
                $i->menor() ? Telefone::formatar($i->responsavel_telefone) : null,
                $i->analisado_em?->format('d/m/Y'),
                $i->no_grupo_em?->format('d/m/Y'),
            ]),
        );
    }

    public function imprimir(Request $request): View
    {
        Gate::authorize('gerenciar', Inscricao::class);

        $ano = $this->ano($request);
        $novos = $this->novos($ano);
        $this->registrar('Novos coralistas', 'PDF / impressão', $novos->count());

        return view('impressao.novos', [
            'titulo' => "Novos coralistas {$ano}",
            'subtitulo' => "{$novos->whereNotNull('no_grupo_em')->count()} de {$novos->count()} no grupo do WhatsApp",
            'novos' => $novos,
        ]);
    }

    private function ano(Request $request): int
    {
        return $request->integer('ano') ?: (int) (InscricaoPeriodo::max('ano') ?? today()->year);
    }

    /** @return Collection<int, Inscricao> aprovados que continuam ativos, com telefone e consentimento */
    private function novos(int $ano): Collection
    {
        return Inscricao::with('coralista')
            ->filtradas(['ano' => (string) $ano, 'situacao' => SituacaoInscricao::Aprovada->value])
            ->whereHas('coralista', fn ($q) => $q->where('situacao', SituacaoCoralista::Ativo))
            ->get()
            ->filter(fn (Inscricao $i) => $i->coralista->aceitaWhatsapp())
            ->sortBy(fn (Inscricao $i) => $i->coralista->nome, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function registrar(string $oque, string $formato, int $linhas): void
    {
        Auditoria::registrar(AcaoAtividade::Exportou, detalhes: ['O quê' => $oque, 'Formato' => $formato, 'Linhas' => $linhas], descricao: $oque);
    }
}
