<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Registro filho (subnaipe, arquivo de obra) que aparece direto na URL: só existe se o pai
 * é do coral atual. O model define RELACAO_DO_CORAL com o nome da relação com o pai.
 */
trait PertenceAoCoralPeloPai
{
    public static function bootPertenceAoCoralPeloPai(): void
    {
        static::addGlobalScope('coral', fn (Builder $query) => $query->whereHas(static::RELACAO_DO_CORAL));
    }
}
