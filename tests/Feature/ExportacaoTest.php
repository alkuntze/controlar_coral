<?php

namespace Tests\Feature;

use App\Enums\Confirmacao;
use App\Enums\Perfil;
use App\Enums\StatusPresenca;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportacaoTest extends TestCase
{
    use RefreshDatabase;

    private function secretaria(): User
    {
        return User::factory()->create(['perfil' => Perfil::Secretaria]);
    }

    public function test_csv_de_coralistas_para_o_excel_e_respeita_o_naipe_do_lider(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        Coralista::factory()->create(['nome' => 'Ana Soprano', 'naipe_id' => $s->id]);
        Coralista::factory()->create(['nome' => '=HYPERLINK("x")', 'naipe_id' => $s->id]);
        Coralista::factory()->create(['nome' => 'Tiago Tenor', 'naipe_id' => $t->id]);

        $csv = $this->actingAs($this->secretaria())->get(route('coralistas.exportar'))->assertOk()->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBFNome;Naipe;", $csv);
        // Campos com espaço vão entre aspas (CSV padrão, o Excel abre normalmente).
        $this->assertStringContainsString('"Ana Soprano";', $csv);
        $this->assertStringContainsString('"Tiago Tenor";', $csv);
        // Texto que o Excel leria como fórmula vai neutralizado.
        $this->assertStringContainsString('"\'=HYPERLINK', $csv);

        $lider = User::factory()->chefeDe($s)->create();
        $csv = $this->actingAs($lider)->get(route('coralistas.exportar'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Ana Soprano', $csv);
        $this->assertStringNotContainsString('Tiago Tenor', $csv);

        $this->actingAs($lider)->get(route('coralistas.imprimir'))->assertOk()
            ->assertSee('Ana Soprano')->assertDontSee('Tiago Tenor')->assertSee('Imprimir ou salvar em PDF');
    }

    public function test_frequencia_em_csv_e_para_imprimir(): void
    {
        $coralista = Coralista::factory()->create(['nome' => 'Bia Contralto']);
        $ensaio = Ensaio::factory()->create(['data' => today()->subWeek()]);
        $ensaio->presencas()->create(['coralista_id' => $coralista->id, 'naipe_id' => $coralista->naipe_id, 'status' => StatusPresenca::Atraso]);
        $secretaria = $this->secretaria();

        $csv = $this->actingAs($secretaria)->get(route('frequencia.exportar'))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Bia Contralto";', $csv);
        $this->assertStringContainsString(';100,0', $csv);

        $this->actingAs($secretaria)->get(route('frequencia.imprimir'))->assertOk()->assertSee('Bia Contralto')->assertSee('100,0%');
    }

    public function test_folha_do_evento_com_setlist_escala_e_palco(): void
    {
        $naipe = Naipe::factory()->create(['nome' => 'Soprano', 'sigla' => 'S']);
        $ana = Coralista::factory()->create(['nome' => 'Ana Lima', 'naipe_id' => $naipe->id]);
        $bia = Coralista::factory()->create(['nome' => 'Bia Souza', 'naipe_id' => $naipe->id]);
        $evento = Evento::factory()->create(['titulo' => 'Missa de Natal']);
        $evento->setlist()->create(['obra_id' => Obra::factory()->create(['titulo' => 'Noite Feliz'])->id, 'ordem' => 1, 'observacao' => 'Só 1ª estrofe']);
        $evento->escala()->create(['coralista_id' => $ana->id, 'confirmacao' => Confirmacao::Confirmado]);
        $evento->escala()->create(['coralista_id' => $bia->id, 'confirmacao' => Confirmacao::Recusado]);
        $evento->forceFill(['palco_fileiras' => 1, 'palco_colunas' => 2])->save();
        $evento->posicoes()->create(['coralista_id' => $ana->id, 'fileira' => 1, 'coluna' => 2]);
        $lider = User::factory()->chefeDe($naipe, $ana)->create();

        $this->actingAs($lider)->get(route('eventos.imprimir', $evento))->assertOk()
            ->assertSee('Missa de Natal')->assertSee('Noite Feliz')->assertSee('Só 1ª estrofe')
            ->assertSee('Não vão: Bia Souza')->assertSee('Mapa do palco');

        $csv = $this->actingAs($lider)->get(route('eventos.exportar', $evento))->assertOk()->streamedContent();
        $this->assertStringContainsString('Soprano;"Ana Lima";;Confirmado', $csv);
        $this->assertStringContainsString('Soprano;"Bia Souza";;"Não vai"', $csv);
    }

    public function test_dados_pessoais_lgpd_em_json(): void
    {
        $coralista = Coralista::factory()->create(['nome' => 'Carla Mendes', 'consentimento_em' => now()]);
        $ensaio = Ensaio::factory()->create();
        $ensaio->presencas()->create(['coralista_id' => $coralista->id, 'naipe_id' => $coralista->naipe_id, 'status' => StatusPresenca::Presente]);

        $resposta = $this->actingAs($this->secretaria())->get(route('coralistas.dados', $coralista))->assertOk();
        $resposta->assertHeader('Content-Disposition', 'attachment; filename="dados-carla-mendes.json"');
        $resposta->assertJsonPath('dados_pessoais.nome', 'Carla Mendes');
        $resposta->assertJsonPath('presencas_nos_ensaios.0.registro', 'Presente');
        $this->assertNotNull($resposta->json('consentimento.registrado_em'));

        $lider = User::factory()->chefeDe($coralista->naipe)->create();
        $this->actingAs($lider)->get(route('coralistas.dados', $coralista))->assertForbidden();
    }
}
