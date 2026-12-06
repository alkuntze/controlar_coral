<?php

namespace Tests\Feature;

use App\Models\Coralista;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UsuarioControllerTest extends TestCase
{
    use RefreshDatabase;

    private function dadosNovo(array $extra = []): array
    {
        return [
            'name' => 'Pessoa Nova', 'email' => 'nova@teste.local', 'perfil_id' => $this->perfil('Regente')->id,
            'ativo' => '1', 'password' => 'senha-segura-1', 'password_confirmation' => 'senha-segura-1',
            ...$extra,
        ];
    }

    public function test_so_quem_gerencia_usuarios_acessa(): void
    {
        $this->actingAs(User::factory()->create())->get(route('usuarios.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('usuarios.index'))->assertOk();
    }

    public function test_lista_so_os_usuarios_deste_coral(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Daqui']);
        $this->noOutroCoral(fn () => User::factory()->create(['name' => 'De Fora']));

        $this->actingAs($admin)->get(route('usuarios.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('usuarios.data', 2)
                ->where('usuarios.data', fn ($lista) => collect($lista)->pluck('name')->doesntContain('De Fora')));
    }

    public function test_cadastra_conta_nova_com_o_perfil_do_coral(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), $this->dadosNovo())
            ->assertRedirect(route('usuarios.index'));

        $nova = User::where('email', 'nova@teste.local')->sole();
        $this->assertSame('Regente', $this->vinculo($nova)->perfil->nome);
        $this->assertTrue(Hash::check('senha-segura-1', $nova->password));
    }

    public function test_email_de_outro_coral_so_ganha_vinculo_e_mantem_a_senha(): void
    {
        $pessoa = $this->noOutroCoral(fn () => User::factory()->create(['email' => 'nova@teste.local', 'password' => 'senha-dela']));

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), $this->dadosNovo(['name' => '', 'password' => '', 'password_confirmation' => '']))
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame(2, $pessoa->vinculos()->count());
        $this->assertSame('Regente', $this->vinculo($pessoa)->perfil->nome);
        $this->assertTrue(Hash::check('senha-dela', $pessoa->fresh()->password));
    }

    public function test_conta_nova_exige_nome_e_senha(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), $this->dadosNovo(['name' => '', 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasErrors(['name', 'password']);
    }

    public function test_quem_ja_e_do_coral_nao_entra_de_novo(): void
    {
        $existente = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), $this->dadosNovo(['email' => $existente->email]))
            ->assertSessionHasErrors('email');
    }

    public function test_perfil_de_outro_coral_e_recusado(): void
    {
        $perfilDeFora = $this->noOutroCoral(fn ($coral) => $coral->perfilPorNome('Regente'));

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), $this->dadosNovo(['perfil_id' => $perfilDeFora->id]))
            ->assertSessionHasErrors('perfil_id');
    }

    public function test_perfil_so_do_proprio_naipe_exige_coralista(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), $this->dadosNovo(['perfil_id' => $this->perfil('Chefe de naipe')->id]))
            ->assertSessionHasErrors('coralista_id');
    }

    public function test_coralista_nao_pode_ficar_ligado_a_dois_usuarios(): void
    {
        $coralista = Coralista::factory()->create();
        $this->vinculo(User::factory()->create())->update(['coralista_id' => $coralista->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), $this->dadosNovo(['coralista_id' => $coralista->id]))
            ->assertSessionHasErrors('coralista_id');
    }

    public function test_editar_sem_senha_mantem_a_senha(): void
    {
        $usuario = User::factory()->create();
        $senhaAntes = $usuario->password;

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('usuarios.update', $usuario), [
                'name' => 'Nome Novo', 'email' => $usuario->email,
                'perfil_id' => $this->perfil('Secretária')->id, 'ativo' => '1',
            ])
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame('Nome Novo', $usuario->fresh()->name);
        $this->assertSame($senhaAntes, $usuario->fresh()->password);
        $this->assertSame('Secretária', $this->vinculo($usuario)->perfil->nome);
    }

    public function test_conta_de_varios_corais_nao_tem_nome_nem_senha_alterados_aqui(): void
    {
        $usuario = User::factory()->create(['name' => 'Original']);
        $this->noOutroCoral(function ($coral) use ($usuario) {
            $usuario->vinculos()->make(['perfil_id' => $coral->perfilPorNome('Regente')->id, 'ativo' => true])
                ->forceFill(['coral_id' => $coral->id])->save();
        });
        $senhaAntes = $usuario->password;

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('usuarios.update', $usuario), [
                'name' => 'Trocado', 'email' => 'trocado@teste.local', 'perfil_id' => $this->perfil('Regente')->id,
                'ativo' => '1', 'password' => 'senha-nova-123', 'password_confirmation' => 'senha-nova-123',
            ])
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame('Original', $usuario->fresh()->name);
        $this->assertSame($senhaAntes, $usuario->fresh()->password);
    }

    public function test_usuario_de_outro_coral_nao_abre(): void
    {
        $deFora = $this->noOutroCoral(fn () => User::factory()->create());

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('usuarios.edit', $deFora))
            ->assertNotFound();
    }

    public function test_o_coral_nao_fica_sem_administrador(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('usuarios.update', $admin), [
                'name' => $admin->name, 'email' => $admin->email, 'perfil_id' => $this->perfil('Regente')->id, 'ativo' => '1',
            ])
            ->assertSessionHasErrors('perfil_id');

        $this->assertTrue($this->vinculo($admin)->perfil->administrador);
    }

    public function test_remover_desfaz_o_vinculo_e_mantem_a_conta(): void
    {
        $admin = User::factory()->admin()->create();
        $outro = User::factory()->create();

        $this->actingAs($admin)->delete(route('usuarios.destroy', $outro))->assertSessionHas('sucesso');
        $this->assertNotNull($outro->fresh());
        $this->assertSame(0, $outro->vinculos()->count());

        $this->actingAs($admin)->delete(route('usuarios.destroy', $admin))->assertSessionHas('erro');
        $this->assertSame(1, $admin->vinculos()->count());
    }

    public function test_formulario_oferece_os_perfis_do_coral(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('usuarios.create'))
            ->assertInertia(fn (Assert $page) => $page->has('perfis', 5));
    }
}
