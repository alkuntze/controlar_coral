<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_o_administrador_master_com_a_senha_do_env(): void
    {
        config(['coral.admin' => ['name' => 'Admin', 'email' => 'admin@teste.local', 'password' => 'senha-secreta']]);

        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@teste.local')->sole();
        $this->assertSame(Perfil::Admin, $admin->perfil);
        $this->assertTrue($admin->ativo);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('senha-secreta', $admin->password));
    }

    public function test_gera_senha_quando_o_env_nao_define(): void
    {
        config(['coral.admin' => ['name' => 'Admin', 'email' => 'admin@teste.local', 'password' => null]]);

        $this->seed(AdminSeeder::class);

        $this->assertNotEmpty(User::where('email', 'admin@teste.local')->sole()->password);
    }

    public function test_rodar_de_novo_nao_troca_a_senha_e_restaura_o_perfil(): void
    {
        $existente = User::factory()->create([
            'email' => 'admin@teste.local',
            'password' => 'senha-original',
            'ativo' => false,
        ]);
        config(['coral.admin' => ['name' => 'Admin', 'email' => 'admin@teste.local', 'password' => 'outra-senha']]);

        $this->seed(AdminSeeder::class);

        $existente->refresh();
        $this->assertSame(1, User::count());
        $this->assertSame(Perfil::Admin, $existente->perfil);
        $this->assertTrue($existente->ativo);
        $this->assertTrue(Hash::check('senha-original', $existente->password));
    }

    public function test_exige_admin_email(): void
    {
        config(['coral.admin.email' => null]);

        $this->expectException(RuntimeException::class);

        $this->seed(AdminSeeder::class);
    }

    public function test_administrador_passa_em_qualquer_permissao(): void
    {
        Gate::define('gerenciar-coralistas', fn () => false);

        $this->assertTrue(Gate::forUser(User::factory()->admin()->create())->allows('gerenciar-coralistas'));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('gerenciar-coralistas'));
    }
}
