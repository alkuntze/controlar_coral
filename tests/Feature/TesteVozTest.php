<?php

namespace Tests\Feature;

use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Inscricao;
use App\Models\Naipe;
use App\Models\ObraArquivo;
use App\Models\User;
use App\Services\Frequencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TesteVozTest extends TestCase
{
    use RefreshDatabase;

    private User $regente;

    private Naipe $tenor;

    private Naipe $baixo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->regente = User::factory()->comPerfil('Regente')->create();
        $this->tenor = Naipe::factory()->create(['nome' => 'Tenor', 'sigla' => 'T']);
        $this->baixo = Naipe::factory()->create(['nome' => 'Baixo', 'sigla' => 'B']);
        $this->actingAs($this->regente);
    }

    private function novo(): Coralista
    {
        $c = Coralista::factory()->create(['nome' => 'Novo Cantor', 'naipe_id' => Naipe::aDefinir()->id, 'data_entrada' => today()->subMonth()]);
        $i = Inscricao::factory()->create();
        $i->forceFill(['coralista_id' => $c->id, 'situacao' => 'aprovada'])->save();

        return $c;
    }

    private function lista(array $filtros = []): array
    {
        return collect($this->get(route('testes-voz.index', $filtros))->assertOk()->viewData('page')['props']['coralistas']['data'])->pluck('nome')->all();
    }

    public function test_novo_vai_para_o_naipe_do_teste_com_historico(): void
    {
        $c = $this->novo();
        $sub = $this->tenor->subnaipes()->create(['nome' => 'T1', 'ordem' => 1]);
        $this->assertSame(['Novo Cantor'], $this->lista());
        $this->get(route('testes-voz.create', $c))->assertInertia(fn (Assert $p) => $p->where('coralista.novo', true)->where('coralista.naipe_id', null)->has('naipes', 2));

        $this->post(route('testes-voz.store', $c), ['data' => today()->toDateString(), 'naipe_id' => $this->tenor->id, 'subnaipe_id' => $sub->id, 'observacoes' => 'Boa extensão'])
            ->assertSessionHas('sucesso');

        $c->refresh();
        $this->assertSame($this->tenor->id, $c->naipe_id);
        $this->assertSame($sub->id, $c->subnaipe_id);
        $this->assertSame(2, $c->historicoNaipes()->count());
        $this->assertSame([], $this->lista());
        $this->assertSame(['Novo Cantor'], $this->lista(['feitos' => '1']));
    }

    public function test_a_definir_nao_e_resultado(): void
    {
        $c = $this->novo();

        $this->post(route('testes-voz.store', $c), ['data' => today()->toDateString(), 'naipe_id' => Naipe::aDefinir()->id])->assertSessionHasErrors('naipe_id');
        $this->post(route('testes-voz.store', $c), ['data' => today()->addDay()->toDateString(), 'naipe_id' => $this->tenor->id])->assertSessionHasErrors('data');
        $this->assertSame(0, $c->testesVoz()->count());
    }

    public function test_veterano_faz_uma_vez_e_nao_volta_a_ficar_pendente(): void
    {
        $v = Coralista::factory()->create(['nome' => 'Veterano', 'naipe_id' => $this->tenor->id]);
        $this->tenor->update(['lider_coralista_id' => $v->id]);
        $this->assertSame(['Veterano'], $this->lista(['aba' => 'veteranos']));

        $this->post(route('testes-voz.store', $v), ['data' => today()->toDateString(), 'naipe_id' => $this->baixo->id]);
        $this->assertSame($this->baixo->id, $v->refresh()->naipe_id);
        $this->assertNull($this->tenor->refresh()->lider_coralista_id);

        $this->travel(2)->years();
        $this->assertSame([], $this->lista(['aba' => 'veteranos']));
    }

    public function test_ja_fez_o_teste_em_lote_mantem_o_naipe_e_ignora_a_definir(): void
    {
        $v = Coralista::factory()->count(2)->create(['naipe_id' => $this->tenor->id]);
        $novo = $this->novo();

        $this->post(route('testes-voz.ja-feito'), ['ids' => [...$v->pluck('id'), $novo->id]])->assertSessionHas('sucesso');
        $this->assertSame([1, 1, 0], [$v[0]->testesVoz()->count(), $v[1]->testesVoz()->count(), $novo->testesVoz()->count()]);
        $this->assertNull($v[0]->ultimoTesteVoz->data);
        $this->assertSame($this->tenor->id, $v[0]->refresh()->naipe_id);

        $alheio = $this->noOutroCoral(fn () => Coralista::factory()->create());
        $this->post(route('testes-voz.ja-feito'), ['ids' => [$alheio->id]])->assertSessionHasErrors('ids.0');
        $this->get(route('testes-voz.create', $alheio->id))->assertNotFound();
    }

    public function test_a_definir_nao_tem_lider_subnaipe_nem_kit_mas_funciona_na_chamada(): void
    {
        $c = $this->novo();
        $ad = Naipe::aDefinir();
        $this->assertSame($ad->id, Naipe::aDefinir()->id);

        $this->put(route('naipes.lider', $ad), ['coralista_id' => $c->id])->assertNotFound();
        $this->post(route('naipes.subnaipes.store', $ad), ['nome' => 'X'])->assertNotFound();
        $this->get(route('naipes.index'))->assertInertia(fn (Assert $p) => $p->has('naipes', 2));
        $this->assertSame(0, ObraArquivo::count());

        $ensaio = Ensaio::factory()->create(['data' => today()->subDay()]);
        $this->post(route('ensaios.chamada', $ensaio), ['presencas' => [['coralista_id' => $c->id, 'status' => 'presente']]])->assertSessionHasNoErrors();
        $this->assertSame($ad->id, Frequencia::porNaipe(null, null)->sole()['naipe_id']);
        foreach (['frequencia', 'coralistas.index', 'coralistas.imprimir', 'dashboard', 'avisos.create'] as $rota) {
            $this->get(route($rota))->assertOk();
        }
        $this->get(route('coralistas.show', $c))->assertInertia(fn (Assert $p) => $p->where('testePendente', true));
    }

    public function test_observacoes_so_para_quem_registra(): void
    {
        $c = Coralista::factory()->create(['naipe_id' => $this->tenor->id]);
        $this->post(route('testes-voz.store', $c), ['data' => today()->toDateString(), 'naipe_id' => $this->tenor->id, 'observacoes' => 'Afinação a trabalhar']);

        $this->get(route('coralistas.show', $c))->assertInertia(fn (Assert $p) => $p->where('testesVoz.0.observacoes', 'Afinação a trabalhar'));
        $chefe = User::factory()->chefeDe($this->tenor, $c)->create();
        $this->actingAs($chefe)->get(route('coralistas.show', $c))->assertInertia(fn (Assert $p) => $p->where('testesVoz.0.observacoes', null));
    }
}
