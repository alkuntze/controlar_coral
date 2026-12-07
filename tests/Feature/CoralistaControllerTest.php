<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Naipe;
use App\Models\Subnaipe;
use App\Models\User;
use App\Support\Miniatura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CoralistaControllerTest extends TestCase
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

    public function test_regente_cadastra_coralista_com_telefone_normalizado_e_historico(): void
    {
        Storage::fake('local');
        $subnaipe = Subnaipe::factory()->create();

        $this->actingAs($this->regente())
            ->post(route('coralistas.store'), [
                'nome' => 'Maria Souza',
                'telefone' => '(51) 99999-8888',
                'data_entrada' => '2024-02-01',
                'naipe_id' => $subnaipe->naipe_id,
                'subnaipe_id' => $subnaipe->id,
                'situacao' => 'ativo',
                'consentimento' => '1',
                'foto' => UploadedFile::fake()->image('maria.png'),
            ])
            ->assertRedirect();

        $coralista = Coralista::sole();
        $this->assertSame('5551999998888', $coralista->telefone);
        $this->assertNotNull($coralista->consentimento_em);
        $this->assertCount(1, $coralista->historicoNaipes);
        Storage::disk('local')->assertExists($coralista->foto_path);
    }

    public function test_idade_aparece_na_lista_na_ficha_e_na_exportacao(): void
    {
        // Noite no horário de Brasília: em UTC já seria dia 7, mas a idade usa a data local.
        $this->travelTo(now()->setTimezone('America/Sao_Paulo')->setDate(2026, 12, 6)->setTime(22, 30));
        $coralista = Coralista::factory()->create(['data_nascimento' => '1973-10-24']);
        $regente = $this->regente();
        $idade = '53 anos, 1 mês e 12 dias';

        $this->actingAs($regente)->get(route('coralistas.index'))
            ->assertInertia(fn (Assert $page) => $page->where('coralistas.data.0.idade', $idade));
        $this->actingAs($regente)->get(route('coralistas.show', $coralista))
            ->assertInertia(fn (Assert $page) => $page->where('coralista.idade', $idade));
        $this->assertStringContainsString($idade, $this->actingAs($regente)->get(route('coralistas.exportar'))->streamedContent());
        $this->actingAs($regente)->get(route('coralistas.imprimir'))->assertSee($idade);
    }

    public function test_miniatura_da_foto_aparece_na_lista_e_na_chamada_e_sai_junto_com_a_foto(): void
    {
        Storage::fake('local');
        $regente = $this->regente();
        $coralista = Coralista::factory()->create();
        $coralista->forceFill(['foto_path' => UploadedFile::fake()->image('maria.png', 400, 300)->store('coralistas/fotos', 'local')])->save();
        $ensaio = Ensaio::factory()->create(['data' => today()]);

        $this->actingAs($regente)->get(route('coralistas.index'))
            ->assertInertia(fn (Assert $page) => $page->where('coralistas.data.0.miniatura', $coralista->miniaturaUrl()));
        $this->actingAs($regente)->get(route('ensaios.show', $ensaio))
            ->assertInertia(fn (Assert $page) => $page->where('coralistas.0.miniatura', $coralista->miniaturaUrl()));

        $this->actingAs($regente)->get($coralista->miniaturaUrl())->assertOk();
        $miniatura = Miniatura::caminho($coralista->foto_path);

        if (function_exists('imagejpeg')) {
            Storage::disk('local')->assertExists($miniatura);
            $this->assertSame([Miniatura::LADO, Miniatura::LADO], array_slice(getimagesizefromstring(Storage::disk('local')->get($miniatura)), 0, 2));
        } else {
            // Sem JPEG no GD: entrega a foto original e não cria arquivo.
            Storage::disk('local')->assertMissing($miniatura);
        }

        // Trocar a foto apaga a miniatura antiga.
        $this->actingAs($regente)->put(route('coralistas.update', $coralista), [
            'nome' => $coralista->nome, 'data_entrada' => $coralista->data_entrada->toDateString(),
            'naipe_id' => $coralista->naipe_id, 'situacao' => 'ativo', 'remover_foto' => '1',
        ])->assertRedirect();
        Storage::disk('local')->assertMissing($miniatura);
        $this->assertNull($coralista->fresh()->miniaturaUrl());
    }

    public function test_subnaipe_precisa_ser_do_naipe(): void
    {
        $outroNaipe = Naipe::factory()->create();
        $subnaipe = Subnaipe::factory()->create();

        $this->actingAs($this->regente())
            ->post(route('coralistas.store'), [
                'nome' => 'X', 'data_entrada' => '2024-01-01', 'situacao' => 'ativo',
                'naipe_id' => $outroNaipe->id, 'subnaipe_id' => $subnaipe->id,
            ])
            ->assertSessionHasErrors(['subnaipe_id' => 'O subnaipe escolhido não pertence a este naipe.']);
    }

    public function test_data_digitada_invalida_volta_com_erro_em_portugues(): void
    {
        $naipe = Naipe::factory()->create();

        // O campo de data envia o texto como está quando não forma uma data válida.
        $this->actingAs($this->regente())
            ->post(route('coralistas.store'), [
                'nome' => 'X', 'naipe_id' => $naipe->id, 'situacao' => 'ativo',
                'data_entrada' => '2024-01-01',
                'data_nascimento' => '31/02/2000',
            ])
            ->assertSessionHasErrors(['data_nascimento' => 'O campo data de nascimento deve ser uma data válida.']);
    }

    public function test_editar_trocando_naipe_gera_historico(): void
    {
        $coralista = Coralista::factory()->create();
        $novoNaipe = Naipe::factory()->create();

        $this->actingAs($this->regente())
            ->put(route('coralistas.update', $coralista), [
                'nome' => $coralista->nome,
                'data_entrada' => $coralista->data_entrada->toDateString(),
                'naipe_id' => $novoNaipe->id,
            ])
            ->assertRedirect(route('coralistas.show', $coralista));

        $this->assertSame($novoNaipe->id, $coralista->fresh()->naipe_id);
        $this->assertCount(2, $coralista->historicoNaipes()->get());
    }

    public function test_mudar_situacao(): void
    {
        $coralista = Coralista::factory()->create();

        $this->actingAs($this->regente())
            ->post(route('coralistas.situacao', $coralista), [
                'situacao' => 'afastado', 'data' => '2026-11-01', 'motivo' => 'Licença',
            ]);

        $this->assertSame(SituacaoCoralista::Afastado, $coralista->fresh()->situacao);
    }

    public function test_anonimizar_pela_tela(): void
    {
        $coralista = Coralista::factory()->create();

        $this->actingAs($this->regente())
            ->post(route('coralistas.anonimizar', $coralista))
            ->assertRedirect(route('coralistas.index'));

        $this->assertTrue($coralista->fresh()->anonimizado());
    }

    public function test_lista_filtra_por_situacao_ativo_por_padrao(): void
    {
        Coralista::factory()->create(['nome' => 'Ativa']);
        Coralista::factory()->situacao(SituacaoCoralista::Desligado)->create(['nome' => 'Desligada']);

        $this->actingAs($this->regente())
            ->get(route('coralistas.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('coralistas/index')
                ->has('coralistas.data', 1)
                ->where('coralistas.data.0.nome', 'Ativa'));
    }

    public function test_chefe_de_naipe_ve_so_o_proprio_naipe_e_nao_edita(): void
    {
        $meuNaipe = Naipe::factory()->create();
        $doMeuNaipe = Coralista::factory()->create(['naipe_id' => $meuNaipe->id]);
        $deOutroNaipe = Coralista::factory()->create();
        $chefe = User::factory()->chefeDe($meuNaipe, $doMeuNaipe)->create();

        $this->actingAs($chefe)
            ->get(route('coralistas.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('coralistas.data', 1)
                ->where('coralistas.data.0.id', $doMeuNaipe->id)
                ->where('podeGerenciar', false));

        $this->actingAs($chefe)->get(route('coralistas.show', $doMeuNaipe))->assertOk();
        $this->actingAs($chefe)->get(route('coralistas.show', $deOutroNaipe))->assertForbidden();
        $this->actingAs($chefe)->get(route('coralistas.edit', $doMeuNaipe))->assertForbidden();
        $this->actingAs($chefe)->get(route('coralistas.create'))->assertForbidden();
    }

    public function test_admin_tem_acesso_total(): void
    {
        $coralista = Coralista::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('coralistas.edit', $coralista))
            ->assertOk();
    }
}
