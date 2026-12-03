<?php

namespace Tests\Feature;

use App\Enums\AcaoAtividade;
use App\Enums\Perfil;
use App\Enums\SituacaoCoralista;
use App\Models\Atividade;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\User;
use App\Support\Auditoria\Auditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LogDoSistemaTest extends TestCase
{
    use RefreshDatabase;

    private function ultima(?AcaoAtividade $acao = null): Atividade
    {
        return Atividade::query()->when($acao, fn ($q) => $q->where('acao', $acao))->latest('id')->firstOrFail();
    }

    public function test_alteracao_guarda_usuario_e_so_os_campos_que_mudaram(): void
    {
        $secretaria = User::factory()->create(['perfil' => Perfil::Secretaria, 'name' => 'Ana Secretária']);
        $coralista = Coralista::factory()->create(['nome' => 'Maria', 'situacao' => SituacaoCoralista::Ativo]);
        $this->actingAs($secretaria);

        $coralista->forceFill(['nome' => 'Maria Silva', 'situacao' => SituacaoCoralista::Afastado])->save();

        $log = $this->ultima();
        $this->assertSame(AcaoAtividade::Alterou, $log->acao);
        $this->assertSame($secretaria->id, $log->user_id);
        $this->assertSame('Ana Secretária', $log->usuario_nome);
        $this->assertSame(['coralista', $coralista->id], [$log->alvo_tipo, $log->alvo_id]);
        $this->assertSame(['nome' => 'Maria', 'situacao' => 'ativo'], $log->antes);
        $this->assertSame(['nome' => 'Maria Silva', 'situacao' => 'afastado'], $log->depois);
    }

    public function test_inclusao_e_exclusao_sao_registradas(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $obra = Obra::factory()->create(['titulo' => 'Glória']);

        $this->assertSame('Glória', $this->ultima(AcaoAtividade::Criou)->depois['titulo']);

        $obra->delete();

        $log = $this->ultima(AcaoAtividade::Excluiu);
        $this->assertSame('Glória', $log->antes['titulo']);
        $this->assertSame('Glória', $log->alvo_descricao);
    }

    public function test_senha_nunca_vai_para_o_log(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);

        $usuario->update(['password' => 'NovaSenha-123']);

        $log = $this->ultima(AcaoAtividade::Alterou);
        $this->assertSame(Auditoria::OCULTO, $log->depois['password']);
        $this->assertStringNotContainsString('NovaSenha', json_encode($log->toArray()));
    }

    public function test_login_saida_e_tentativas_recusadas(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@coral.test', 'password' => 'senha-certa']);

        $this->post('/login', ['email' => 'ana@coral.test', 'password' => 'errada']);
        $falha = $this->ultima(AcaoAtividade::LoginFalhou);
        $this->assertSame($usuario->id, $falha->alvo_id);
        $this->assertNull($falha->user_id);
        $this->assertSame('Senha incorreta', $falha->detalhes['Motivo']);

        $this->post('/login', ['email' => 'ninguem@coral.test', 'password' => 'x']);
        $this->assertSame('E-mail não cadastrado', $this->ultima(AcaoAtividade::LoginFalhou)->detalhes['Motivo']);

        $this->post('/login', ['email' => 'ana@coral.test', 'password' => 'senha-certa']);
        $this->assertSame($usuario->id, $this->ultima(AcaoAtividade::Entrou)->user_id);

        $this->post('/logout');
        $this->assertSame($usuario->id, $this->ultima(AcaoAtividade::Saiu)->user_id);
    }

    public function test_chamada_vira_um_registro_so_com_quem_mudou(): void
    {
        $ensaio = Ensaio::factory()->create(['data' => today()]);
        [$ana, $bia] = Coralista::factory()->count(2)->sequence(['nome' => 'Ana'], ['nome' => 'Bia'])->create();
        $regente = User::factory()->create(['perfil' => Perfil::Regente]);

        $this->actingAs($regente)->post(route('ensaios.chamada', $ensaio), ['presencas' => [
            ['coralista_id' => $ana->id, 'status' => 'presente'],
            ['coralista_id' => $bia->id, 'status' => 'falta'],
        ]])->assertRedirect();

        $this->actingAs($regente)->post(route('ensaios.chamada', $ensaio), ['presencas' => [
            ['coralista_id' => $ana->id, 'status' => 'presente'],
            ['coralista_id' => $bia->id, 'status' => 'atraso'],
        ]])->assertRedirect();

        $this->assertSame(2, Atividade::where('alvo_tipo', 'ensaio')->where('acao', AcaoAtividade::Alterou)->count());
        $log = $this->ultima();
        $this->assertSame('Chamada', $log->detalhes['contexto']);
        $this->assertSame(['Bia' => 'Falta'], $log->antes);
        $this->assertSame(['Bia' => 'Atraso'], $log->depois);
    }

    public function test_setlist_e_ocasioes_entram_no_log_do_registro(): void
    {
        $regente = User::factory()->create(['perfil' => Perfil::Regente]);
        $evento = Evento::factory()->create();
        $obra = Obra::factory()->create(['titulo' => 'Aleluia']);

        $this->actingAs($regente)->put(route('eventos.setlist', $evento), [
            'itens' => [['obra_id' => $obra->id, 'observacao' => 'só o refrão']],
        ])->assertRedirect();

        $log = $this->ultima();
        $this->assertSame('Setlist', $log->detalhes['contexto']);
        $this->assertSame(['1. Aleluia (só o refrão)'], $log->depois['Setlist']);
    }

    public function test_exportacao_visualizacao_e_whatsapp_sao_registrados(): void
    {
        $secretaria = User::factory()->create(['perfil' => Perfil::Secretaria]);
        $coralista = Coralista::factory()->create(['consentimento_em' => now()]);

        $this->actingAs($secretaria)->get(route('coralistas.exportar'))->assertOk();
        $exportou = $this->ultima(AcaoAtividade::Exportou);
        $this->assertSame('CSV', $exportou->detalhes['Formato']);
        $this->assertSame('Lista de coralistas', $exportou->detalhes['O quê']);

        $this->actingAs($secretaria)->get(route('coralistas.show', $coralista))->assertOk();
        $this->assertSame($coralista->id, $this->ultima(AcaoAtividade::Visualizou)->alvo_id);

        $this->actingAs($secretaria)->get(route('coralistas.dados', $coralista))->assertOk();
        $this->assertSame('Dados pessoais (LGPD)', $this->ultima(AcaoAtividade::Exportou)->detalhes['O quê']);

        $this->actingAs($secretaria)->post(route('whatsapp.conversas.store'), [
            'coralista_id' => $coralista->id,
            'texto' => 'Olá!',
        ])->assertRedirect();
        $this->assertSame('Olá!', $this->ultima(AcaoAtividade::EnviouWhatsapp)->detalhes['Texto']);
    }

    public function test_so_o_administrador_ve_o_log(): void
    {
        foreach ([Perfil::Regente, Perfil::Secretaria] as $perfil) {
            $this->actingAs(User::factory()->create(['perfil' => $perfil]))
                ->get(route('atividades.index'))
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('atividades.index'))
            ->assertOk();
    }

    public function test_tela_mostra_campos_legiveis_e_filtra_pelo_registro(): void
    {
        $admin = User::factory()->admin()->create();
        [$s, $t] = Naipe::factory()->count(2)->sequence(['nome' => 'Soprano'], ['nome' => 'Tenor'])->create();
        $coralista = Coralista::factory()->create(['nome' => 'Maria', 'naipe_id' => $s->id]);
        $outro = Coralista::factory()->create();
        $this->actingAs($admin);
        $coralista->forceFill(['naipe_id' => $t->id, 'situacao' => SituacaoCoralista::Afastado])->save();
        $outro->update(['nome' => 'Outro nome']);

        $this->get(route('atividades.index', ['tipo' => 'coralista', 'alvo' => $coralista->id, 'acao' => 'alterou']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('atividades/index')
                ->has('atividades.data', 1)
                ->where('atividades.data.0.alvo', 'Maria')
                ->where('atividades.data.0.tipo', 'Coralista')
                ->where('atividades.data.0.mudancas', [
                    ['campo' => 'Naipe', 'antes' => 'Soprano', 'depois' => 'Tenor'],
                    ['campo' => 'Situação', 'antes' => 'Ativo', 'depois' => 'Afastado'],
                ])
                ->where('atividades.data.0.link', route('coralistas.show', $coralista)));
    }

    public function test_exporta_o_log_em_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        Obra::factory()->create(['titulo' => 'Glória']);

        $csv = $this->get(route('atividades.exportar'))->assertOk()->streamedContent();

        $this->assertStringContainsString('Cadastrou;Obra;Glória', $csv);
        $this->assertStringContainsString('Título;;Glória', $csv);
    }

    public function test_itens_por_pagina_ficam_guardados_na_sessao(): void
    {
        $admin = User::factory()->admin()->create();
        Coralista::factory()->count(12)->create();

        $this->actingAs($admin)->get(route('coralistas.index', ['por_pagina' => 10]))
            ->assertInertia(fn (Assert $page) => $page->where('coralistas.per_page', 10)->has('coralistas.data', 10));

        // Outra lista, sem o parâmetro: usa a escolha guardada.
        $this->actingAs($admin)->get(route('usuarios.index'))
            ->assertInertia(fn (Assert $page) => $page->where('usuarios.per_page', 10));

        // Valor fora das opções é ignorado.
        $this->actingAs($admin)->get(route('coralistas.index', ['por_pagina' => 7]))
            ->assertInertia(fn (Assert $page) => $page->where('coralistas.per_page', 10));
    }
}
