<?php

namespace Database\Factories;

use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Models\Naipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Coralista> */
class CoralistaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telefone' => '55'.fake()->numerify('519########'),
            'data_nascimento' => fake()->dateTimeBetween('-70 years', '-15 years'),
            'data_entrada' => fake()->dateTimeBetween('-10 years', 'now'),
            'naipe_id' => Naipe::factory(),
            'subnaipe_id' => null,
            'situacao' => SituacaoCoralista::Ativo,
        ];
    }

    /** Abre o histórico de naipe e situação, como o cadastro pela tela faz. */
    public function configure(): static
    {
        return $this->afterCreating(function (Coralista $coralista) {
            $coralista->historicoNaipes()->create([
                'naipe_id' => $coralista->naipe_id,
                'subnaipe_id' => $coralista->subnaipe_id,
                'inicio' => $coralista->data_entrada,
            ]);
            $coralista->historicoSituacoes()->create([
                'situacao' => $coralista->situacao,
                'inicio' => $coralista->data_entrada,
                'motivo' => 'Cadastro',
            ]);
        });
    }

    public function situacao(SituacaoCoralista $situacao): static
    {
        return $this->state(fn () => ['situacao' => $situacao]);
    }
}
