<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Naipe extends Model
{
    use Auditavel, HasFactory, PertenceAoCoral;

    protected $table = 'naipes';

    protected $fillable = ['nome', 'sigla', 'ordem', 'lider_coralista_id'];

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
