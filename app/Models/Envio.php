<?php

namespace App\Models;

use App\Enums\Canal;
use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * O que foi mandado por e-mail ou compartilhado no WhatsApp.
 * No WhatsApp o registro é feito ao clicar em "Copiar e abrir o grupo": não há como saber se a mensagem foi enviada.
 */
class Envio extends Model
{
    use PertenceAoCoral;

    protected $table = 'envios';

    protected $fillable = ['canal', 'grupo_whatsapp_id', 'coralista_id', 'texto', 'user_id'];

    protected function casts(): array
    {
        return ['canal' => Canal::class];
    }

    /** Aviso, evento ou arquivo de obra (entregas seguintes). Null em mensagem avulsa. */
    public function enviavel(): MorphTo
    {
        return $this->morphTo();
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoWhatsapp::class, 'grupo_whatsapp_id');
    }

    /** Conversa individual (wa.me) com este coralista. */
    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
