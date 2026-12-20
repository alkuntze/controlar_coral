<?php

namespace Tests\Feature;

use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\PerfilAcesso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Perfis configuráveis: o cadastro e o efeito das permissões. */
class PerfisDeAcessoTest extends TestCase
{
    use RefreshDatabase;

    private function perfilCom(array $permissoes, bool $soProprioNaipe = false): PerfilAcesso
    {
        $perfil = new PerfilAcesso(['nome' => 'Personalizado', 'permissoes' => $permissoes, 'so_proprio_naipe' => $soProprioNaipe]);
        $perfil->coral_id = $this->coral->id;
        $perfil->save();

        return $perfil;
    }

    public function test_admin_cria_perfil_com_permissoes(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('perfis.store'), [
                'nome' => 'Diretor', 'descricao' => 'Diretoria',
                'permissoes' => ['coralistas.ver', 'eventos.ver', 'chave.inventada'],
            ])
            ->assertSessionHasErrors('permissoes.2');

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('perfis.store'), ['nome' => 'Tesoureiro', 'permissoes' => ['eventos.ver', 'coralistas.ver']])
            ->assertRedirect(route('perfis.index'));

        $perfil = $this->perfil('Tesoureiro');
        $this->assertSame(['coralistas.ver', 'eventos.ver'], $perfil->permissoes);
        $this->assertFalse($perfil->administrador);
    }

    public function test_perfil_sem_permissao_e_recusado(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('perfis.store'), ['nome' => 'Vazio'])
            ->assertSessionHasErrors('permissoes');
    }

    public function test_nome_repetido_no_mesmo_coral_e_recusado(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('perfis.store'), ['nome' => 'Regente', 'permissoes' => ['eventos.ver']])
            ->assertSessionHasErrors('nome');
    }

    public function test_perfil_administrador_nao_se_edita_nem_se_exclui(): void
    {
        $admin = User::factory()->admin()->create();
        $perfil = $this->perfil('Administrador');

        $this->actingAs($admin)->get(route('perfis.edit', $perfil))->assertForbidden();
        $this->actingAs($admin)->delete(route('perfis.destroy', $perfil))->assertForbidden();
    }

    public function test_perfil_em_uso_nao_se_exclui(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->comPerfil('Pastor')->create();

        $this->actingAs($admin)->delete(route('perfis.destroy', $this->perfil('Pastor')))->assertSessionHas('erro');
        $this->assertNotNull($this->perfil('Pastor'));

        $livre = $this->perfilCom(['eventos.ver']);
        $this->actingAs($admin)->delete(route('perfis.destroy', $livre))->assertRedirect(route('perfis.index'));
        $this->assertNull($livre->fresh());
    }

    public function test_perfil_de_outro_coral_nao_abre(): void
    {
        $deFora = $this->noOutroCoral(fn ($coral) => $coral->perfilPorNome('Regente'));

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('perfis.edit', $deFora))
            ->assertNotFound();
    }

    public function test_so_quem_gerencia_perfis_acessa(): void
    {
        $this->actingAs(User::factory()->create())->get(route('perfis.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('perfis.index'))
            ->assertInertia(fn (Assert $page) => $page->has('perfis', 6));
    }

    public function test_pastor_so_consulta(): void
    {
        $pastor = User::factory()->comPerfil('Pastor')->create();
        $ensaio = Ensaio::factory()->create();

        $this->actingAs($pastor)->get(route('ensaios.index'))->assertOk();
        $this->actingAs($pastor)->get(route('ensaios.show', $ensaio))
            ->assertInertia(fn (Assert $page) => $page->where('podeFazerChamada', false)->where('podeEditar', false));
        $this->actingAs($pastor)->get(route('obras.index'))->assertOk();
        $this->actingAs($pastor)->get(route('frequencia'))->assertOk();

        $this->actingAs($pastor)->get(route('ensaios.create'))->assertForbidden();
        $this->actingAs($pastor)->get(route('coralistas.index'))->assertForbidden();
        $this->actingAs($pastor)->get(route('usuarios.index'))->assertForbidden();
        $this->actingAs($pastor)->get(route('atividades.index'))->assertForbidden();
    }

    public function test_menu_recebe_as_permissoes_do_perfil(): void
    {
        $this->actingAs(User::factory()->comPerfil('Pastor')->create())->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.perfil', 'Pastor')
                ->where('auth.administraCoral', false)
                ->where('auth.permissoes', fn ($p) => collect($p)->contains('eventos.ver') && collect($p)->doesntContain('coralistas.ver')));
    }

    public function test_perfil_personalizado_sem_excluir_nao_exclui(): void
    {
        $user = User::factory()->comPerfil($this->perfilCom(['repertorio.ver', 'repertorio.editar']))->create();
        $obra = Obra::factory()->create();

        $this->actingAs($user)->get(route('obras.edit', $obra))->assertOk();
        $this->actingAs($user)->delete(route('obras.destroy', $obra))->assertForbidden();
        $this->assertNotNull($obra->fresh());
    }

    public function test_mudar_o_perfil_vale_na_hora(): void
    {
        $perfil = $this->perfilCom(['eventos.ver']);
        $user = User::factory()->comPerfil($perfil)->create();

        $this->actingAs($user)->get(route('obras.index'))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('perfis.update', $perfil), ['nome' => 'Personalizado', 'permissoes' => ['eventos.ver', 'repertorio.ver']])
            ->assertRedirect(route('perfis.index'));

        $this->actingAs($user)->get(route('obras.index'))->assertOk();
    }

    public function test_secretaria_faz_a_chamada_de_qualquer_naipe(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        $ana = Coralista::factory()->create(['naipe_id' => $s->id]);
        $beto = Coralista::factory()->create(['naipe_id' => $t->id]);
        $ensaio = Ensaio::factory()->create(['data' => today()]);

        $this->actingAs(User::factory()->comPerfil('Secretária')->create())
            ->post(route('ensaios.chamada', $ensaio), ['presencas' => [
                ['coralista_id' => $ana->id, 'status' => 'presente'],
                ['coralista_id' => $beto->id, 'status' => 'falta'],
            ]])
            ->assertSessionHas('sucesso');

        $this->assertSame(2, $ensaio->presencas()->count());
    }

    public function test_so_o_proprio_naipe_recorta_a_chamada(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        $beto = Coralista::factory()->create(['naipe_id' => $t->id]);
        $ensaio = Ensaio::factory()->create(['data' => today()]);
        $perfil = $this->perfilCom(['ensaios.ver', 'ensaios.chamada'], soProprioNaipe: true);
        $user = User::factory()->comPerfil($perfil)->chefeDe($s)->create();

        $this->actingAs($user)->get(route('ensaios.show', $ensaio))
            ->assertInertia(fn (Assert $page) => $page->has('naipes', 1)->where('naipes.0.id', $s->id));

        $this->actingAs($user)
            ->post(route('ensaios.chamada', $ensaio), ['presencas' => [['coralista_id' => $beto->id, 'status' => 'presente']]])
            ->assertForbidden();
    }

    public function test_perfil_restrito_sem_naipe_liderado_nao_ve_nada(): void
    {
        $user = User::factory()->comPerfil('Chefe de naipe')->create();

        $this->actingAs($user)->get(route('ensaios.index'))->assertForbidden();
    }
}
