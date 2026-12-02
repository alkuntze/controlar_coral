<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subnaipe extends Model
{
    use HasFactory;

    protected $table = 'subnaipes';

    protected $fillable = ['naipe_id', 'nome', 'ordem'];

    public function naipe(): BelongsTo
    {
        return $this->belongsTo(Naipe::class);
    }
}
