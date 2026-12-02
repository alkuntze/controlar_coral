<?php

namespace Database\Seeders;

use App\Models\Ocasiao;
use Illuminate\Database\Seeder;

/** Tempos litúrgicos e ocasiões do repertório. Idempotente. */
class OcasiaoSeeder extends Seeder
{
    public function run(): void
    {
        $ocasioes = ['Advento', 'Natal', 'Quaresma', 'Semana Santa', 'Páscoa', 'Pentecostes', 'Tempo Comum', 'Mariana', 'Casamento', 'Exéquias'];

        foreach ($ocasioes as $ordem => $nome) {
            Ocasiao::updateOrCreate(['nome' => $nome], ['ordem' => $ordem + 1]);
        }
    }
}
