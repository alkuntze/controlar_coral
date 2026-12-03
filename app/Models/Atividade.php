<?php

namespace App\Models;

use App\Enums\AcaoAtividade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Uma linha do log do sistema. Criada só por App\Support\Auditoria\Auditoria. */
class Atividade extends Model
{
    protected $table = 'atividades';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'acao' => AcaoAtividade::class,
            'antes' => 'array',
            'depois' => 'array',
            'detalhes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
