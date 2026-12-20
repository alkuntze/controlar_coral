<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Naipe extends Model
{
    use Auditavel, HasFactory, PertenceAoCoral;

    protected $table = 'naipes';

    protected $fillable = ['nome', 'sigla', 'ordem', 'lider_coralista_id'];

    protected function casts(): array
    {
        return ['provisorio' => 'boolean'];
    }

    /** Os naipes de verdade, sem o "A definir". */
    public function scopeDefinitivos(Builder $query): Builder
    {
        return $query->where('provisorio', false);
    }

    /** O naipe "A definir" do coral atual, de quem ainda não fez o teste de voz (cria, se faltar). */
    public static function aDefinir(): self
    {
        return self::where('provisorio', true)->first() ?? tap(new self(['nome' => 'A definir', 'sigla' => 'AD', 'ordem' => 99]), function (self $n) {
            $n->provisorio = true;
            $n->save();
        });
    }

    /** Coralista que lidera o naipe (um por naipe). */
    public function lider(): BelongsTo
    {
        return $this->belongsTo(Coralista::class, 'lider_coralista_id');
    }

    public function subnaipes(): HasMany
    {
        return $this->hasMany(Subnaipe::class)->orderBy('ordem')->orderBy('nome');
    }

    public function coralistas(): HasMany
    {
        return $this->hasMany(Coralista::class);
    }
}
