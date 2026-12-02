<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Models\Naipe;
use App\Models\Subnaipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NaipesEAniversariantesTest extends TestCase
{
    use RefreshDatabase;

    public function test_aniversariantes_do_mes_sem_desligados(): void
    {
        Coralista::factory()->create(['nome' => 'Ana', 'data_nascimento' => '1990-05-20']);
        Coralista::factory()->situacao(SituacaoCoralista::Desligado)->create(['data_nascimento' => '1990-05-10']);
        Coralista::factory()->create(['data_nascimento' => '1990-06-10']);

        $this->actingAs(User::factory()->create(['perfil' => Perfil::Regente]))
            ->get(route('coralistas.aniversariantes', ['mes' => 5]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('coralistas/aniversariantes')
                ->has('aniversariantes', 1)
                ->where('aniversariantes.0.nome', 'Ana')
                ->where('aniversariantes.0.dia', 20));
    }

    public function test_regente_cria_subnaipe_e_nao_repete_nome(): void
    {
        $naipe = Naipe::factory()->create();
        $regente = User::factory()->create(['perfil' => Perfil::Regente]);

        $this->actingAs($regente)->post(route('naipes.subnaipes.store', $naipe), ['nome' => 'S3']);
        $this->assertTrue($naipe->subnaipes()->where('nome', 'S3')->exists());

        $this->actingAs($regente)->post(route('naipes.subnaipes.store', $naipe), ['nome' => 'S3'])
            ->assertSessionHasErrors('nome');
    }

    public function test_subnaipe_em_uso_nao_pode_ser_removido(): void
    {
        $subnaipe = Subnaipe::factory()->create();
        Coralista::factory()->create(['naipe_id' => $subnaipe->naipe_id, 'subnaipe_id' => $subnaipe->id]);

        $this->actingAs(User::factory()->create(['perfil' => Perfil::Regente]))
            ->delete(route('subnaipes.destroy', $subnaipe))
            ->assertSessionHas('erro');

        $this->assertNotNull($subnaipe->fresh());
    }

    public function test_chefe_de_naipe_ve_naipes_mas_nao_edita(): void
    {
        $naipe = Naipe::factory()->create();
        $chefe = User::factory()->create(['perfil' => Perfil::ChefeNaipe, 'naipe_id' => $naipe->id]);

        $this->actingAs($chefe)->get(route('naipes.index'))->assertOk();
        $this->actingAs($chefe)->post(route('naipes.subnaipes.store', $naipe), ['nome' => 'X1'])->assertForbidden();
    }
}
