<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AusenciaAvisada extends Model
{
    use Auditavel, HasFactory, PertenceAoCoral;

    protected $table = 'ausencias_avisadas';

    protected $fillable = ['coralista_id', 'data_inicio', 'data_fim', 'motivo', 'user_id'];

    protected function casts(): array
    {
        return [
            'data_inicio' => 'date',
            'data_fim' => 'date',
        ];
    }

    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeCobrindo(Builder $query, CarbonInterface $data): Builder
    {
        return $query->whereDate('data_inicio', '<=', $data)->whereDate('data_fim', '>=', $data);
    }

    public function descricaoAuditoria(): string
    {
        $periodo = $this->data_inicio?->format('d/m/Y')
            .($this->data_fim && ! $this->data_fim->equalTo($this->data_inicio) ? ' a '.$this->data_fim->format('d/m/Y') : '');

        return ($this->coralista?->nome ?? 'Coralista').' — '.$periodo;
    }
}
