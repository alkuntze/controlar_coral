<?php

namespace App\Models;

use App\Enums\TipoArquivo;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoralPeloPai;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Partitura ou kit de áudio de uma obra. Fica no disco "local" (privado);
 * os coralistas, que não fazem login, acessam pelo link público /k/{token_publico}.
 */
class ObraArquivo extends Model
{
    use Auditavel, HasFactory, PertenceAoCoralPeloPai;

    public const RELACAO_DO_CORAL = 'obra';

    protected $table = 'obra_arquivos';

    protected $fillable = ['tipo', 'naipe_id', 'subnaipe_id', 'titulo', 'path', 'mime', 'tamanho'];

    protected function casts(): array
    {
        return ['tipo' => TipoArquivo::class];
    }

    protected static function booted(): void
    {
        static::creating(function (ObraArquivo $arquivo) {
            $arquivo->token_publico ??= self::gerarToken();
        });

        static::deleted(fn (ObraArquivo $arquivo) => Storage::disk('local')->delete($arquivo->path));
    }

    public static function gerarToken(): string
    {
        return Str::random(32);
    }

    /** Troca o link público: o anterior deixa de funcionar. */
    public function novoLink(): void
    {
        $this->token_publico = self::gerarToken();
        $this->save();
    }

    public function linkPublico(): string
    {
        return route('kit.show', $this->token_publico);
    }

    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }

    public function naipe(): BelongsTo
    {
        return $this->belongsTo(Naipe::class);
    }

    public function subnaipe(): BelongsTo
    {
        return $this->belongsTo(Subnaipe::class);
    }

    public function ehAudio(): bool
    {
        return str_starts_with($this->mime, 'audio/') || in_array($this->mime, ['video/mp4', 'video/webm'], true);
    }

    /** "Tenor (T1)", "Tenor" ou "Todos". */
    public function destino(): string
    {
        if (! $this->naipe) {
            return 'Todos';
        }

        return $this->subnaipe ? "{$this->naipe->nome} ({$this->subnaipe->nome})" : $this->naipe->nome;
    }

    public function descricaoAuditoria(): string
    {
        return $this->tipo?->label().': '.$this->titulo.' — '.($this->obra?->titulo ?? 'obra');
    }
}
