<?php

namespace Database\Factories;

use App\Models\Ensaio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ensaio> */
class EnsaioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'data' => today()->subDays(fake()->numberBetween(1, 60)),
            'hora_inicio' => '19:30',
            'hora_fim' => '21:30',
            'local' => 'Salão paroquial',
        ];
    }

    public function cancelado(): static
    {
        return $this->state(fn () => ['cancelado' => true]);
    }
}
