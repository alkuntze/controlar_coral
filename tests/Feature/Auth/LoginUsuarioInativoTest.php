<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginUsuarioInativoTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_inativo_nao_entra(): void
    {
        $user = User::factory()->create(['ativo' => false]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Seu acesso está desativado. Fale com o administrador do coral.']);

        $this->assertGuest();
    }

    public function test_cadastro_publico_esta_desligado(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
