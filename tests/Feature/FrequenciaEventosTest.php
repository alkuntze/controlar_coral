<?php

namespace Tests\Feature;

use App\Enums\AcaoAtividade;
use App\Enums\Confirmacao;
use App\Enums\SituacaoCoralista;
use App\Models\Atividade;
use App\Models\AusenciaAvisada;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Models\Naipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Chamada depois do evento e frequência nos eventos (medida à parte da dos ensaios). */
class FrequenciaEventosTest extends TestCase
{
    use RefreshDatabase;

    private function secretaria(): User
    {
        return User::factory()->comPerfil('Secretária')->create();
    }

    /** @param  list<Coralista>  $coralistas */
    private function eventoCom(array $coralistas, array $atributos = []): Evento
    {
        $evento = Evento::factory()->create(['data' => today(), ...$atributos]);

        foreach ($coralistas as $c) {
            $evento->escala()->create(['coralista_id' => $c->id]);
        }

        return $evento;
    }

    /** @param  array<int, string|null>  $marcacoes  coralista_id => status */
    private function chamada(User $user, Evento $evento, array $marcacoes)
    {
        return $this->actingAs($user)->put(route('eventos.chamada.update', $evento), [
            'presencas' => collect($marcacoes)->map(fn ($status, $id) => ['coralista_id' => $id, 'status' => $status])->values()->all(),
        ]);
    }

    public function test_chamada_lista_so_a_escala_e_ja_marca_quem_nao_vai(): void
    {
        [$ana, $bia, $caio] = Coralista::factory()->count(3)->sequence(['nome' => 'Ana'], ['nome' => 'Bia'], ['nome' => 'Caio'])->create();
        $evento = $this->eventoCom([$ana, $bia]);
        $evento->escala()->where('coralista_id', $bia->id)->update(['confirmacao' => Confirmacao::Recusado]);
        AusenciaAvisada::factory()->create(['coralista_id' => $ana->id, 'data_inicio' => today(), 'data_fim' => today(), 'motivo' => 'Viagem']);

        $this->actingAs($this->secretaria())->get(route('eventos.chamada.edit', $evento))
            ->assertInertia(fn (Assert $page) => $page
                ->component('eventos/chamada')
                ->where('coralistas', fn ($lista) => collect($lista)->pluck('nome')->all() === ['Ana', 'Bia'])
                ->where("avisos.{$ana->id}", 'Avisou: Viagem')
                ->where("avisos.{$bia->id}", 'Confirmação: não vai')
                ->where('podeFazerChamada', true));
    }

