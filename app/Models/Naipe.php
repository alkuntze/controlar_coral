<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Naipe extends Model
{
    use HasFactory;

    protected $table = 'naipes';

    protected $fillable = ['nome', 'sigla', 'ordem'];

    public function subnaipes(): HasMany
    {
        return $this->hasMany(Subnaipe::class)->orderBy('ordem')->orderBy('nome');
    }

    public function coralistas(): HasMany
    {
        return $this->hasMany(Coralista::class);
    }
}
