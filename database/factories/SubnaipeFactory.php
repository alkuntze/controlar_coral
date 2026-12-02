<?php

namespace Database\Factories;

use App\Models\Naipe;
use App\Models\Subnaipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Subnaipe> */
class SubnaipeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'naipe_id' => Naipe::factory(),
            'nome' => fake()->unique()->bothify('?#'),
            'ordem' => fake()->numberBetween(1, 3),
        ];
    }
}
