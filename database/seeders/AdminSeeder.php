<?php

namespace Database\Seeders;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Cria o administrador master. Pode rodar de novo sem risco:
 * se o e-mail já existe, garante perfil admin, ativo e master, mas não troca a senha.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('coral.admin.email');

        if (blank($email)) {
            throw new RuntimeException('Defina ADMIN_EMAIL no .env para criar o administrador master.');
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->forceFill(['perfil' => Perfil::Admin, 'ativo' => true, 'master' => true])->save();
            $this->command?->info("Administrador {$email} já existe: perfil e situação garantidos, senha mantida.");

            return;
        }

        $senha = config('coral.admin.password');
        $gerada = blank($senha);

        if ($gerada) {
            $senha = Str::password(16, symbols: false);
        }

        User::forceCreate([
            'name' => config('coral.admin.name'),
            'email' => $email,
            'password' => $senha,
            'perfil' => Perfil::Admin,
            'ativo' => true,
            'master' => true,
            'email_verified_at' => now(),
        ]);

        $this->command?->info("Administrador master criado: {$email}");

        if ($gerada) {
            $this->command?->warn("Senha gerada (anote, não será mostrada de novo): {$senha}");
        }
    }
}
