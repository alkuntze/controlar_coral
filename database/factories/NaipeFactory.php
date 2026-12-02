<?php

namespace Database\Factories;

use App\Models\Naipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Naipe> */
class NaipeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->unique()->word(),
            'sigla' => strtoupper(fake()->unique()->lexify('??')),
            'ordem' => fake()->numberBetween(1, 9),
        ];
    }
}
