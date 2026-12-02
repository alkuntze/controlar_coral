<?php

namespace Database\Factories;

use App\Enums\StatusObra;
use App\Models\Obra;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Obra> */
class ObraFactory extends Factory
{
    public function definition(): array
    {
        return [
            'titulo' => ucfirst(fake()->words(3, true)),
            'compositor' => fake()->name(),
            'formacao' => 'SATB',
            'idioma' => 'Português',
            'status' => StatusObra::EmEstudo,
        ];
    }
}
