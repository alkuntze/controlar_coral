<?php

namespace App\Models;

use App\Enums\SituacaoCoralista;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Aviso para todo o coral ou para alguns naipes. A tabela é o próprio histórico. */
class Aviso extends Model
{
    use Auditavel, HasFactory, PertenceAoCoral;

    protected $table = 'avisos';

    protected $fillable = ['titulo', 'corpo', 'para_todos', 'user_id'];

    protected function casts(): array
    {
        return [
            'para_todos' => 'boolean',
            'email_enviado_em' => 'datetime',
        ];
    }

    public function naipes(): BelongsToMany
    {
        return $this->belongsToMany(Naipe::class, 'aviso_naipe')->orderBy('ordem');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function envios(): MorphMany
    {
        return $this->morphMany(Envio::class, 'enviavel');
    }

    /** Avisos que o naipe recebe: os para todos e os dirigidos a ele. */
    public function scopeVisiveisParaNaipe(Builder $query, int $naipeId): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('para_todos', true)
            ->orWhereHas('naipes', fn (Builder $n) => $n->whereKey($naipeId)));
    }

    public function chegaAoNaipe(int $naipeId): bool
    {
        return $this->para_todos || $this->naipes->contains('id', $naipeId);
    }

    /**
     * Quem recebe por e-mail: coralistas ativos do público do aviso, com e-mail e consentimento (LGPD).
     */
    public function destinatariosEmail(): Builder
    {
        return Coralista::query()
            ->where('coralistas.coral_id', $this->coral_id)
            ->where('situacao', SituacaoCoralista::Ativo)
            ->naoAnonimizados()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->whereNotNull('consentimento_em')
            ->when(! $this->para_todos, fn (Builder $q) => $q->whereIn('naipe_id', $this->naipes->pluck('id')));
    }

    /** Coralistas ativos do público do aviso, com ou sem e-mail. */
    public function publico(): Builder
    {
        return Coralista::query()
            ->where('coralistas.coral_id', $this->coral_id)
            ->where('situacao', SituacaoCoralista::Ativo)
            ->naoAnonimizados()
            ->when(! $this->para_todos, fn (Builder $q) => $q->whereIn('naipe_id', $this->naipes->pluck('id')));
    }
}
