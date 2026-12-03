<?php

namespace App\Models\Concerns;

use App\Support\Auditoria\Auditoria;

/**
 * Registra no log do sistema cada inclusão, alteração e exclusão do model, com os valores antes e depois.
 * Operações em massa (query builder, sync de pivô) não disparam estes eventos: o controller registra à parte.
 */
trait Auditavel
{
    public static function bootAuditavel(): void
    {
        static::created(fn ($model) => Auditoria::criado($model));
        static::updated(fn ($model) => Auditoria::alterado($model));
        static::deleted(fn ($model) => Auditoria::excluido($model));
    }

    /** Como o registro aparece no log (ex.: "Maria Silva"). */
    public function descricaoAuditoria(): string
    {
        foreach (['nome', 'titulo', 'name'] as $campo) {
            if (filled($this->getAttribute($campo))) {
                return (string) $this->getAttribute($campo);
            }
        }

        return '#'.$this->getKey();
    }
}
