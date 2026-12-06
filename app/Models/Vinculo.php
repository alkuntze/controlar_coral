<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A participação de uma pessoa (usuário) num coral: com qual perfil, ligada a qual coralista, ativa ou não. */
class Vinculo extends Model
{
    use Auditavel;

    protected $table = 'coral_usuarios';

    protected $fillable = ['perfil_id', 'coralista_id', 'ativo'];

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('coral_usuarios.ativo', true)
            ->whereHas('coral', fn (Builder $q) => $q->where('ativo', true));
    }

    public function coral(): BelongsTo
    {
        return $this->belongsTo(Coral::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(PerfilAcesso::class, 'perfil_id');
    }

    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }

    public function descricaoAuditoria(): string
    {
        $this->loadMissing('user:id,name,email');

        return $this->user ? "{$this->user->name} ({$this->user->email})" : "Vínculo #{$this->id}";
    }
}
