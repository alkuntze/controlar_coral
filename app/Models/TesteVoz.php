<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teste de voz, que direciona o coralista ao naipe. Uma vez por pessoa; outro só se a voz mudar.
 * Tabela filha de coralistas: sempre acessada pelo coralista, que já é do coral atual.
 */
class TesteVoz extends Model
{
    protected $table = 'testes_voz';

    protected $fillable = ['data', 'naipe_id', 'subnaipe_id', 'observacoes', 'user_id'];

    protected function casts(): array
    {
        return ['data' => 'date'];
    }

    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }

    public function naipe(): BelongsTo
    {
        return $this->belongsTo(Naipe::class);
    }

    public function subnaipe(): BelongsTo
    {
        return $this->belongsTo(Subnaipe::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
