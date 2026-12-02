<?php

namespace Database\Factories;

use App\Models\GrupoWhatsapp;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GrupoWhatsapp> */
class GrupoWhatsappFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => 'Grupo '.fake()->unique()->word(),
            'descricao' => null,
            'link_convite' => 'https://chat.whatsapp.com/'.fake()->regexify('[A-Za-z0-9]{22}'),
            'ativo' => true,
        ];
    }
}
