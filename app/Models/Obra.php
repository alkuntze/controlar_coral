<?php

namespace App\Models;

use App\Enums\StatusObra;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Obra extends Model
{
    use Auditavel, HasFactory, PertenceAoCoral;

    protected $table = 'obras';

    protected $fillable = ['titulo', 'compositor', 'arranjador', 'formacao', 'idioma', 'status', 'observacoes'];

    protected function casts(): array
    {
        return ['status' => StatusObra::class];
    }

    protected static function booted(): void
    {
        static::saving(function (Obra $obra) {
            $obra->busca = self::normalizar("{$obra->titulo} {$obra->compositor} {$obra->arranjador}");
        });

        // Apaga os arquivos do disco junto com a obra.
        static::deleting(fn (Obra $obra) => $obra->arquivos->each->delete());
    }

    /** Minúsculas e sem acento, para a busca. */
    public static function normalizar(string $texto): string
    {
        return Str::of($texto)->ascii()->lower()->squish()->value();
    }

    /** "Vivaldi · arr. Fulano", para listas e mensagens. */
    public function autoria(): ?string
    {
        $partes = array_filter([$this->compositor, $this->arranjador ? "arr. {$this->arranjador}" : null]);

        return $partes ? implode(' · ', $partes) : null;
    }

    public function ocasioes(): BelongsToMany
    {
        return $this->belongsToMany(Ocasiao::class, 'obra_ocasiao')->orderBy('ordem');
    }

    /** Solistas da obra, na ordem combinada. */
    public function solistas(): HasMany
    {
        return $this->hasMany(ObraSolista::class)->orderBy('ordem');
    }

    /** @return list<string> "Maria Souza (estrofe 2)", na ordem. */
    public function solistasTexto(): array
    {
        return $this->solistas()->with('coralista:id,nome')->get()
            ->map(fn (ObraSolista $s) => $s->coralista->nome.($s->observacao ? " ({$s->observacao})" : ''))
            ->all();
    }

    public function arquivos(): HasMany
    {
        return $this->hasMany(ObraArquivo::class);
    }

    public function scopeBuscar(Builder $query, string $termo): Builder
    {
        $termo = self::normalizar($termo);

        return $termo === '' ? $query : $query->where('busca', 'like', '%'.addcslashes($termo, '%_\\').'%');
    }
}
