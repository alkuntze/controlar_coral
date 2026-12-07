<?php

namespace App\Models;

use App\Enums\TipoEvento;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Culto, missa ou apresentação, com setlist, escala e mapa de palco. */
class Evento extends Model
{
    use Auditavel, HasFactory, PertenceAoCoral;

    protected $table = 'eventos';

    protected $fillable = [
        'tipo', 'titulo', 'data', 'hora_inicio', 'horario_chegada', 'local', 'traje', 'ocasiao_id', 'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoEvento::class,
            'data' => 'date',
        ];
    }

    public function ocasiao(): BelongsTo
    {
        return $this->belongsTo(Ocasiao::class);
    }

    public function setlist(): HasMany
    {
        return $this->hasMany(EventoObra::class)->orderBy('ordem');
    }

    public function escala(): HasMany
    {
        return $this->hasMany(EventoEscala::class);
    }

    public function posicoes(): HasMany
    {
        return $this->hasMany(EventoPosicao::class);
    }

    /** Chamada feita depois do evento. */
    public function presencas(): HasMany
    {
        return $this->hasMany(EventoPresenca::class);
    }

    /** A chamada abre no dia do evento. */
    public function aceitaChamada(): bool
    {
        return $this->data->lte(today());
    }

    public function scopeProximos(Builder $query): Builder
    {
        return $query->whereDate('data', '>=', today())->orderBy('data')->orderBy('hora_inicio');
    }

    public function scopeAnteriores(Builder $query): Builder
    {
        return $query->whereDate('data', '<', today())->orderByDesc('data')->orderByDesc('hora_inicio');
    }

    public function temPalco(): bool
    {
        return $this->palco_fileiras !== null && $this->palco_colunas !== null;
    }

    public function descricaoAuditoria(): string
    {
        return "{$this->titulo} (".$this->data?->format('d/m/Y').')';
    }
}
