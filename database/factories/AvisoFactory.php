<?php

namespace Database\Factories;

use App\Models\Aviso;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Aviso> */
class AvisoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'titulo' => ucfirst(fake()->words(3, true)),
            'corpo' => fake()->paragraph(),
            'para_todos' => true,
        ];
    }
}
