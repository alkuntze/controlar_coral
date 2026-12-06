<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Support\CoralAtual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Perfil de acesso de um coral: o conjunto de permissões (App\Support\Acesso\Permissoes) e o alcance.
 * O perfil "administrador" tem acesso total e não se edita.
 */
class PerfilAcesso extends Model
{
    use Auditavel;

    protected $table = 'perfis';

    protected $fillable = ['nome', 'descricao', 'permissoes', 'so_proprio_naipe'];

    protected function casts(): array
    {
        return [
            'permissoes' => 'array',
            'so_proprio_naipe' => 'boolean',
            'administrador' => 'boolean',
        ];
    }

    /** Sempre os perfis do coral atual (o perfil não usa o trait porque o vínculo o carrega fora do coral atual). */
    public function scopeDoCoralAtual(Builder $query): Builder
    {
        return $query->where('coral_id', CoralAtual::exigirId('perfis'));
    }

    public function coral(): BelongsTo
    {
        return $this->belongsTo(Coral::class);
    }

    public function vinculos(): HasMany
    {
        return $this->hasMany(Vinculo::class, 'perfil_id');
    }

    public function permite(string $permissao): bool
    {
        return $this->administrador || in_array($permissao, $this->permissoes ?? [], true);
    }
}
