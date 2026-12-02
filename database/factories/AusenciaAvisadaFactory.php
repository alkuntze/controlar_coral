<?php

namespace Database\Factories;

use App\Models\AusenciaAvisada;
use App\Models\Coralista;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AusenciaAvisada> */
class AusenciaAvisadaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'coralista_id' => Coralista::factory(),
            'data_inicio' => today(),
            'data_fim' => today(),
            'motivo' => 'Viagem',
        ];
    }
}
