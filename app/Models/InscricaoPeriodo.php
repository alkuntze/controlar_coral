<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Período de inscrição de interessados (um por ano em cada coral). */
class InscricaoPeriodo extends Model
{
    use Auditavel, PertenceAoCoral;

    protected $table = 'inscricao_periodos';

    protected $fillable = ['ano', 'abre_em', 'encerra_em', 'mensagem'];

    protected function casts(): array
    {
        return ['ano' => 'integer', 'abre_em' => 'date', 'encerra_em' => 'date'];
    }

    public function inscricoes(): HasMany
    {
        return $this->hasMany(Inscricao::class, 'periodo_id');
    }

    /** Aberto hoje (o último dia conta inteiro). Se dois se cruzarem, vale o do ano maior. */
    public function scopeAbertos(Builder $query): Builder
    {
        return $query->whereDate('abre_em', '<=', today())->whereDate('encerra_em', '>=', today())->orderByDesc('ano');
    }

    public function aberto(): bool
    {
        return $this->abre_em->lte(today()) && $this->encerra_em->gte(today());
    }

    public function encerrado(): bool
    {
        return $this->encerra_em->lt(today());
    }

    public function descricaoAuditoria(): string
    {
        return "Inscrições {$this->ano}";
    }
}
