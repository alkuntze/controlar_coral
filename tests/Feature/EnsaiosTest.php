<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\StatusPresenca;
use App\Models\AusenciaAvisada;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Naipe;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EnsaiosTest extends TestCase
{
    use RefreshDatabase;

    private function regente(): User
    {
        return User::factory()->create(['perfil' => Perfil::Regente]);
    }

    private function chefe(Naipe $naipe): User
    {
        return User::factory()->chefeDe($naipe)->create();
    }

    /** @param  array<int, string|null>  $marcacoes  coralista_id => status */
    private function chamada(User $user, Ensaio $ensaio, array $marcacoes)
    {
        return $this->actingAs($user)->post(route('ensaios.chamada', $ensaio), [
            'presencas' => collect($marcacoes)->map(fn ($status, $id) => ['coralista_id' => $id, 'status' => $status])->values()->all(),
        ]);
    }

    public function test_regente_cadastra_ensaio_e_chefe_nao(): void
    {
        $dados = ['data' => '2026-12-10', 'hora_inicio' => '19:30', 'hora_fim' => '21:30', 'local' => 'Salão'];

        $this->actingAs($this->chefe(Naipe::factory()->create()))->post(route('ensaios.store'), $dados)->assertForbidden();
        $this->actingAs($this->regente())->post(route('ensaios.store'), $dados)->assertRedirect(route('ensaios.index'));

        $this->assertSame('Salão', Ensaio::sole()->local);
    }

    public function test_termino_antes_do_inicio_e_invalido(): void
    {
        $this->actingAs($this->regente())
            ->post(route('ensaios.store'), ['data' => '2026-12-10', 'hora_inicio' => '20:00', 'hora_fim' => '19:00'])
            ->assertSessionHasErrors('hora_fim');
    }

    public function test_novo_ensaio_sugere_horario_e_local_do_ultimo_uma_semana_depois(): void
    {
        Ensaio::factory()->create(['data' => today()->addDays(2), 'hora_inicio' => '20:00', 'local' => 'Igreja']);

        $this->actingAs($this->regente())->get(route('ensaios.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('sugestao.data', today()->addDays(9)->toDateString())
                ->where('sugestao.hora_inicio', '20:00')
                ->where('sugestao.local', 'Igreja'));
    }

    public function test_chamada_grava_atualiza_e_remove(): void
    {
        $ensaio = Ensaio::factory()->create(['data' => today()]);
        [$ana, $bia] = Coralista::factory()->count(2)->create();
        $regente = $this->regente();

        $this->chamada($regente, $ensaio, [$ana->id => 'presente', $bia->id => 'atraso'])->assertSessionHas('sucesso');

        $presenca = Presenca::where('coralista_id', $bia->id)->sole();
        $this->assertSame(StatusPresenca::Atraso, $presenca->status);
        $this->assertSame($bia->naipe_id, $presenca->naipe_id);
        $this->assertSame($regente->id, $presenca->user_id);

        $this->chamada($regente, $ensaio, [$ana->id => 'falta', $bia->id => null]);

        $this->assertSame(StatusPresenca::Falta, Presenca::where('coralista_id', $ana->id)->sole()->status);
        $this->assertFalse(Presenca::where('coralista_id', $bia->id)->exists());
    }

    public function test_presenca_guarda_o_naipe_do_dia_mesmo_depois_de_trocar(): void
    {
        $ensaio = Ensaio::factory()->create(['data' => today()]);
        $coralista = Coralista::factory()->create();
        $naipeOriginal = $coralista->naipe_id;
        $regente = $this->regente();

        $this->chamada($regente, $ensaio, [$coralista->id => 'presente']);
        $coralista->trocarNaipe(Naipe::factory()->create()->id, null, today());
        $this->chamada($regente, $ensaio, [$coralista->id => 'atraso']);

        $this->assertSame($naipeOriginal, Presenca::sole()->naipe_id);
    }

    public function test_chamada_nao_abre_em_ensaio_futuro_nem_cancelado(): void
    {
        $coralista = Coralista::factory()->create();
        $regente = $this->regente();

        $this->chamada($regente, Ensaio::factory()->create(['data' => today()->addDay()]), [$coralista->id => 'presente'])
            ->assertSessionHas('erro');
        $this->chamada($regente, Ensaio::factory()->cancelado()->create(['data' => today()]), [$coralista->id => 'presente'])
            ->assertSessionHas('erro');

        $this->assertSame(0, Presenca::count());
    }

    public function test_chefe_de_naipe_ve_e_marca_so_o_proprio_naipe(): void
    {
        $ensaio = Ensaio::factory()->create(['data' => today()]);
        $soprano = Coralista::factory()->create();
        $baixo = Coralista::factory()->create();
        $chefe = User::factory()->chefeDe($soprano->naipe, $soprano)->create();

        $this->actingAs($chefe)->get(route('ensaios.show', $ensaio))
            ->assertInertia(fn (Assert $page) => $page
                ->has('coralistas', 1)
                ->where('coralistas.0.id', $soprano->id)
                ->has('naipes', 1));

        $this->chamada($chefe, $ensaio, [$baixo->id => 'falta'])->assertForbidden();
        $this->chamada($chefe, $ensaio, [$soprano->id => 'presente'])->assertSessionHas('sucesso');
        $this->assertSame(1, Presenca::count());
    }

    public function test_ausencia_avisada_vem_na_chamada_do_dia(): void
    {
        $ensaio = Ensaio::factory()->create(['data' => today()]);
        $coralista = Coralista::factory()->create();
        AusenciaAvisada::factory()->create([
            'coralista_id' => $coralista->id,
            'data_inicio' => today()->subDay(),
            'data_fim' => today()->addDay(),
            'motivo' => 'Viagem',
        ]);

        $this->actingAs($this->regente())->get(route('ensaios.show', $ensaio))
            ->assertInertia(fn (Assert $page) => $page->where("ausencias.{$coralista->id}", 'Viagem'));
    }

    public function test_ausencia_lancada_depois_justifica_a_falta(): void
    {
        $ensaio = Ensaio::factory()->create(['data' => today()->subDays(2)]);
        $coralista = Coralista::factory()->create();
        $regente = $this->regente();
        $this->chamada($regente, $ensaio, [$coralista->id => 'falta']);

        $this->actingAs($regente)->post(route('ausencias.store'), [
            'coralista_id' => $coralista->id,
            'data_inicio' => today()->subDays(2)->toDateString(),
            'motivo' => 'Doença',
        ])->assertSessionHas('sucesso');

        $this->assertSame(StatusPresenca::FaltaJustificada, Presenca::sole()->status);
        $this->assertTrue(AusenciaAvisada::sole()->data_fim->isSameDay(today()->subDays(2)));
    }

    public function test_chefe_nao_lanca_ausencia_de_outro_naipe(): void
    {
        $outro = Coralista::factory()->create();

        $this->actingAs($this->chefe(Naipe::factory()->create()))->post(route('ausencias.store'), [
            'coralista_id' => $outro->id,
            'data_inicio' => today()->toDateString(),
        ])->assertSessionHasErrors('coralista_id');
    }

    public function test_ensaio_com_chamada_nao_e_excluido(): void
    {
        $ensaio = Ensaio::factory()->create(['data' => today()]);
        $regente = $this->regente();
        $this->chamada($regente, $ensaio, [Coralista::factory()->create()->id => 'presente']);

        $this->actingAs($regente)->delete(route('ensaios.destroy', $ensaio))->assertSessionHas('erro');
        $this->assertNotNull($ensaio->fresh());

        $vazio = Ensaio::factory()->create();
        $this->actingAs($regente)->delete(route('ensaios.destroy', $vazio))->assertRedirect(route('ensaios.index'));
        $this->assertNull($vazio->fresh());
    }

    public function test_frequencia_conta_atraso_como_presenca_e_ignora_cancelado(): void
    {
        $coralista = Coralista::factory()->create();
        $regente = $this->regente();
        $marcar = function (string $status, bool $cancelado = false) use ($coralista, $regente) {
            $ensaio = Ensaio::factory()->create(['data' => today()->subDays(rand(1, 30))]);
            $this->chamada($regente, $ensaio, [$coralista->id => $status]);
            $ensaio->forceFill(['cancelado' => $cancelado])->save();
        };

        $marcar('presente');
        $marcar('atraso');
        $marcar('falta');
        $marcar('falta_justificada');
        $marcar('falta', cancelado: true);

        $this->actingAs($regente)->get(route('frequencia'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('realizados', 4)
                ->where('porCoralista.data.0.total', 4)
                ->where('porCoralista.data.0.atrasos', 1)
                ->where('porCoralista.data.0.percentual', 50)
                ->where('porNaipe.0.percentual', 50));
    }

    public function test_painel_lista_atrasos_dos_ultimos_3_ensaios(): void
    {
        $ana = Coralista::factory()->create(['nome' => 'Ana']);
        $bia = Coralista::factory()->create(['nome' => 'Bia']);
        $regente = $this->regente();

        // O mais antigo fica fora dos 3 últimos.
        foreach ([10, 7, 5, 3] as $i => $dias) {
            $ensaio = Ensaio::factory()->create(['data' => today()->subDays($dias)]);
            $this->chamada($regente, $ensaio, [
                $ana->id => $i === 0 ? 'presente' : 'atraso',
                $bia->id => $i === 0 ? 'atraso' : 'presente',
            ]);
        }
        // Futuro e cancelado não entram.
        Ensaio::factory()->cancelado()->create(['data' => today()->subDay()]);

        $this->actingAs($regente)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('ensaiosRecentes', 3)
                ->has('atrasos', 1)
                ->where('atrasos.0.nome', 'Ana')
                ->where('atrasos.0.atrasos', 3));
    }
}
