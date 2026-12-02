<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Coralista;
use App\Models\Naipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_so_administrador_acessa_usuarios(): void
    {
        $this->actingAs(User::factory()->create())->get(route('usuarios.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('usuarios.index'))->assertOk();
    }

    public function test_admin_cadastra_chefe_de_naipe_que_tambem_e_coralista(): void
    {
        $naipe = Naipe::factory()->create();
        $coralista = Coralista::factory()->create(['naipe_id' => $naipe->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), [
                'name' => 'Chefe Tenor',
                'email' => 'chefe@teste.local',
                'perfil' => 'chefe_naipe',
                'naipe_id' => $naipe->id,
                'coralista_id' => $coralista->id,
                'ativo' => '1',
                'password' => 'senha-segura-1',
                'password_confirmation' => 'senha-segura-1',
            ])
            ->assertRedirect(route('usuarios.index'));

        $chefe = User::where('email', 'chefe@teste.local')->sole();
        $this->assertSame(Perfil::ChefeNaipe, $chefe->perfil);
        $this->assertSame($naipe->id, $chefe->naipe_id);
        $this->assertSame($coralista->id, $chefe->coralista_id);
        $this->assertNotNull($chefe->email_verified_at);
    }

    public function test_chefe_de_naipe_exige_naipe(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), [
                'name' => 'Chefe', 'email' => 'c@teste.local', 'perfil' => 'chefe_naipe',
                'password' => 'senha-segura-1', 'password_confirmation' => 'senha-segura-1',
            ])
            ->assertSessionHasErrors(['naipe_id' => 'Informe o naipe do chefe de naipe.']);
    }

    public function test_coralista_nao_pode_ficar_ligado_a_dois_usuarios(): void
    {
        $coralista = Coralista::factory()->create();
        User::factory()->create(['coralista_id' => $coralista->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), [
                'name' => 'Outro', 'email' => 'o@teste.local', 'perfil' => 'regente',
                'coralista_id' => $coralista->id,
                'password' => 'senha-segura-1', 'password_confirmation' => 'senha-segura-1',
            ])
            ->assertSessionHasErrors('coralista_id');
    }

    public function test_editar_sem_senha_mantem_a_senha(): void
    {
        $usuario = User::factory()->create();
        $senhaAntes = $usuario->password;

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('usuarios.update', $usuario), [
                'name' => 'Nome Novo', 'email' => $usuario->email, 'perfil' => 'regente', 'ativo' => '1',
            ])
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame('Nome Novo', $usuario->fresh()->name);
        $this->assertSame($senhaAntes, $usuario->fresh()->password);
    }

    public function test_master_nao_pode_ser_rebaixado_nem_desativado_pela_tela(): void
    {
        $master = User::factory()->admin()->create(['master' => true]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('usuarios.update', $master), [
                'name' => $master->name, 'email' => $master->email, 'perfil' => 'regente',
            ])
            ->assertSessionHasErrors(['perfil', 'ativo']);

        $this->assertSame(Perfil::Admin, $master->fresh()->perfil);
        $this->assertTrue($master->fresh()->ativo);
    }

    public function test_master_nao_pode_ser_excluido_pela_tela(): void
    {
        $master = User::factory()->admin()->create(['master' => true]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('usuarios.destroy', $master))
            ->assertSessionHas('erro');

        $this->assertNotNull($master->fresh());
    }

    public function test_admin_exclui_outro_usuario_mas_nao_a_si_mesmo(): void
    {
        $admin = User::factory()->admin()->create();
        $outro = User::factory()->create();

        $this->actingAs($admin)->delete(route('usuarios.destroy', $outro));
        $this->assertNull($outro->fresh());

        $this->actingAs($admin)->delete(route('usuarios.destroy', $admin))->assertSessionHas('erro');
        $this->assertNotNull($admin->fresh());
    }
}
