<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lugar do coralista no mapa de palco. Fileira 1 = frente; coluna 1 = esquerda de quem olha o palco. */
class EventoPosicao extends Model
{
    protected $table = 'evento_posicoes';

    protected $fillable = ['evento_id', 'coralista_id', 'fileira', 'coluna'];

    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }
}
