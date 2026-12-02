<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tempo litúrgico ou ocasião (Advento, Natal, Casamento...). */
class Ocasiao extends Model
{
    protected $table = 'ocasioes';

    protected $fillable = ['nome', 'ordem'];
}
