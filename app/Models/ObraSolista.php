<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Coralista que sola numa obra, com a observação (ex.: "estrofe 2"). */
class ObraSolista extends Model
{
    protected $table = 'obra_solistas';

    protected $fillable = ['coralista_id', 'observacao', 'ordem'];

    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }

    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }
}
