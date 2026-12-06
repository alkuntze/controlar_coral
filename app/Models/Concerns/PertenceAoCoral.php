<?php

namespace App\Models\Concerns;

use App\Exceptions\CoralNaoDefinido;
use App\Models\Coral;
use App\Support\CoralAtual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro que pertence a um coral: as consultas só enxergam o coral atual e o registro novo
 * nasce nele. Sem coral definido, numa requisição web a consulta falha (nunca traz tudo);
 * no console (migrations, seeders, comandos) fica liberada.
 */
trait PertenceAoCoral
{
    public static function bootPertenceAoCoral(): void
    {
        static::addGlobalScope('coral', function (Builder $query) {
            $id = CoralAtual::id();

            if ($id !== null) {
                $query->where($query->getModel()->qualifyColumn('coral_id'), $id);
            } elseif (! app()->runningInConsole()) {
                throw new CoralNaoDefinido(class_basename($query->getModel()));
            }
        });

        static::creating(function (Model $model) {
            $model->coral_id ??= CoralAtual::exigirId(class_basename($model));
        });
    }

    public function coral(): BelongsTo
    {
        return $this->belongsTo(Coral::class);
    }
}
