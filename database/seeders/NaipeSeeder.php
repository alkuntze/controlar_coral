<?php

namespace Database\Seeders;

use App\Models\Naipe;
use Illuminate\Database\Seeder;

/** Os 4 naipes, com duas subdivisões cada (ajustáveis depois pela tela de naipes). */
class NaipeSeeder extends Seeder
{
    public function run(): void
    {
        $naipes = [
            ['nome' => 'Soprano', 'sigla' => 'S'],
            ['nome' => 'Contralto', 'sigla' => 'C'],
            ['nome' => 'Tenor', 'sigla' => 'T'],
            ['nome' => 'Baixo', 'sigla' => 'B'],
        ];

        foreach ($naipes as $ordem => $dados) {
            $naipe = Naipe::firstOrCreate(['sigla' => $dados['sigla']], [...$dados, 'ordem' => $ordem + 1]);

            if ($naipe->wasRecentlyCreated) {
                foreach ([1, 2] as $n) {
                    $naipe->subnaipes()->create(['nome' => $dados['sigla'].$n, 'ordem' => $n]);
                }
            }
        }
    }
}
