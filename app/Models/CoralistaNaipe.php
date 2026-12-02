<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Histórico de naipe/subnaipe do coralista. O registro com fim nulo é o atual. */
class CoralistaNaipe extends Model
{
    protected $table = 'coralista_naipes';

    protected $fillable = ['coralista_id', 'naipe_id', 'subnaipe_id', 'inicio', 'fim', 'user_id'];

    protected function casts(): array
    {
        return ['inicio' => 'date', 'fim' => 'date'];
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
