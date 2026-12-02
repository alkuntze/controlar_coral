<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\StatusObra;
use App\Enums\TipoArquivo;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\ObraArquivo;
use App\Models\Ocasiao;
use App\Models\User;
use Database\Seeders\OcasiaoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RepertorioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(OcasiaoSeeder::class);
    }

    private function secretaria(): User
    {
        return User::factory()->create(['perfil' => Perfil::Secretaria]);
    }

    private function enviarArquivo(User $user, Obra $obra, array $dados)
    {
        return $this->actingAs($user)->post(route('obras.arquivos.store', $obra), $dados);
    }

    public function test_cadastra_obra_com_ocasioes(): void
    {
        $natal = Ocasiao::where('nome', 'Natal')->sole();
        $advento = Ocasiao::where('nome', 'Advento')->sole();

        $this->actingAs($this->secretaria())->post(route('obras.store'), [
            'titulo' => 'Glória in Excelsis',
            'compositor' => 'Vivaldi',
            'formacao' => 'SATB',
            'status' => 'em_estudo',
            'ocasioes' => [$natal->id, $advento->id],
        ])->assertRedirect();

        $obra = Obra::sole();
        $this->assertSame('gloria in excelsis vivaldi', $obra->busca);
        $this->assertEqualsCanonicalizing([$natal->id, $advento->id], $obra->ocasioes->pluck('id')->all());
    }

    public function test_busca_ignora_acento_e_maiuscula_e_esconde_arquivadas(): void
    {
        Obra::factory()->create(['titulo' => 'Glória', 'compositor' => 'Vivaldi']);
        Obra::factory()->create(['titulo' => 'Aleluia', 'arranjador' => 'José Côrtes']);
        Obra::factory()->create(['titulo' => 'Glória antiga', 'status' => StatusObra::Arquivada]);
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->get(route('obras.index', ['busca' => 'GLORIA']))
            ->assertInertia(fn (Assert $page) => $page->has('obras.data', 1)->where('obras.data.0.titulo', 'Glória'));

        $this->actingAs($secretaria)->get(route('obras.index', ['busca' => 'cortes']))
            ->assertInertia(fn (Assert $page) => $page->has('obras.data', 1)->where('obras.data.0.titulo', 'Aleluia'));

        $this->actingAs($secretaria)->get(route('obras.index', ['busca' => 'gloria', 'status' => 'arquivada']))
            ->assertInertia(fn (Assert $page) => $page->has('obras.data', 1)->where('obras.data.0.titulo', 'Glória antiga'));
    }

    public function test_filtra_por_ocasiao(): void
    {
        $natal = Ocasiao::where('nome', 'Natal')->sole();
        Obra::factory()->create(['titulo' => 'Noite Feliz'])->ocasioes()->attach($natal);
        Obra::factory()->create(['titulo' => 'Outra']);

        $this->actingAs($this->secretaria())->get(route('obras.index', ['ocasiao' => $natal->id]))
            ->assertInertia(fn (Assert $page) => $page->has('obras.data', 1)->where('obras.data.0.titulo', 'Noite Feliz'));
    }

    public function test_envia_kit_de_audio_do_naipe_com_titulo_automatico(): void
    {
        $obra = Obra::factory()->create();
        $tenor = Naipe::factory()->create(['nome' => 'Tenor']);

        $this->enviarArquivo($this->secretaria(), $obra, [
            'tipo' => 'kit_audio',
            'naipe_id' => $tenor->id,
            'arquivo' => UploadedFile::fake()->create('tenor.mp3', 500, 'audio/mpeg'),
        ])->assertSessionHas('sucesso');

        $arquivo = ObraArquivo::sole();
        $this->assertSame(TipoArquivo::KitAudio, $arquivo->tipo);
        $this->assertSame('Kit – Tenor', $arquivo->titulo);
        $this->assertSame(32, strlen($arquivo->token_publico));
        Storage::disk('local')->assertExists($arquivo->path);
    }

    public function test_partitura_precisa_ser_pdf_ou_imagem(): void
    {
        $this->enviarArquivo($this->secretaria(), Obra::factory()->create(), [
            'tipo' => 'partitura',
            'arquivo' => UploadedFile::fake()->create('partitura.mp3', 100, 'audio/mpeg'),
        ])->assertSessionHasErrors(['arquivo' => 'A partitura precisa ser PDF ou imagem (JPG, PNG).']);
    }

    public function test_arquivo_acima_de_20_mb_e_recusado(): void
    {
        $this->enviarArquivo($this->secretaria(), Obra::factory()->create(), [
            'tipo' => 'kit_audio',
            'arquivo' => UploadedFile::fake()->create('grande.mp3', 21 * 1024, 'audio/mpeg'),
        ])->assertSessionHasErrors(['arquivo' => 'O arquivo passa de 20 MB.']);
    }

    public function test_link_publico_funciona_sem_login_e_link_novo_invalida_o_antigo(): void
    {
        $obra = Obra::factory()->create(['titulo' => 'Ave Maria']);
        $secretaria = $this->secretaria();
        $this->enviarArquivo($secretaria, $obra, [
            'tipo' => 'partitura',
            'arquivo' => UploadedFile::fake()->create('ave.pdf', 200, 'application/pdf'),
        ]);
        $arquivo = ObraArquivo::sole();
        $antigo = $arquivo->token_publico;

        auth()->logout();
        $this->get(route('kit.show', $antigo))
            ->assertInertia(fn (Assert $page) => $page->component('kit')->where('obra.titulo', 'Ave Maria')->where('arquivo.pdf', true));
        $this->get(route('kit.arquivo', $antigo))->assertOk();

        $this->actingAs($secretaria)->post(route('arquivos.novo-link', $arquivo))->assertSessionHas('sucesso');
        auth()->logout();

        $this->get(route('kit.show', $antigo))->assertNotFound();
        $this->get(route('kit.show', $arquivo->fresh()->token_publico))->assertOk();
    }

    public function test_remover_arquivo_e_obra_apaga_do_disco(): void
    {
        $obra = Obra::factory()->create();
        $secretaria = $this->secretaria();
        foreach (['a.pdf', 'b.pdf'] as $nome) {
            $this->enviarArquivo($secretaria, $obra, ['tipo' => 'partitura', 'arquivo' => UploadedFile::fake()->create($nome, 50, 'application/pdf')]);
        }
        [$primeiro, $segundo] = ObraArquivo::orderBy('id')->get();

        $this->actingAs($secretaria)->delete(route('arquivos.destroy', $primeiro))->assertSessionHas('sucesso');
        Storage::disk('local')->assertMissing($primeiro->path);

        $this->actingAs($secretaria)->delete(route('obras.destroy', $obra))->assertRedirect(route('obras.index'));
        Storage::disk('local')->assertMissing($segundo->path);
        $this->assertSame(0, ObraArquivo::count());
    }

    public function test_lider_de_naipe_consulta_mas_nao_altera(): void
    {
        $obra = Obra::factory()->create();
        $chefe = User::factory()->chefeDe(Naipe::factory()->create())->create();

        $this->actingAs($chefe)->get(route('obras.index'))->assertOk();
        $this->actingAs($chefe)->get(route('obras.show', $obra))
            ->assertInertia(fn (Assert $page) => $page->where('podeEditar', false)->where('podeEnviarWhatsapp', false));
        $this->actingAs($chefe)->get(route('obras.create'))->assertForbidden();
        $this->enviarArquivo($chefe, $obra, [
            'tipo' => 'partitura',
            'arquivo' => UploadedFile::fake()->create('p.pdf', 50, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_whatsapp_recebe_a_mensagem_pronta(): void
    {
        $this->actingAs($this->secretaria())->get(route('whatsapp.index', ['texto' => 'Kits do Glória: link']))
            ->assertInertia(fn (Assert $page) => $page->where('textoInicial', 'Kits do Glória: link'));
    }
}
