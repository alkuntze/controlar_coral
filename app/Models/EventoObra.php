<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Uma obra no setlist do evento. */
class EventoObra extends Model
{
    protected $table = 'evento_obras';

    protected $fillable = ['evento_id', 'obra_id', 'ordem', 'observacao'];

    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }
}
