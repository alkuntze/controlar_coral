<?php

namespace App\Models;

use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Model;

/** Tempo litúrgico ou ocasião (Advento, Natal, Casamento...). */
class Ocasiao extends Model
{
    use PertenceAoCoral;

    protected $table = 'ocasioes';

    protected $fillable = ['nome', 'ordem'];
}
