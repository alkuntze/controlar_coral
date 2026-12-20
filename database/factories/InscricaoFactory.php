<?php

namespace Database\Factories;

use App\Enums\SituacaoInscricao;
use App\Models\Inscricao;
use App\Models\InscricaoPeriodo;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Inscricao> */
class InscricaoFactory extends Factory
{
    protected $model = Inscricao::class;

    public function definition(): array
    {
        return [
            'periodo_id' => fn () => InscricaoPeriodo::firstOrCreate(
                ['ano' => 2027],
                ['abre_em' => today()->subWeek(), 'encerra_em' => today()->addMonth()],
            )->id,
            'nome' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telefone' => '55'.fake()->unique()->numerify('499########'),
            'data_nascimento' => '1990-05-20',
            'consentimento_em' => now(),
            'consentimento_versao' => Inscricao::VERSAO_TERMO,
            'situacao' => SituacaoInscricao::Nova,
        ];
    }
}
