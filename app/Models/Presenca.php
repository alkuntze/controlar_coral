<?php

namespace App\Models;

use App\Enums\StatusPresenca;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presenca extends Model
{
    protected $table = 'presencas';

    protected $fillable = ['ensaio_id', 'coralista_id', 'naipe_id', 'status', 'observacao', 'user_id'];

    protected function casts(): array
    {
        return [
            'status' => StatusPresenca::class,
        ];
    }

    public function ensaio(): BelongsTo
    {
        return $this->belongsTo(Ensaio::class);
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
