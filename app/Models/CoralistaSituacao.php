<?php

namespace App\Models;

use App\Enums\SituacaoCoralista;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Histórico de situação (ativo/afastado/desligado) do coralista. */
class CoralistaSituacao extends Model
{
    protected $table = 'coralista_situacoes';

    protected $fillable = ['coralista_id', 'situacao', 'inicio', 'motivo', 'user_id'];

    protected function casts(): array
    {
        return ['inicio' => 'date', 'situacao' => SituacaoCoralista::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