    public function test_nao_vai_sem_nenhuma_ausencia_avisada(): void
    {
        $bia = Coralista::factory()->create();
        $evento = $this->eventoCom([$bia]);
        $evento->escala()->update(['confirmacao' => Confirmacao::Recusado]);

        $this->actingAs($this->secretaria())->get(route('eventos.chamada.edit', $evento))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where("avisos.{$bia->id}", 'Confirmação: não vai'));
    }

    public function test_evento_sem_escala_abre_com_os_ativos(): void
    {
        Coralista::factory()->create(['nome' => 'Ativa']);
        Coralista::factory()->situacao(SituacaoCoralista::Afastado)->create(['nome' => 'Afastada']);

        $this->actingAs($this->secretaria())->get(route('eventos.chamada.edit', $this->eventoCom([])))
            ->assertInertia(fn (Assert $page) => $page
                ->has('coralistas', 1)
                ->where('coralistas.0.nome', 'Ativa')
                ->where('evento.tem_escala', false));
    }

    public function test_salva_a_chamada_e_registra_no_log(): void
    {
        [$ana, $bia] = Coralista::factory()->count(2)->sequence(['nome' => 'Ana'], ['nome' => 'Bia'])->create();
        $evento = $this->eventoCom([$ana, $bia]);

        $this->chamada($this->secretaria(), $evento, [$ana->id => 'presente', $bia->id => 'falta'])
            ->assertSessionHas('sucesso');

        $this->assertSame(['presente', 'falta'], $evento->presencas()->orderBy('coralista_id')->get()->map(fn ($p) => $p->status->value)->all());

        $log = Atividade::where('alvo_tipo', 'evento')->where('acao', AcaoAtividade::Alterou)->latest('id')->first();
        $this->assertSame('Chamada', $log->detalhes['contexto']);
        $this->assertSame('Falta', $log->depois['Bia']);
    }

    public function test_quem_nao_esta_na_escala_nao_entra_na_chamada(): void
    {
        [$ana, $fora] = Coralista::factory()->count(2)->create();
        $evento = $this->eventoCom([$ana]);

        $this->chamada($this->secretaria(), $evento, [$fora->id => 'presente'])->assertForbidden();
        $this->assertSame(0, $evento->presencas()->count());
    }

    public function test_chamada_so_a_partir_do_dia_do_evento(): void
    {
        $ana = Coralista::factory()->create();
        $evento = $this->eventoCom([$ana], ['data' => today()->addDay()]);

        $this->chamada($this->secretaria(), $evento, [$ana->id => 'presente'])->assertSessionHas('erro');
        $this->assertSame(0, $evento->presencas()->count());
    }

    public function test_pastor_ve_mas_nao_faz_a_chamada(): void
    {
        $ana = Coralista::factory()->create();
        $evento = $this->eventoCom([$ana]);
        $pastor = User::factory()->comPerfil('Pastor')->create();

        $this->actingAs($pastor)->get(route('eventos.chamada.edit', $evento))
            ->assertInertia(fn (Assert $page) => $page->where('podeFazerChamada', false));
        $this->chamada($pastor, $evento, [$ana->id => 'presente'])->assertForbidden();
    }

    public function test_chefe_de_naipe_faz_a_chamada_so_do_proprio_naipe(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        $ana = Coralista::factory()->create(['naipe_id' => $s->id]);
        $beto = Coralista::factory()->create(['naipe_id' => $t->id]);
        $evento = $this->eventoCom([$ana, $beto]);
        $chefe = User::factory()->chefeDe($s)->create();

        $this->actingAs($chefe)->get(route('eventos.chamada.edit', $evento))
            ->assertInertia(fn (Assert $page) => $page->has('coralistas', 1)->where('coralistas.0.id', $ana->id));

        $this->chamada($chefe, $evento, [$beto->id => 'presente'])->assertForbidden();
        $this->chamada($chefe, $evento, [$ana->id => 'atraso'])->assertSessionHas('sucesso');
    }

    public function test_frequencia_dos_eventos_fica_separada_da_dos_ensaios(): void
    {
        [$ana, $bia] = Coralista::factory()->count(2)->sequence(['nome' => 'Ana'], ['nome' => 'Bia'])->create();
        $secretaria = $this->secretaria();

        $this->chamada($secretaria, $this->eventoCom([$ana, $bia]), [$ana->id => 'presente', $bia->id => 'falta']);
        $this->chamada($secretaria, $this->eventoCom([$ana], ['data' => today()->subDay()]), [$ana->id => 'atraso']);

        $ensaio = Ensaio::factory()->create(['data' => today()]);
        $this->actingAs($secretaria)->post(route('ensaios.chamada', $ensaio), ['presencas' => [
            ['coralista_id' => $bia->id, 'status' => 'presente'],
        ]]);

        $this->actingAs($secretaria)->get(route('frequencia', ['origem' => 'eventos']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filtros.origem', 'eventos')
                ->where('realizados', 2)
                ->where('porCoralista.data', fn ($linhas) => collect($linhas)->mapWithKeys(fn ($l) => [$l['nome'] => [$l['total'], $l['percentual']]])->all()
                    === ['Bia' => [1, 0], 'Ana' => [2, 100]]));

        $this->actingAs($secretaria)->get(route('frequencia'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filtros.origem', 'ensaios')
                ->where('realizados', 1)
                ->has('porCoralista.data', 1));

        $csv = $this->actingAs($secretaria)->get(route('frequencia.exportar', ['origem' => 'eventos']))->streamedContent();
        $this->assertStringContainsString('Ana', $csv);
        $this->actingAs($secretaria)->get(route('frequencia.imprimir', ['origem' => 'eventos']))
            ->assertSee('Frequência nos eventos')->assertSee('2 evento(s)', false);
    }

    public function test_painel_e_ficha_mostram_ensaios_e_eventos(): void
    {
        $ana = Coralista::factory()->create();
        $secretaria = $this->secretaria();
        $this->chamada($secretaria, $this->eventoCom([$ana]), [$ana->id => 'falta']);

        $this->actingAs($secretaria)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('eventosRecentes', 1)
                ->has('presencaNaipesEventos', 1)
                ->where('presencaNaipesEventos.0.percentual', 0));

        $this->actingAs($secretaria)->get(route('coralistas.show', $ana))
            ->assertInertia(fn (Assert $page) => $page
                ->where('frequencia.ensaios', null)
                ->where('frequencia.eventos.total', 1)
                ->where('frequencia.eventos.faltas', 1));
    }

    public function test_evento_mostra_o_resumo_da_chamada(): void
    {
        [$ana, $bia] = Coralista::factory()->count(2)->create();
        $evento = $this->eventoCom([$ana, $bia]);
        $this->chamada($this->secretaria(), $evento, [$ana->id => 'presente', $bia->id => 'falta_justificada']);

        $this->actingAs($this->secretaria())->get(route('eventos.show', $evento))
            ->assertInertia(fn (Assert $page) => $page
                ->where('evento.chamada_registrada', 2)
                ->where('evento.chamada_presentes', 1)
                ->where('podeFazerChamada', true));
    }

    public function test_frequencia_de_eventos_nao_mistura_outro_coral(): void
    {
        $deFora = $this->noOutroCoral(function () {
            $c = Coralista::factory()->create();
            $e = Evento::factory()->create(['data' => today()]);
            $e->escala()->create(['coralista_id' => $c->id]);
            $e->presencas()->create(['coralista_id' => $c->id, 'naipe_id' => $c->naipe_id, 'status' => 'presente']);

            return $e;
        });

        $secretaria = $this->secretaria();
        $this->actingAs($secretaria)->get(route('eventos.chamada.edit', $deFora))->assertNotFound();
        $this->actingAs($secretaria)->get(route('frequencia', ['origem' => 'eventos']))
            ->assertInertia(fn (Assert $page) => $page->where('realizados', 0)->has('porCoralista.data', 0));
    }

    public function test_aba_eventos_filtra_um_evento_mesmo_com_dois_no_mesmo_dia(): void
    {
        [$ana, $bia] = Coralista::factory()->count(2)->sequence(['nome' => 'Ana'], ['nome' => 'Bia'])->create();
        $secretaria = $this->secretaria();
        $manha = $this->eventoCom([$ana, $bia], ['titulo' => 'Culto da manhã', 'hora_inicio' => '09:00']);
        $noite = $this->eventoCom([$ana], ['titulo' => 'Culto da noite', 'hora_inicio' => '19:30']);
        $this->eventoCom([$ana], ['titulo' => 'Sem chamada']);
        $this->chamada($secretaria, $manha, [$ana->id => 'presente', $bia->id => 'falta']);
        $this->chamada($secretaria, $noite, [$ana->id => 'falta']);
        $dia = today()->format('d/m/Y');

        // A lista traz só os eventos do período com chamada, na ordem do dia.
        $this->actingAs($secretaria)->get(route('frequencia', ['origem' => 'eventos']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('eventos', [
                    ['value' => $manha->id, 'label' => "{$dia} às 09:00 · Culto da manhã"],
                    ['value' => $noite->id, 'label' => "{$dia} às 19:30 · Culto da noite"],
                ])
                ->where('realizados', 2));

        $this->actingAs($secretaria)->get(route('frequencia', ['origem' => 'eventos', 'evento' => $noite->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filtros.evento', (string) $noite->id)
                ->where('realizados', 1)
                ->has('porCoralista.data', 1)
                ->where('porCoralista.data.0.nome', 'Ana')
                ->where('porCoralista.data.0.faltas', 1));

        $csv = $this->actingAs($secretaria)->get(route('frequencia.exportar', ['origem' => 'eventos', 'evento' => $noite->id]))->streamedContent();
        $this->assertStringNotContainsString('Bia', $csv);
        $this->actingAs($secretaria)->get(route('frequencia.imprimir', ['origem' => 'eventos', 'evento' => $noite->id]))
            ->assertSee("{$dia} às 19:30 · Culto da noite");
    }

    public function test_evento_fora_do_periodo_ou_na_aba_ensaios_e_ignorado(): void
    {
        $ana = Coralista::factory()->create();
        $secretaria = $this->secretaria();
        $antigo = $this->eventoCom([$ana], ['data' => today()->subYear()]);
        $this->chamada($secretaria, $antigo, [$ana->id => 'presente']);

        $this->actingAs($secretaria)->get(route('frequencia', ['origem' => 'eventos', 'evento' => $antigo->id]))
            ->assertInertia(fn (Assert $page) => $page->where('filtros.evento', '')->has('eventos', 0)->where('realizados', 0));

        $this->actingAs($secretaria)->get(route('frequencia', ['evento' => $antigo->id]))
            ->assertInertia(fn (Assert $page) => $page->where('filtros.evento', '')->has('eventos', 0));
    }
}
