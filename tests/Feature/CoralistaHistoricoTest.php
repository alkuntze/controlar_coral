<?php

namespace Tests\Feature;

use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Models\Naipe;
use App\Models\Subnaipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoralistaHistoricoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadastrar_abre_historico_de_naipe_e_situacao(): void
    {
        $naipe = Naipe::factory()->create();
        $user = User::factory()->create();

        $coralista = Coralista::cadastrar(
            ['nome' => 'Ana', 'data_entrada' => '2024-03-01'],
            $naipe->id,
            null,
            por: $user,
        );

        $this->assertSame(SituacaoCoralista::Ativo, $coralista->situacao);
        $this->assertCount(1, $coralista->historicoNaipes);
        $this->assertNull($coralista->historicoNaipes->first()->fim);
        $this->assertSame($user->id, $coralista->historicoNaipes->first()->user_id);
        $this->assertCount(1, $coralista->historicoSituacoes);
    }

    public function test_trocar_naipe_fecha_o_registro_atual_e_abre_outro(): void
    {
        $coralista = Coralista::factory()->create();
        $novo = Subnaipe::factory()->create();

        $coralista->trocarNaipe($novo->naipe_id, $novo->id, now()->startOfDay());

        $coralista->refresh();
        $this->assertSame($novo->naipe_id, $coralista->naipe_id);
        $this->assertSame($novo->id, $coralista->subnaipe_id);
        $this->assertCount(2, $coralista->historicoNaipes);
        $this->assertSame(1, $coralista->historicoNaipes()->whereNull('fim')->count());
        $this->assertSame($novo->naipe_id, $coralista->historicoNaipes()->whereNull('fim')->first()->naipe_id);
    }

    public function test_trocar_para_o_mesmo_naipe_nao_gera_historico(): void
    {
        $coralista = Coralista::factory()->create();

        $coralista->trocarNaipe($coralista->naipe_id, null, now());

        $this->assertCount(1, $coralista->fresh()->historicoNaipes);
    }

    public function test_mudar_situacao_registra_historico(): void
    {
        $coralista = Coralista::factory()->create();

        $coralista->mudarSituacao(SituacaoCoralista::Afastado, now(), 'Viagem');

        $this->assertSame(SituacaoCoralista::Afastado, $coralista->fresh()->situacao);
        $this->assertSame('Viagem', $coralista->historicoSituacoes()->first()->motivo);
        $this->assertCount(2, $coralista->historicoSituacoes);
    }

    public function test_anonimizar_apaga_dados_pessoais_e_mantem_o_registro(): void
    {
        $coralista = Coralista::factory()->create();
        $usuario = User::factory()->create();
        $this->vinculo($usuario)->update(['coralista_id' => $coralista->id]);

        $coralista->anonimizar();

        $coralista->refresh();
        $this->assertTrue($coralista->anonimizado());
        $this->assertNull($coralista->email);
        $this->assertNull($coralista->telefone);
        $this->assertNull($coralista->data_nascimento);
        $this->assertStringStartsWith('Coralista removido', $coralista->nome);
        $this->assertSame(SituacaoCoralista::Desligado, $coralista->situacao);
        $this->assertNull($this->vinculo($usuario)->coralista_id);
    }

    public function test_aniversariantes_do_mes(): void
    {
        Coralista::factory()->create(['data_nascimento' => '1990-05-20']);
        Coralista::factory()->create(['data_nascimento' => '1985-05-03']);
        Coralista::factory()->create(['data_nascimento' => '1985-06-03']);

        $dias = Coralista::aniversariantesDoMes(5)->get()->map(fn ($c) => $c->data_nascimento->day)->all();

        $this->assertSame([3, 20], $dias);
    }
}
