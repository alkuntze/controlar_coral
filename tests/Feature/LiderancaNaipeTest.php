<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Naipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LiderancaNaipeTest extends TestCase
{
    use RefreshDatabase;

    private function regente(): User
    {
        return User::factory()->create(['perfil' => Perfil::Regente]);
    }

    public function test_regente_define_e_tira_o_lider_do_naipe(): void
    {
        $naipe = Naipe::factory()->create();
        $coralista = Coralista::factory()->create(['naipe_id' => $naipe->id]);

        $this->actingAs($this->regente())
            ->put(route('naipes.lider', $naipe), ['coralista_id' => $coralista->id])
            ->assertSessionHas('sucesso');
        $this->assertSame($coralista->id, $naipe->fresh()->lider_coralista_id);

        $this->actingAs($this->regente())->put(route('naipes.lider', $naipe), ['coralista_id' => null]);
        $this->assertNull($naipe->fresh()->lider_coralista_id);
    }

    public function test_lider_precisa_ser_do_proprio_naipe_e_nao_desligado(): void
    {
        $naipe = Naipe::factory()->create();
        $deOutroNaipe = Coralista::factory()->create();
        $desligado = Coralista::factory()->situacao(SituacaoCoralista::Desligado)->create(['naipe_id' => $naipe->id]);

        foreach ([$deOutroNaipe, $desligado] as $coralista) {
            $this->actingAs($this->regente())
                ->put(route('naipes.lider', $naipe), ['coralista_id' => $coralista->id])
                ->assertSessionHasErrors('coralista_id');
        }
    }

    public function test_chefe_de_naipe_nao_define_lider(): void
    {
        $naipe = Naipe::factory()->create();

        $this->actingAs(User::factory()->chefeDe($naipe)->create())
            ->put(route('naipes.lider', $naipe), ['coralista_id' => null])
            ->assertForbidden();
    }

    public function test_trocar_de_naipe_ou_ser_desligado_tira_a_lideranca(): void
    {
        $naipe = Naipe::factory()->create();
        $ana = Coralista::factory()->create(['naipe_id' => $naipe->id]);
        $bia = Coralista::factory()->create(['naipe_id' => $naipe->id]);

        $naipe->update(['lider_coralista_id' => $ana->id]);
        $ana->trocarNaipe(Naipe::factory()->create()->id, null, today());
        $this->assertNull($naipe->fresh()->lider_coralista_id);

        $naipe->update(['lider_coralista_id' => $bia->id]);
        $bia->mudarSituacao(SituacaoCoralista::Afastado, today());
        $this->assertSame($bia->id, $naipe->fresh()->lider_coralista_id);
        $bia->mudarSituacao(SituacaoCoralista::Desligado, today());
        $this->assertNull($naipe->fresh()->lider_coralista_id);
    }

    public function test_admin_da_acesso_ao_lider_pela_ficha(): void
    {
        $naipe = Naipe::factory()->create();
        $coralista = Coralista::factory()->create(['naipe_id' => $naipe->id, 'nome' => 'João']);
        $naipe->update(['lider_coralista_id' => $coralista->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('coralistas.acesso', $coralista), [
                'email' => 'joao@teste.local',
                'password' => 'senha-segura-1',
                'password_confirmation' => 'senha-segura-1',
            ])
            ->assertSessionHas('sucesso');

        $usuario = User::where('email', 'joao@teste.local')->sole();
        $vinculo = $this->vinculo($usuario);
        $this->assertSame('Chefe de naipe', $vinculo->perfil->nome);
        $this->assertSame('João', $usuario->name);
        $this->assertSame($coralista->id, $vinculo->coralista_id);
        $this->assertSame($naipe->id, $usuario->naipeRestrito());
    }

    public function test_so_lider_recebe_acesso_pela_ficha_e_so_pelo_admin(): void
    {
        $lider = Coralista::factory()->create();
        $lider->naipe->update(['lider_coralista_id' => $lider->id]);
        $dados = ['email' => 'x@teste.local', 'password' => 'senha-segura-1', 'password_confirmation' => 'senha-segura-1'];

        $this->actingAs($this->regente())->post(route('coralistas.acesso', $lider), $dados)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('coralistas.acesso', Coralista::factory()->create()), $dados)
            ->assertSessionHas('erro');

        $this->assertFalse(User::where('email', 'x@teste.local')->exists());
    }

    public function test_chefe_que_deixa_de_liderar_perde_o_acesso_aos_dados(): void
    {
        $naipe = Naipe::factory()->create();
        $chefe = User::factory()->chefeDe($naipe)->create();
        Ensaio::factory()->create(['data' => today()]);

        $this->actingAs($chefe)->get(route('ensaios.index'))->assertOk();

        $naipe->update(['lider_coralista_id' => null]);

        $this->actingAs($chefe)->get(route('ensaios.index'))->assertForbidden();
        $this->actingAs($chefe)->get(route('coralistas.index'))->assertForbidden();
        $this->actingAs($chefe)->get(route('frequencia'))->assertForbidden();
        $this->actingAs($chefe)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('vazio', true));
    }

    public function test_ficha_mostra_lideranca_e_acesso_so_para_admin(): void
    {
        $naipe = Naipe::factory()->create(['nome' => 'Tenores']);
        $chefe = User::factory()->chefeDe($naipe)->create(['email' => 'chefe@teste.local']);

        $this->actingAs(User::factory()->admin()->create())->get(route('coralistas.show', $this->vinculo($chefe)->coralista_id))
            ->assertInertia(fn (Assert $page) => $page
                ->where('coralista.lidera', 'Tenores')
                ->where('acesso.usuario.email', 'chefe@teste.local'));

        $this->actingAs($this->regente())->get(route('coralistas.show', $this->vinculo($chefe)->coralista_id))
            ->assertInertia(fn (Assert $page) => $page->where('acesso', null));
    }
}
