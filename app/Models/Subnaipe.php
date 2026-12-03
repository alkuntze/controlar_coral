<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subnaipe extends Model
{
    use Auditavel, HasFactory;

    protected $table = 'subnaipes';

    protected $fillable = ['naipe_id', 'nome', 'ordem'];

    public function naipe(): BelongsTo
    {
        return $this->belongsTo(Naipe::class);
    }

    public function descricaoAuditoria(): string
    {
        return $this->nome.($this->naipe ? " ({$this->naipe->nome})" : '');
    }
}
