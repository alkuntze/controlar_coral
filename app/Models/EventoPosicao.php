<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lugar do coralista no mapa de palco. Fileira 1 = frente; coluna 1 = esquerda de quem olha o palco. */
class EventoPosicao extends Model
{
    protected $table = 'evento_posicoes';

    protected $fillable = ['evento_id', 'coralista_id', 'fileira', 'coluna'];
}
