<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ensaio extends Model
{
    use Auditavel, HasFactory, PertenceAoCoral;

    protected $table = 'ensaios';

    protected $fillable = ['data', 'hora_inicio', 'hora_fim', 'local', 'observacoes'];

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'cancelado' => 'boolean',
        ];
    }

    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class);
    }

    public function scopeValidos(Builder $query): Builder
    {
        return $query->where('cancelado', false);
    }

    public function scopeProximos(Builder $query): Builder
    {
        return $query->whereDate('data', '>=', today())->orderBy('data')->orderBy('hora_inicio');
    }

    public function scopeAnteriores(Builder $query): Builder
    {
        return $query->whereDate('data', '<', today())->orderByDesc('data')->orderByDesc('hora_inicio');
    }

    /** Chamada só no dia do ensaio ou depois, e nunca em ensaio cancelado. */
    public function aceitaChamada(): bool
    {
        return ! $this->cancelado && $this->data->lte(today());
    }

    /** "19:30:00" → "19:30". */
    public static function hora(?string $hora): ?string
    {
        return $hora ? substr($hora, 0, 5) : null;
    }

    public function descricaoAuditoria(): string
    {
        return 'Ensaio de '.$this->data?->format('d/m/Y');
    }
}
