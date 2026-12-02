<?php

namespace Database\Factories;

use App\Enums\TipoEvento;
use App\Models\Evento;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Evento> */
class EventoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tipo' => TipoEvento::Celebracao,
            'titulo' => 'Missa '.fake()->words(2, true),
            'data' => today()->addDays(fake()->numberBetween(1, 30)),
            'hora_inicio' => '19:00',
            'horario_chegada' => '18:30',
            'local' => 'Igreja matriz',
        ];
    }
}
