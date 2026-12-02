<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AusenciaAvisada extends Model
{
    use HasFactory;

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
}
