<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Coralista;
use App\Models\User;
use Database\Seeders\NaipeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportacaoCoralistasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NaipeSeeder::class);
    }

    private function enviar(string $csv, ?User $user = null)
    {
        return $this->actingAs($user ?? User::factory()->create(['perfil' => Perfil::Regente]))
            ->post(route('coralistas.importar.store'), [
                'arquivo' => UploadedFile::fake()->createWithContent('coralistas.csv', $csv),
            ]);
    }

    public function test_importa_planilha_com_ponto_e_virgula_e_datas_brasileiras(): void
    {
        $csv = "nome;naipe;subnaipe;telefone;email;data_nascimento;data_entrada\n"
            ."Maria da Silva;S;S1;(51) 99999-8888;maria@exemplo.com;20/05/1990;01/03/2024\n"
            ."João Pereira;Tenor;;51988887777;;;\n";

        $this->enviar($csv)->assertRedirect(route('coralistas.importar'))
            ->assertSessionHas('resultado', fn ($r) => $r['importados'] === 2 && $r['erros'] === []);

        $maria = Coralista::where('nome', 'Maria da Silva')->sole();
        $this->assertSame('S1', $maria->subnaipe->nome);
        $this->assertSame('1990-05-20', $maria->data_nascimento->toDateString());
        $this->assertSame('5551999998888', $maria->telefone);
        $this->assertCount(1, $maria->historicoNaipes);
        $this->assertSame('T', Coralista::where('nome', 'João Pereira')->sole()->naipe->sigla);
    }

    public function test_aceita_virgula_e_arquivo_do_excel_em_windows_1252(): void
    {
        $csv = mb_convert_encoding("nome,naipe\nJosé Antônio,Baixo\n", 'Windows-1252', 'UTF-8');

        $this->enviar($csv)->assertSessionHas('resultado', fn ($r) => $r['importados'] === 1);

        $this->assertTrue(Coralista::where('nome', 'José Antônio')->exists());
    }

    public function test_uma_linha_invalida_impede_toda_a_importacao(): void
    {
        $csv = "nome;naipe;data_nascimento\nAna;S;\nBeto;X;\nCarla;C;31/02/2000\n";

        $this->enviar($csv)->assertSessionHas('resultado', function ($r) {
            return $r['importados'] === 0
                && count($r['erros']) === 2
                && str_starts_with($r['erros'][0], 'Linha 3:')
                && str_starts_with($r['erros'][1], 'Linha 4:');
        });

        $this->assertSame(0, Coralista::count());
    }

    public function test_nome_ja_cadastrado_e_ignorado(): void
    {
        Coralista::factory()->create(['nome' => 'Ana Lima']);

        $this->enviar("nome;naipe\nana lima;S\nBruna;C\n")
            ->assertSessionHas('resultado', fn ($r) => $r['importados'] === 1 && count($r['ignorados']) === 1);
    }

    public function test_cabecalho_sem_naipe(): void
    {
        $this->enviar("nome\nAna\n")
            ->assertSessionHas('resultado', fn ($r) => $r['erros'] === ['Falta a coluna "naipe" no cabeçalho.']);
    }

    public function test_chefe_de_naipe_nao_importa(): void
    {
        $chefe = User::factory()->create(['perfil' => Perfil::ChefeNaipe]);

        $this->enviar("nome;naipe\nAna;S\n", $chefe)->assertForbidden();
    }

    public function test_baixa_modelo(): void
    {
        $this->actingAs(User::factory()->create(['perfil' => Perfil::Regente]))
            ->get(route('coralistas.importar.modelo'))
            ->assertOk()
            ->assertDownload('modelo-coralistas.csv');
    }
}
