<?php

namespace Tests\Feature;

use App\Enums\Canal;
use App\Enums\Confirmacao;
use App\Enums\Perfil;
use App\Enums\SituacaoCoralista;
use App\Models\Atividade;
use App\Models\Coralista;
use App\Models\Envio;
use App\Models\Evento;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventosTest extends TestCase
{
    use RefreshDatabase;

    private function secretaria(): User
    {
        return User::factory()->create(['perfil' => Perfil::Secretaria]);
    }

    /** Evento com os coralistas na escala, todos pendentes. */
    private function eventoComEscala(Coralista ...$coralistas): Evento
    {
        $evento = Evento::factory()->create();

        foreach ($coralistas as $c) {
            $evento->escala()->create(['coralista_id' => $c->id, 'confirmacao' => Confirmacao::Pendente]);
        }

        return $evento;
    }

    public function test_secretaria_cadastra_evento_e_lider_nao(): void
    {
        $dados = [
            'tipo' => 'celebracao',
            'titulo' => 'Missa de Natal',
            'data' => today()->addWeek()->toDateString(),
            'hora_inicio' => '20:00',
            'horario_chegada' => '19:15',
            'traje' => 'Beca',
        ];

        $this->actingAs($this->secretaria())->post(route('eventos.store'), $dados)->assertRedirect();
        $this->assertSame('Missa de Natal', Evento::sole()->titulo);

        $lider = User::factory()->chefeDe(Naipe::factory()->create())->create();
        $this->actingAs($lider)->post(route('eventos.store'), $dados)->assertForbidden();
        $this->actingAs($lider)->get(route('eventos.show', Evento::sole()))->assertOk();
    }

    public function test_chegada_depois_do_inicio_e_recusada(): void
    {
        $this->actingAs($this->secretaria())->post(route('eventos.store'), [
            'tipo' => 'apresentacao',
            'titulo' => 'Cantata',
            'data' => today()->addWeek()->toDateString(),
            'hora_inicio' => '20:00',
            'horario_chegada' => '20:30',
        ])->assertSessionHasErrors('horario_chegada');
    }

    public function test_setlist_salva_na_ordem_com_observacao(): void
    {
        $evento = Evento::factory()->create();
        [$a, $b] = Obra::factory()->count(2)->create();

        $this->actingAs($this->secretaria())->put(route('eventos.setlist', $evento), [
            'itens' => [
                ['obra_id' => $b->id, 'observacao' => 'Só 1ª estrofe'],
                ['obra_id' => $a->id],
                ['obra_id' => $b->id, 'observacao' => null],
            ],
        ])->assertRedirect();

        $setlist = $evento->setlist()->get();
        $this->assertSame([$b->id, $a->id, $b->id], $setlist->pluck('obra_id')->all());
        $this->assertSame([1, 2, 3], $setlist->pluck('ordem')->all());
        $this->assertSame('Só 1ª estrofe', $setlist[0]->observacao);

        // Reordenar substitui a lista.
        $this->actingAs($this->secretaria())->put(route('eventos.setlist', $evento), ['itens' => [['obra_id' => $a->id]]]);
        $this->assertSame([$a->id], $evento->setlist()->pluck('obra_id')->all());
    }

    public function test_escala_adiciona_ativos_e_quem_sai_perde_o_lugar_no_palco(): void
    {
        $naipe = Naipe::factory()->create();
        [$ana, $bia] = Coralista::factory()->count(2)->create(['naipe_id' => $naipe->id]);
        $afastada = Coralista::factory()->situacao(SituacaoCoralista::Afastado)->create(['naipe_id' => $naipe->id]);
        $evento = $this->eventoComEscala($ana);
        $evento->posicoes()->create(['coralista_id' => $ana->id, 'fileira' => 1, 'coluna' => 1]);
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->put(route('eventos.escala.update', $evento), ['coralistas' => [$bia->id]])
            ->assertRedirect(route('eventos.show', $evento));

        $this->assertSame([$bia->id], $evento->escala()->pluck('coralista_id')->all());
        $this->assertSame(Confirmacao::Pendente, $evento->escala()->sole()->confirmacao);
        $this->assertSame(0, $evento->posicoes()->count());

        $this->actingAs($secretaria)->put(route('eventos.escala.update', $evento), ['coralistas' => [$bia->id, $afastada->id]])
            ->assertSessionHasErrors('coralistas');
    }

    public function test_lider_confirma_so_o_proprio_naipe_e_recusa_tira_do_palco(): void
    {
        $soprano = Naipe::factory()->create();
        $baixo = Naipe::factory()->create();
        $ana = Coralista::factory()->create(['naipe_id' => $soprano->id]);
        $beto = Coralista::factory()->create(['naipe_id' => $baixo->id]);
        $evento = $this->eventoComEscala($ana, $beto);
        $evento->posicoes()->create(['coralista_id' => $ana->id, 'fileira' => 1, 'coluna' => 1]);
        $lider = User::factory()->chefeDe($soprano)->create();

        $this->actingAs($lider)->post(route('eventos.confirmacao', $evento), [
            'coralista_id' => $beto->id, 'confirmacao' => 'confirmado',
        ])->assertForbidden();

        $this->actingAs($lider)->post(route('eventos.confirmacao', $evento), [
            'coralista_id' => $ana->id, 'confirmacao' => 'recusado',
        ])->assertRedirect();

        $escala = $evento->escala()->where('coralista_id', $ana->id)->sole();
        $this->assertSame(Confirmacao::Recusado, $escala->confirmacao);
        $this->assertNotNull($escala->confirmado_em);
        $this->assertSame($lider->id, $escala->user_id);
        $this->assertSame(0, $evento->posicoes()->count());
    }

    public function test_mapa_do_palco_mostra_fora_do_palco_quem_nao_vai(): void
    {
        [$ana, $bia] = Coralista::factory()->count(2)->sequence(['nome' => 'Ana'], ['nome' => 'Bia'])->create();
        $evento = $this->eventoComEscala($ana, $bia);
        $evento->escala()->where('coralista_id', $bia->id)->update(['confirmacao' => Confirmacao::Recusado]);

        $this->actingAs($this->secretaria())->get(route('eventos.palco.show', $evento))
            ->assertInertia(fn (Assert $page) => $page
                ->where('cantores.0.nome', 'Ana')
                ->has('cantores', 1)
                ->has('naoVao', 1)
                ->where('naoVao.0.nome', 'Bia')
                ->where('naoVao.0.id', $bia->id));
    }

    public function test_palco_salva_e_valida_quem_pode_entrar(): void
    {
        $naipe = Naipe::factory()->create();
        [$ana, $bia, $caio] = Coralista::factory()->count(3)->create(['naipe_id' => $naipe->id]);
        $evento = $this->eventoComEscala($ana, $bia);
        $evento->escala()->where('coralista_id', $bia->id)->update(['confirmacao' => Confirmacao::Recusado]);
        $secretaria = $this->secretaria();
        $rota = route('eventos.palco.update', $evento);

        $this->actingAs($secretaria)->put($rota, [
            'fileiras' => 2, 'colunas' => 3,
            'posicoes' => [['coralista_id' => $ana->id, 'fileira' => 2, 'coluna' => 3]],
        ])->assertSessionHasNoErrors();
        $evento->refresh();
        $this->assertSame([2, 3], [$evento->palco_fileiras, $evento->palco_colunas]);
        $this->assertSame(1, $evento->posicoes()->count());

        // Quem recusou e quem não está na escala não entram.
        foreach ([$bia, $caio] as $fora) {
            $this->actingAs($secretaria)->put($rota, [
                'fileiras' => 2, 'colunas' => 3,
                'posicoes' => [['coralista_id' => $fora->id, 'fileira' => 1, 'coluna' => 1]],
            ])->assertSessionHasErrors('posicoes');
        }

        // Fora da grade.
        $this->actingAs($secretaria)->put($rota, [
            'fileiras' => 1, 'colunas' => 3,
            'posicoes' => [['coralista_id' => $ana->id, 'fileira' => 2, 'coluna' => 1]],
        ])->assertSessionHasErrors('posicoes.0.fileira');

        $lider = User::factory()->chefeDe($naipe)->create();
        $this->actingAs($lider)->get(route('eventos.palco.show', $evento))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('podeEditar', false)->has('cantores', 1));
        $this->actingAs($lider)->put($rota, ['fileiras' => 1, 'colunas' => 1, 'posicoes' => []])->assertForbidden();
    }

    public function test_copiar_mapa_leva_so_quem_canta_no_evento(): void
    {
        $naipe = Naipe::factory()->create();
        [$ana, $bia, $caio] = Coralista::factory()->count(3)->create(['naipe_id' => $naipe->id]);
        $origem = $this->eventoComEscala($ana, $bia);
        $origem->forceFill(['palco_fileiras' => 2, 'palco_colunas' => 4])->save();
        $origem->posicoes()->create(['coralista_id' => $ana->id, 'fileira' => 1, 'coluna' => 2]);
        $origem->posicoes()->create(['coralista_id' => $bia->id, 'fileira' => 2, 'coluna' => 3]);
        $destino = $this->eventoComEscala($ana, $caio);

        $this->actingAs($this->secretaria())->post(route('eventos.palco.copiar', $destino), ['origem_id' => $origem->id])
            ->assertSessionHas('sucesso');

        $destino->refresh();
        $this->assertSame([2, 4], [$destino->palco_fileiras, $destino->palco_colunas]);
        $this->assertSame(
            [['coralista_id' => $ana->id, 'fileira' => 1, 'coluna' => 2]],
            $destino->posicoes()->get(['coralista_id', 'fileira', 'coluna'])->toArray(),
        );
    }

    public function test_envio_pelo_whatsapp_fica_ligado_ao_evento(): void
    {
        $evento = Evento::factory()->create();
        $grupo = GrupoWhatsapp::create(['nome' => 'Geral', 'link_convite' => 'https://chat.whatsapp.com/abc']);
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->get(route('whatsapp.index', ['texto' => 'Oi', 'ref' => "evento:{$evento->id}"]))
            ->assertInertia(fn (Assert $page) => $page->where('referencia', "evento:{$evento->id}"));

        $this->actingAs($secretaria)->post(route('whatsapp.envios.store'), [
            'grupo_whatsapp_id' => $grupo->id,
            'texto' => 'Escala do evento',
            'referencia' => "evento:{$evento->id}",
        ])->assertRedirect();

        $envio = Envio::sole();
        $this->assertSame(Canal::Whatsapp, $envio->canal);
        $this->assertSame('evento', $envio->enviavel_type);
        $this->assertTrue($envio->enviavel->is($evento));
    }

    public function test_excluir_evento_apaga_setlist_escala_e_palco(): void
    {
        $coralista = Coralista::factory()->create();
        $evento = $this->eventoComEscala($coralista);
        $evento->setlist()->create(['obra_id' => Obra::factory()->create()->id, 'ordem' => 1]);
        $evento->posicoes()->create(['coralista_id' => $coralista->id, 'fileira' => 1, 'coluna' => 1]);

        $this->actingAs($this->secretaria())->delete(route('eventos.destroy', $evento))->assertRedirect(route('eventos.index'));

        $this->assertDatabaseCount('eventos', 0);
        $this->assertDatabaseCount('evento_obras', 0);
        $this->assertDatabaseCount('evento_escalas', 0);
        $this->assertDatabaseCount('evento_posicoes', 0);
    }

    public function test_obra_no_setlist_nao_e_excluida(): void
    {
        $obra = Obra::factory()->create();
        Evento::factory()->create()->setlist()->create(['obra_id' => $obra->id, 'ordem' => 1]);

        $this->actingAs($this->secretaria())->delete(route('obras.destroy', $obra))->assertSessionHas('erro');

        $this->assertModelExists($obra);
    }

    public function test_confirmar_todos_so_muda_quem_esta_a_confirmar(): void
    {
        [$ana, $bia, $caio] = Coralista::factory()->count(3)->sequence(['nome' => 'Ana'], ['nome' => 'Bia'], ['nome' => 'Caio'])->create();
        $evento = $this->eventoComEscala($ana, $bia, $caio);
        $evento->escala()->where('coralista_id', $bia->id)->update(['confirmacao' => Confirmacao::Recusado]);

        $this->actingAs($this->secretaria())->post(route('eventos.confirmacao.todos', $evento))
            ->assertSessionHas('sucesso', '2 coralistas confirmados.');

        $this->assertSame(
            ['Ana' => 'confirmado', 'Bia' => 'recusado', 'Caio' => 'confirmado'],
            $evento->escala()->with('coralista')->get()->mapWithKeys(fn ($e) => [$e->coralista->nome => $e->confirmacao->value])->sortKeys()->all(),
        );
        $this->assertNotNull($evento->escala()->where('coralista_id', $ana->id)->value('confirmado_em'));

        // Um registro só no log, com quem mudou.
        $log = Atividade::where('alvo_tipo', 'evento')->latest('id')->first();
        $this->assertSame('Confirmar todos', $log->detalhes['contexto']);
        $this->assertSame(['Ana' => 'Confirmado', 'Caio' => 'Confirmado'], $log->depois);
        $this->assertSame(0, Atividade::where('alvo_tipo', 'evento_escala')->where('acao', 'alterou')->count());

        $this->actingAs($this->secretaria())->post(route('eventos.confirmacao.todos', $evento))
            ->assertSessionHas('erro');
    }

    public function test_confirmar_todos_de_um_naipe(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        $ana = Coralista::factory()->create(['naipe_id' => $s->id]);
        $beto = Coralista::factory()->create(['naipe_id' => $t->id]);
        $evento = $this->eventoComEscala($ana, $beto);

        $this->actingAs($this->secretaria())->post(route('eventos.confirmacao.todos', $evento), ['naipe_id' => $s->id]);

        $this->assertSame(Confirmacao::Confirmado, $evento->escala()->where('coralista_id', $ana->id)->sole()->confirmacao);
        $this->assertSame(Confirmacao::Pendente, $evento->escala()->where('coralista_id', $beto->id)->sole()->confirmacao);
    }

    public function test_chefe_de_naipe_confirma_todos_so_do_proprio_naipe(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        $ana = Coralista::factory()->create(['naipe_id' => $s->id]);
        $beto = Coralista::factory()->create(['naipe_id' => $t->id]);
        $evento = $this->eventoComEscala($ana, $beto);

        // Mesmo pedindo outro naipe (ou nenhum), fica no próprio.
        $this->actingAs(User::factory()->chefeDe($s)->create())
            ->post(route('eventos.confirmacao.todos', $evento), ['naipe_id' => $t->id]);

        $this->assertSame(Confirmacao::Confirmado, $evento->escala()->where('coralista_id', $ana->id)->sole()->confirmacao);
        $this->assertSame(Confirmacao::Pendente, $evento->escala()->where('coralista_id', $beto->id)->sole()->confirmacao);
    }

    public function test_confirmar_todos_exige_permissao_e_naipe_do_coral(): void
    {
        $evento = $this->eventoComEscala(Coralista::factory()->create());

        $this->actingAs(User::factory()->comPerfil('Pastor')->create())
            ->post(route('eventos.confirmacao.todos', $evento))->assertForbidden();

        $naipeDeFora = $this->noOutroCoral(fn () => Naipe::factory()->create());
        $this->actingAs($this->secretaria())
            ->post(route('eventos.confirmacao.todos', $evento), ['naipe_id' => $naipeDeFora->id])
            ->assertSessionHasErrors('naipe_id');
        $this->assertSame(Confirmacao::Pendente, $evento->escala()->sole()->confirmacao);
    }

    public function test_imprime_so_o_mapa_do_palco(): void
    {
        [$ana, $bia] = Coralista::factory()->count(2)->sequence(['nome' => 'Ana Palco'], ['nome' => 'Bia Recusou'])->create();
        $evento = $this->eventoComEscala($ana, $bia);
        $evento->forceFill(['palco_fileiras' => 2, 'palco_colunas' => 3])->save();
        $evento->posicoes()->create(['coralista_id' => $ana->id, 'fileira' => 1, 'coluna' => 2]);
        $evento->escala()->where('coralista_id', $bia->id)->update(['confirmacao' => Confirmacao::Recusado]);

        $this->actingAs(User::factory()->comPerfil('Pastor')->create())
            ->get(route('eventos.palco.imprimir', $evento))
            ->assertOk()
            ->assertSee("Mapa do palco · {$evento->titulo}")
            ->assertSee('Ana Palco')
            ->assertSee('Não vão: Bia Recusou')
            ->assertSee('size: A4 landscape', false);

        $this->assertDatabaseHas('atividades', ['acao' => 'exportou', 'alvo_tipo' => 'evento', 'alvo_id' => $evento->id]);
    }

    public function test_impressao_do_palco_sem_mapa_e_de_outro_coral(): void
    {
        $evento = Evento::factory()->create();

        $this->actingAs($this->secretaria())->get(route('eventos.palco.imprimir', $evento))
            ->assertOk()->assertSee('ainda não foi montado');

        $deFora = $this->noOutroCoral(fn () => Evento::factory()->create());
        $this->actingAs($this->secretaria())->get(route('eventos.palco.imprimir', $deFora))->assertNotFound();
    }
}
