<?php

namespace App\Models;

use App\Enums\StatusPresenca;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Chamada depois do evento. O registro no log é um resumo por chamada (Auditoria::complementar no evento). */
class EventoPresenca extends Model
{
    protected $table = 'evento_presencas';

    protected $fillable = ['evento_id', 'coralista_id', 'naipe_id', 'status', 'user_id'];

    protected function casts(): array
    {
        return [
            'status' => StatusPresenca::class,
        ];
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }

    public function naipe(): BelongsTo
    {
        return $this->belongsTo(Naipe::class);
    }
}
