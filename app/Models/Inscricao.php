<?php

namespace App\Models;

use App\Enums\AcaoAtividade;
use App\Enums\SituacaoInscricao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use App\Support\Auditoria\Auditoria;
use App\Support\Idade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Inscrição de um interessado, feita pela página pública.
 * No log aparece só pelo número: a pessoa pode pedir a exclusão, e o log não se apaga.
 */
class Inscricao extends Model
{
    use Auditavel, HasFactory, PertenceAoCoral;

    /** Versão do termo aceito na página pública (resources/js/pages/inscricao/termo.tsx). */
    public const VERSAO_TERMO = 'inscricao-2026-12';

    public const MAIORIDADE = 18;

    protected $table = 'inscricoes';

    protected $fillable = [
        'nome', 'email', 'telefone', 'data_nascimento', 'experiencia', 'responsavel_nome', 'responsavel_telefone',
    ];

    protected $attributes = ['situacao' => 'nova'];

    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date',
            'situacao' => SituacaoInscricao::class,
            'consentimento_em' => 'datetime',
            'analisado_em' => 'datetime',
            'no_grupo_em' => 'datetime',
        ];
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(InscricaoPeriodo::class, 'periodo_id');
    }

    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }

    public function analista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'analisado_por');
    }

    public function menor(): bool
    {
        return (Idade::calcular($this->data_nascimento)['anos'] ?? self::MAIORIDADE) < self::MAIORIDADE;
    }

    /** Com quem falar: o responsável, se a pessoa for menor de idade. */
    public function telefoneContato(): string
    {
        return $this->menor() && $this->responsavel_telefone ? $this->responsavel_telefone : $this->telefone;
    }

    public function nomeContato(): string
    {
        return $this->menor() && $this->responsavel_nome ? $this->responsavel_nome : $this->nome;
    }

    /** Coralista que já tem este WhatsApp ou e-mail (fora o criado por esta inscrição). */
    public function coralistaExistente(): ?Coralista
    {
        return Coralista::naoAnonimizados()
            ->where(fn (Builder $q) => $q->where('telefone', $this->telefone)->orWhereRaw('lower(email) = ?', [$this->email]))
            ->when($this->coralista_id, fn (Builder $q) => $q->whereKeyNot($this->coralista_id))
            ->first();
    }

    /** @param array{ano?: string, situacao?: string, busca?: string} $filtros */
    public function scopeFiltradas(Builder $query, array $filtros): Builder
    {
        return $query
            ->when($filtros['ano'] ?? null, fn ($q, $ano) => $q->whereHas('periodo', fn ($p) => $p->where('ano', (int) $ano)))
            ->when($filtros['situacao'] ?? null, fn ($q, $s) => $q->where('situacao', $s))
            ->when($filtros['busca'] ?? null, fn ($q, $b) => $q->where(fn ($w) => $w->whereLike('nome', "%{$b}%")->orWhereLike('email', "%{$b}%")));
    }

    /** Exclusão definitiva (LGPD): o log registra que foi apagada, sem copiar os dados pessoais. */
    public function apagar(): void
    {
        Auditoria::semRegistro(fn () => $this->delete());
        Auditoria::registrar(AcaoAtividade::Excluiu, $this);
    }

    /**
     * Dados pessoais que o log registra só como "mudou".
     *
     * @return list<string>
     */
    public function camposSigilosos(): array
    {
        return $this->fillable;
    }

    public function descricaoAuditoria(): string
    {
        return "Inscrição nº {$this->id}";
    }
}
