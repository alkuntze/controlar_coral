<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\StatusPresenca;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Naipe;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SecretariaTest extends TestCase
{
    use RefreshDatabase;

    private function secretaria(): User
    {
        return User::factory()->create(['perfil' => Perfil::Secretaria]);
    }

    public function test_admin_cadastra_secretaria(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('usuarios.store'), [
                'name' => 'Marta', 'email' => 'marta@teste.local', 'perfil_id' => $this->perfil('Secretária')->id, 'ativo' => '1',
                'password' => 'senha-segura-1', 'password_confirmation' => 'senha-segura-1',
            ])
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame('Secretária', $this->vinculo(User::where('email', 'marta@teste.local')->sole())->perfil->nome);
    }

    public function test_secretaria_cadastra_e_edita_coralista(): void
    {
        $naipe = Naipe::factory()->create();
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->post(route('coralistas.store'), [
            'nome' => 'Lívia', 'telefone' => '(49) 99904-2632', 'data_entrada' => '2026-12-02',
            'naipe_id' => $naipe->id, 'situacao' => 'ativo',
        ])->assertRedirect();

        $coralista = Coralista::where('nome', 'Lívia')->sole();
        $this->assertSame('5549999042632', $coralista->telefone);

        $this->actingAs($secretaria)->get(route('coralistas.edit', $coralista))->assertOk();
        $this->actingAs($secretaria)->get(route('coralistas.importar'))->assertOk();
    }

    public function test_secretaria_faz_a_chamada_de_todos_os_naipes(): void
    {
        $ensaio = Ensaio::factory()->create(['data' => today()]);
        $soprano = Coralista::factory()->create();
        $baixo = Coralista::factory()->create();
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->get(route('ensaios.show', $ensaio))
            ->assertInertia(fn (Assert $page) => $page->has('coralistas', 2)->where('podeFazerChamada', true));

        $this->actingAs($secretaria)->post(route('ensaios.chamada', $ensaio), ['presencas' => [
            ['coralista_id' => $soprano->id, 'status' => 'presente'],
            ['coralista_id' => $baixo->id, 'status' => 'falta'],
        ]])->assertSessionHas('sucesso');

        $this->assertSame(StatusPresenca::Falta, Presenca::where('coralista_id', $baixo->id)->sole()->status);
    }

    public function test_secretaria_cuida_da_agenda_e_das_ausencias(): void
    {
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)
            ->post(route('ensaios.store'), ['data' => '2026-12-10', 'hora_inicio' => '19:30'])
            ->assertRedirect(route('ensaios.index'));

        $this->actingAs($secretaria)->post(route('ausencias.store'), [
            'coralista_id' => Coralista::factory()->create()->id,
            'data_inicio' => '2026-12-10',
        ])->assertSessionHas('sucesso');
    }

    public function test_secretaria_ve_naipes_mas_nao_mexe_na_estrutura_nem_em_usuarios(): void
    {
        $naipe = Naipe::factory()->create();
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->get(route('naipes.index'))->assertOk();
        $this->actingAs($secretaria)->post(route('naipes.subnaipes.store', $naipe), ['nome' => 'X1'])->assertForbidden();
        $this->actingAs($secretaria)->put(route('naipes.lider', $naipe), ['coralista_id' => null])->assertForbidden();
        $this->actingAs($secretaria)->get(route('usuarios.index'))->assertForbidden();
    }
}
