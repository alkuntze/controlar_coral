<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Atividade;
use App\Models\Coralista;
use App\Models\Evento;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SolistasTest extends TestCase
{
    use RefreshDatabase;

    private function regente(): User
    {
        return User::factory()->create(['perfil' => Perfil::Regente]);
    }

    public function test_cadastro_marca_solista_e_lista_filtra(): void
    {
        $naipe = Naipe::factory()->create();
        $regente = $this->regente();

        $this->actingAs($regente)->post(route('coralistas.store'), [
            'nome' => 'Maria Solista', 'data_entrada' => '2024-01-01', 'naipe_id' => $naipe->id,
            'situacao' => 'ativo', 'solista' => '1',
        ])->assertRedirect();
        Coralista::factory()->create(['nome' => 'Outra']);

        $this->assertTrue(Coralista::where('nome', 'Maria Solista')->sole()->solista);

        $this->actingAs($regente)->get(route('coralistas.index', ['solista' => '1']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('coralistas.data', 1)
                ->where('coralistas.data.0.nome', 'Maria Solista')
                ->where('coralistas.data.0.solista', true));
    }

    public function test_so_solista_entra_na_obra_e_aparece_na_ficha_e_no_evento(): void
    {
        $regente = $this->regente();
        $obra = Obra::factory()->create(['titulo' => 'Aleluia']);
        $maria = Coralista::factory()->create(['nome' => 'Maria', 'solista' => true]);
        $joao = Coralista::factory()->create(['nome' => 'João']);

        $this->actingAs($regente)->put(route('obras.solistas', $obra), [
            'itens' => [['coralista_id' => $joao->id]],
        ])->assertSessionHasErrors('itens');

        $this->actingAs($regente)->put(route('obras.solistas', $obra), [
            'itens' => [['coralista_id' => $maria->id, 'observacao' => 'estrofe 2']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Maria (estrofe 2)'], $obra->solistasTexto());

        $log = Atividade::latest('id')->first();
        $this->assertSame('Solistas', $log->detalhes['contexto']);
        $this->assertSame(['Maria (estrofe 2)'], $log->depois['Solistas']);

        $this->actingAs($regente)->get(route('coralistas.show', $maria))
            ->assertInertia(fn (Assert $page) => $page
                ->where('solos.0.titulo', 'Aleluia')
                ->where('solos.0.observacao', 'estrofe 2'));

        $evento = Evento::factory()->create();
        $evento->setlist()->create(['obra_id' => $obra->id, 'ordem' => 1]);
        $this->actingAs($regente)->get(route('eventos.show', $evento))
            ->assertInertia(fn (Assert $page) => $page->where('setlist.0.solistas', ['Maria (estrofe 2)']));
    }

    public function test_quem_deixou_de_ser_solista_continua_na_obra(): void
    {
        $regente = $this->regente();
        $obra = Obra::factory()->create();
        $maria = Coralista::factory()->create(['solista' => true]);
        $obra->solistas()->create(['coralista_id' => $maria->id, 'ordem' => 1]);
        $maria->forceFill(['solista' => false])->save();

        $this->actingAs($regente)->put(route('obras.solistas', $obra), [
            'itens' => [['coralista_id' => $maria->id, 'observacao' => 'refrão']],
        ])->assertSessionHasNoErrors();

        $this->actingAs($regente)->get(route('obras.show', $obra))
            ->assertInertia(fn (Assert $page) => $page
                ->where('solistas.0.ainda_solista', false)
                ->has('candidatos', 0));
    }

    public function test_lider_de_naipe_nao_altera_solistas_e_anonimizacao_tira_da_obra(): void
    {
        $naipe = Naipe::factory()->create();
        $obra = Obra::factory()->create();
        $maria = Coralista::factory()->create(['naipe_id' => $naipe->id, 'solista' => true]);
        $lider = User::factory()->chefeDe($naipe)->create();

        $this->actingAs($lider)->put(route('obras.solistas', $obra), [
            'itens' => [['coralista_id' => $maria->id]],
        ])->assertForbidden();

        $obra->solistas()->create(['coralista_id' => $maria->id, 'ordem' => 1]);
        $maria->anonimizar();

        $this->assertSame(0, $obra->solistas()->count());
        $this->assertFalse($maria->fresh()->solista);
    }
}
