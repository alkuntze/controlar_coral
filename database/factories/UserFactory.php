<?php

namespace Database\Factories;

use App\Enums\Perfil;
use App\Models\Coralista;
use App\Models\Naipe;
use App\Models\PerfilAcesso;
use App\Models\User;
use App\Models\Vinculo;
use App\Support\CoralAtual;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'perfil' => Perfil::Regente,
            'ativo' => true,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /** Nome do perfil padrão de cada valor antigo de users.perfil. */
    private const PERFIS = [
        'admin' => 'Administrador',
        'regente' => 'Regente',
        'secretaria' => 'Secretária',
        'chefe_naipe' => 'Chefe de naipe',
    ];

    /**
     * Com um coral definido (CoralAtual), o usuário ganha vínculo nele com o perfil padrão
     * equivalente ao atributo "perfil" (comPerfil() troca por outro).
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            $coral = CoralAtual::coral();

            if (! $coral || $user->vinculos()->where('coral_id', $coral->id)->exists()) {
                return;
            }

            $valor = $user->getAttributes()['perfil'] ?? 'regente';
            $valor = $valor instanceof Perfil ? $valor->value : $valor;
            $nome = self::PERFIS[$valor] ?? 'Regente';

            $vinculo = new Vinculo(['perfil_id' => $coral->perfis()->where('nome', $nome)->value('id'), 'ativo' => true]);
            $vinculo->coral_id = $coral->id;
            $vinculo->user_id = $user->id;
            $vinculo->save();
        });
    }

    /** Vínculo com um perfil do coral atual pelo nome (ex.: "Pastor") ou pelo model. */
    public function comPerfil(PerfilAcesso|string $perfil): static
    {
        $nome = $perfil instanceof PerfilAcesso ? $perfil->nome : $perfil;

        return $this->afterCreating(function (User $user) use ($nome) {
            $user->vinculos()->where('coral_id', CoralAtual::id())
                ->update(['perfil_id' => CoralAtual::coral()->perfis()->where('nome', $nome)->value('id')]);
            $user->esquecerVinculo();
        });
    }

    /**
     * Usuário com perfil de administrador (acesso total).
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'perfil' => Perfil::Admin,
        ]);
    }

    /**
     * Chefe de naipe ligado a um coralista que lidera o naipe dado.
     * Sem $lider, cria um coralista novo no naipe para liderar.
     */
    public function chefeDe(Naipe $naipe, ?Coralista $lider = null): static
    {
        return $this->state(fn () => ['perfil' => Perfil::ChefeNaipe])
            ->afterCreating(function (User $user) use ($naipe, $lider) {
                $coralista = $lider ?? Coralista::factory()->create(['naipe_id' => $naipe->id]);
                $naipe->update(['lider_coralista_id' => $coralista->id]);
                $user->vinculos()->where('coral_id', CoralAtual::id())->update(['coralista_id' => $coralista->id]);
            });
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
