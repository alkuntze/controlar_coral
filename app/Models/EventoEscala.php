<?php

namespace App\Models;

use App\Enums\Confirmacao;
use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Coralista escalado para o evento, com a confirmação lançada pela diretoria. */
class EventoEscala extends Model
{
    use Auditavel;

    protected $table = 'evento_escalas';

    protected $fillable = ['evento_id', 'coralista_id', 'confirmacao', 'confirmado_em', 'user_id'];

    protected function casts(): array
    {
        return [
            'confirmacao' => Confirmacao::class,
            'confirmado_em' => 'datetime',
        ];
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }

    public function descricaoAuditoria(): string
    {
        return ($this->coralista?->nome ?? 'Coralista').' — '.($this->evento?->descricaoAuditoria() ?? 'evento');
    }
}
