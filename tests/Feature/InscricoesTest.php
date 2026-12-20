<?php

namespace Tests\Feature;

use App\Enums\SituacaoCoralista;
use App\Enums\SituacaoInscricao;
use App\Models\Atividade;
use App\Models\Coral;
use App\Models\Coralista;
use App\Models\GrupoWhatsapp;
use App\Models\Inscricao;
use App\Models\InscricaoPagina;
use App\Models\InscricaoPeriodo;
use App\Models\Naipe;
use App\Models\User;
use App\Support\Inscricao\AntiRobo;
use App\Support\Vcard;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InscricoesTest extends TestCase
{
    use RefreshDatabase;

    private function periodo(int $ano = 2027, int $abre = -7, int $encerra = 30): InscricaoPeriodo
    {
        return InscricaoPeriodo::create(['ano' => $ano, 'abre_em' => today()->addDays($abre), 'encerra_em' => today()->addDays($encerra)]);
    }

    /** Envia o formulário público como uma pessoa faria (alguns segundos depois de abrir a página). */
    private function enviar(array $dados = [], ?Coral $coral = null): TestResponse
    {
        $marca = AntiRobo::marca();
        $this->travel(20)->seconds();

        return $this->post(route('inscricao.store', ['slug' => ($coral ?? $this->coral)->slug]), [
            'nome' => 'Maria da Silva',
            'telefone' => '(49) 99904-2632',
            'email' => 'maria@exemplo.com',
            'data_nascimento' => '1990-05-20',
            'consentimento' => '1',
            AntiRobo::INICIO => $marca,
            ...$dados,
        ]);
    }

    private function usuario(string $perfil): User
    {
        return User::factory()->comPerfil($perfil)->create();
    }

    public function test_interessado_se_inscreve_sem_login(): void
    {
        $this->periodo();
        $url = route('inscricao.show', ['slug' => 'coral-de-teste']);

        $this->get($url)->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertInertia(fn (Assert $p) => $p->component('inscricao/form')->where('periodo.ano', 2027)->where('versao', null));

        $this->enviar()->assertRedirect(route('inscricao.enviada', ['slug' => 'coral-de-teste']));

        $i = Inscricao::sole();
        $this->assertSame('5549999042632', $i->telefone);
        $this->assertSame(SituacaoInscricao::Nova, $i->situacao);
        $this->assertSame(Inscricao::VERSAO_TERMO, $i->consentimento_versao);
        $this->assertSame($this->coral->id, $i->coral_id);

        // O log registra que chegou, sem nome nem contato.
        $log = Atividade::where('alvo_tipo', 'inscricao')->sole();
        $this->assertStringNotContainsString('Maria', json_encode($log->toArray()));
        $this->assertStringNotContainsString('99904', json_encode($log->toArray()));
    }

    public function test_so_uma_inscricao_por_whatsapp_ou_email_e_a_resposta_nao_revela(): void
    {
        $this->periodo();
        $destino = $this->enviar()->headers->get('Location');

        // Mesmo telefone com outra máscara; mesmo e-mail em maiúsculas.
        $this->assertSame($destino, $this->enviar(['telefone' => '+55 49 99904 2632', 'email' => 'outra@exemplo.com'])->headers->get('Location'));
        $this->assertSame($destino, $this->enviar(['telefone' => '(49) 98888-7777', 'email' => ' MARIA@Exemplo.com '])->headers->get('Location'));

        $this->assertSame(1, Inscricao::count());
        $this->assertSame('Maria da Silva', Inscricao::sole()->nome);
    }

    public function test_indice_unico_segura_envio_simultaneo(): void
    {
        $i = Inscricao::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        Inscricao::factory()->create(['telefone' => $i->telefone]);
    }

    public function test_mesmo_contato_vale_em_outro_ano_e_em_outro_coral(): void
    {
        $antigo = $this->periodo(2026, -400, -300);
        Inscricao::factory()->create(['periodo_id' => $antigo->id, 'telefone' => '5549999042632', 'email' => 'maria@exemplo.com']);
        $this->periodo();
        $this->enviar();
        $this->assertSame(2, Inscricao::count());

        $outro = $this->noOutroCoral(function (Coral $c) {
            $this->periodo();

            return $c;
        });
        $this->enviar(coral: $outro);
        $this->assertSame(2, Inscricao::count());
        $this->assertSame(3, DB::table('inscricoes')->count());
    }

    public function test_periodo_fechado_coral_inativo_e_endereco_inexistente(): void
    {
        $url = route('inscricao.show', ['slug' => $this->coral->slug]);
        $this->get($url)->assertInertia(fn (Assert $p) => $p->component('inscricao/fechada')->where('abre_em', null));

        $periodo = $this->periodo(abre: 5);
        $this->get($url)->assertInertia(fn (Assert $p) => $p->component('inscricao/fechada')->where('abre_em', today()->addDays(5)->toDateString()));
        $this->enviar();
        $this->assertSame(0, Inscricao::count());

        // O último dia conta inteiro.
        $periodo->update(['abre_em' => today()->subDay(), 'encerra_em' => today()]);
        $this->get($url)->assertInertia(fn (Assert $p) => $p->component('inscricao/form'));

        $this->coral->update(['ativo' => false]);
        $this->get($url)->assertNotFound();
        $this->get(route('inscricao.show', ['slug' => 'nao-existe']))->assertNotFound();
    }

    public function test_menor_de_idade_precisa_do_responsavel(): void
    {
        $this->periodo();
        $menor = ['data_nascimento' => today()->subYears(15)->toDateString()];

        $this->enviar($menor)->assertSessionHasErrors(['responsavel_nome', 'responsavel_telefone']);
        $this->enviar([...$menor, 'responsavel_nome' => 'José da Silva', 'responsavel_telefone' => '49988887777'])->assertSessionHasNoErrors();

        $i = Inscricao::sole();
        $this->assertTrue($i->menor());
        $this->assertSame('5549988887777', $i->telefoneContato());

        // Adulto não guarda responsável, mesmo que o navegador mande.
        $this->enviar(['telefone' => '49977776666', 'email' => 'ana@exemplo.com', 'responsavel_nome' => 'Alguém Qualquer', 'responsavel_telefone' => '49988887777']);
        $this->assertNull(Inscricao::where('email', 'ana@exemplo.com')->sole()->responsavel_nome);
    }

    public function test_recusa_dados_invalidos_e_ignora_campos_extras(): void
    {
        $this->periodo();

        $this->enviar(['nome' => 'Maria', 'telefone' => '123', 'email' => 'x', 'data_nascimento' => '2990-02-31', 'consentimento' => null])
            ->assertSessionHasErrors(['nome', 'telefone', 'email', 'data_nascimento', 'consentimento']);
        $this->enviar(['nome' => ['a'], 'telefone' => ['b'], 'email' => ['c'], 'data_nascimento' => ['d']])
            ->assertSessionHasErrors(['nome', 'telefone', 'email', 'data_nascimento']);

        $this->enviar(['situacao' => 'aprovada', 'coral_id' => 999, 'anotacoes' => 'x', 'coralista_id' => 1]);
        $i = Inscricao::sole();
        $this->assertSame(SituacaoInscricao::Nova, $i->situacao);
        $this->assertNull($i->anotacoes);
        $this->assertNull($i->coralista_id);
    }

    public function test_robo_ve_a_confirmacao_mas_nada_e_gravado(): void
    {
        $this->periodo();
        $enviada = route('inscricao.enviada', ['slug' => $this->coral->slug]);

        $this->enviar([AntiRobo::ISCA => 'compre agora'])->assertRedirect($enviada);
        $this->enviar([AntiRobo::INICIO => 'inventado'])->assertRedirect($enviada);
        $this->enviar([AntiRobo::INICIO => null])->assertRedirect($enviada);
        // Preenchido rápido demais.
        $this->enviar([AntiRobo::INICIO => $this->marcaDaqui(19)])->assertRedirect($enviada);

        $this->assertSame(0, Inscricao::count());
    }

    private function marcaDaqui(int $segundos): string
    {
        $this->travel($segundos)->seconds();
        $marca = AntiRobo::marca();
        $this->travelBack();

        return $marca;
    }

    public function test_limite_de_envios_por_ip(): void
    {
        $this->periodo();
        $marca = AntiRobo::marca();
        $this->travel(20)->seconds();
        $enviar = fn (int $n) => $this->post(route('inscricao.store', ['slug' => $this->coral->slug]), [
            'nome' => 'Pessoa Teste', 'telefone' => '499999000'.str_pad((string) $n, 2, '0', STR_PAD_LEFT), 'email' => "p{$n}@exemplo.com",
            'data_nascimento' => '1990-05-20', 'consentimento' => '1', AntiRobo::INICIO => $marca,
        ]);

        foreach (range(1, 10) as $n) {
            $enviar($n);
        }

        $enviar(11)->assertSessionHas('erro');
        $this->assertSame(10, Inscricao::count());
    }

    public function test_lista_de_corais_abertos(): void
    {
        $this->get(route('inscricao.index'))->assertInertia(fn (Assert $p) => $p->component('inscricao/index')->has('corais', 0));

        $this->periodo();
        $this->get(route('inscricao.index'))->assertRedirect($this->coral->urlInscricao());

        $this->noOutroCoral(fn () => $this->periodo());
        $this->get(route('inscricao.index'))->assertInertia(fn (Assert $p) => $p->has('corais', 2));
    }

    public function test_dominio_de_inscricao_so_responde_a_inscricao(): void
    {
        $_ENV['INSCRICAO_DOMINIO'] = $_SERVER['INSCRICAO_DOMINIO'] = 'coral-inscricao.exemplo.com';

        try {
            $this->refreshApplication();
            $this->artisan('migrate');
            $coral = Coral::create(['nome' => 'Adventus']);
            // A porta, se houver, é a do APP_URL local.
            $this->assertMatchesRegularExpression('#^http://coral-inscricao\.exemplo\.com(:\d+)?/adventus$#', $coral->urlInscricao());

            $publico = 'http://coral-inscricao.exemplo.com';
            $this->get("{$publico}/adventus")->assertOk();
            $this->get("{$publico}/")->assertOk();
            $this->get("{$publico}/up")->assertOk();

            foreach (['login', 'dashboard', 'forgot-password', 'k/abc', 'coralistas', 'inscricoes', 'settings/profile'] as $rota) {
                $this->get("{$publico}/{$rota}")->assertNotFound();
            }
            $this->post("{$publico}/login", ['email' => 'a@a.com', 'password' => 'x'])->assertNotFound();

            // No endereço do sistema nada muda, e a inscrição não responde por ele.
            $this->get('http://localhost/login')->assertOk();
            $this->get('http://localhost/adventus')->assertNotFound();
        } finally {
            unset($_ENV['INSCRICAO_DOMINIO'], $_SERVER['INSCRICAO_DOMINIO']);
        }
    }

    public function test_quem_acessa_as_inscricoes(): void
    {
        $i = Inscricao::factory()->create();

        foreach (['Administrador', 'Regente', 'Diretor', 'Secretária'] as $perfil) {
            $user = $this->usuario($perfil);
            foreach (['inscricoes.index', 'inscricoes.novos.index', 'inscricoes.divulgacao', 'inscricoes.pagina.edit', 'inscricoes.periodos.create', 'testes-voz.index'] as $rota) {
                $this->actingAs($user)->get(route($rota))->assertOk();
            }
            $this->actingAs($user)->get(route('inscricoes.show', $i))->assertOk();
        }

        foreach (['Chefe de naipe', 'Pastor'] as $perfil) {
            $user = $this->usuario($perfil);
            foreach (['inscricoes.index', 'inscricoes.novos.index', 'inscricoes.divulgacao', 'inscricoes.pagina.edit', 'inscricoes.exportar', 'inscricoes.novos.contatos', 'testes-voz.index'] as $rota) {
                $this->actingAs($user)->get(route($rota))->assertForbidden();
            }
            $this->actingAs($user)->get(route('inscricoes.show', $i))->assertForbidden();
            $this->actingAs($user)->post(route('inscricoes.aprovar.store', $i), ['data_entrada' => '2027-02-01'])->assertForbidden();
        }
    }

    public function test_inscricao_de_outro_coral_nao_aparece(): void
    {
        $alheia = $this->noOutroCoral(fn () => Inscricao::factory()->create());
        $user = $this->usuario('Regente');

        $this->actingAs($user)->get(route('inscricoes.show', $alheia->id))->assertNotFound();
        $this->actingAs($user)->delete(route('inscricoes.destroy', $alheia->id))->assertNotFound();
        $this->actingAs($user)->get(route('inscricoes.index'))->assertInertia(fn (Assert $p) => $p->has('inscricoes.data', 0));
        $this->actingAs($user)->post(route('inscricoes.novos.marcar'), ['ids' => [$alheia->id], 'no_grupo' => true])->assertSessionHasErrors('ids.0');
    }

    public function test_aprovar_cria_um_so_coralista_em_a_definir(): void
    {
        $i = Inscricao::factory()->create(['nome' => 'Ana Souza', 'data_nascimento' => today()->subYears(16), 'responsavel_nome' => 'Rute Souza', 'responsavel_telefone' => '5549988887777']);
        $user = $this->usuario('Secretária');

        $this->actingAs($user)->get(route('inscricoes.aprovar', $i))->assertOk();
        $this->actingAs($user)->post(route('inscricoes.aprovar.store', $i), ['data_entrada' => '2027-02-01'])->assertSessionHas('sucesso');
        $this->actingAs($user)->post(route('inscricoes.aprovar.store', $i), ['data_entrada' => '2027-02-01']);

        $c = Coralista::sole();
        $this->assertTrue($c->naipe->provisorio);
        $this->assertSame('2027-02-01', $c->data_entrada->toDateString());
        $this->assertSame($i->consentimento_versao, $c->consentimento_versao);
        $this->assertStringContainsString('Rute Souza', $c->observacoes);
        $this->assertSame(1, $c->historicoNaipes()->count());
        $this->assertSame($c->id, $i->refresh()->coralista_id);
        $this->assertSame(SituacaoInscricao::Aprovada, $i->situacao);

        // Aprovada não volta atrás pela mudança de situação, nem se aprova por ela.
        $this->actingAs($user)->put(route('inscricoes.update', $i), ['situacao' => 'nova', 'anotacoes' => 'ok']);
        $this->assertSame(SituacaoInscricao::Aprovada, $i->refresh()->situacao);
        $nova = Inscricao::factory()->create();
        $this->actingAs($user)->put(route('inscricoes.update', $nova), ['situacao' => 'aprovada'])->assertSessionHasErrors('situacao');
    }

    public function test_avisa_quando_ja_e_coralista(): void
    {
        $c = Coralista::factory()->create(['email' => 'Maria@Exemplo.com']);
        $i = Inscricao::factory()->create(['email' => 'maria@exemplo.com']);

        $this->actingAs($this->usuario('Diretor'))->get(route('inscricoes.show', $i))
            ->assertInertia(fn (Assert $p) => $p->where('existente.id', $c->id));
    }

    public function test_excluir_e_anonimizar_apagam_a_inscricao_sem_deixar_dados_no_log(): void
    {
        $user = $this->usuario('Administrador');
        $i = Inscricao::factory()->create(['nome' => 'Fulana Detal']);
        $this->actingAs($user)->delete(route('inscricoes.destroy', $i))->assertSessionHas('sucesso');
        $this->assertSame(0, Inscricao::count());

        $i = Inscricao::factory()->create(['nome' => 'Fulana Detal']);
        $this->actingAs($user)->post(route('inscricoes.aprovar.store', $i), ['data_entrada' => '2027-02-01']);
        $this->actingAs($user)->get(route('coralistas.dados', Coralista::sole()))->assertJsonPath('inscricao.0.nome', 'Fulana Detal');
        Coralista::sole()->anonimizar($user);
        $this->assertSame(0, Inscricao::count());
        $this->assertStringNotContainsString('Fulana', Atividade::where('alvo_tipo', 'inscricao')->get()->toJson());
    }

    public function test_apagar_nao_aprovadas_so_depois_do_periodo(): void
    {
        $user = $this->usuario('Regente');
        $periodo = $this->periodo();
        Inscricao::factory()->create();
        Inscricao::factory()->create(['situacao' => SituacaoInscricao::Aprovada]);

        $this->actingAs($user)->post(route('inscricoes.periodos.limpar', $periodo))->assertSessionHas('erro');
        $periodo->update(['encerra_em' => today()->subDay()]);
        $this->actingAs($user)->post(route('inscricoes.periodos.limpar', $periodo))->assertSessionHas('sucesso');
        $this->assertSame(SituacaoInscricao::Aprovada, Inscricao::sole()->situacao);
    }

    public function test_periodo_um_por_ano(): void
    {
        $user = $this->usuario('Diretor');
        $dados = ['ano' => 2027, 'abre_em' => '2026-12-20', 'encerra_em' => '2027-02-28'];

        $this->actingAs($user)->post(route('inscricoes.periodos.store'), $dados)->assertRedirect(route('inscricoes.index'));
        $this->actingAs($user)->post(route('inscricoes.periodos.store'), $dados)->assertSessionHasErrors('ano');
        $this->actingAs($user)->post(route('inscricoes.periodos.store'), [...$dados, 'ano' => 2028, 'encerra_em' => '2026-12-01'])->assertSessionHasErrors('encerra_em');
    }

    public function test_pagina_guarda_so_imagem_limpa(): void
    {
        Storage::fake('local');
        $user = $this->usuario('Regente');
        $base = ['cor' => '#7A1F3D', 'foco' => 'centro', 'chamada' => '<b>Venha</b>'];

        // PNG com lixo escondido no fim.
        $gd = imagecreatetruecolor(900, 300);
        ob_start();
        imagepng($gd);
        $png = ob_get_clean().'<?php echo "escondido"; ?>';
        $this->actingAs($user)->post(route('inscricoes.pagina.update'), [...$base, 'logo' => UploadedFile::fake()->createWithContent('logo.png', $png)])
            ->assertSessionHas('sucesso');

        $pagina = InscricaoPagina::sole();
        $guardado = Storage::disk('local')->get($pagina->logo_path);
        $this->assertStringNotContainsString('escondido', $guardado);
        $this->assertSame(600, getimagesizefromstring($guardado)[0]);
        $this->assertSame('#7a1f3d', $pagina->cor);

        foreach ([
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;'),
        ] as $ruim) {
            $this->actingAs($user)->post(route('inscricoes.pagina.update'), [...$base, 'logo' => $ruim])->assertSessionHasErrors('logo');
        }
        $this->actingAs($user)->post(route('inscricoes.pagina.update'), [...$base, 'cor' => 'red;}'])->assertSessionHasErrors('cor');

        // A imagem pública é a do coral do endereço; o outro coral não a tem.
        $this->periodo();
        $url = $pagina->paraTela(fn ($i, $v) => route('inscricao.imagem', ['slug' => $this->coral->slug, 'imagem' => $i, 'versao' => $v]))['logo'];
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $outro = $this->noOutroCoral(fn (Coral $c) => $c);
        $this->get(str_replace($this->coral->slug, $outro->slug, $url))->assertNotFound();

        // Prévia do link: tags no HTML, com o texto escapado.
        $html = $this->get($this->coral->urlInscricao())->assertOk()->getContent();
        $this->assertStringContainsString('<meta property="og:title" content="Inscrições 2027 – Coral de Teste">', $html);
        $this->assertStringContainsString('og:image', $html);
        $this->assertStringNotContainsString('<b>Venha</b>', $html);

        // Trocar ou tirar a imagem apaga o arquivo antigo.
        $this->actingAs($user)->post(route('inscricoes.pagina.update'), [...$base, 'remover_logo' => '1']);
        $this->assertNull($pagina->refresh()->logo_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_novos_no_grupo_do_whatsapp(): void
    {
        $user = $this->usuario('Secretária');
        $link = 'https://chat.whatsapp.com/AbCdEfGhIjKl';
        GrupoWhatsapp::create(['nome' => 'Coral', 'link_convite' => $link, 'ativo' => true]);
        Inscricao::factory()->create(['nome' => 'Não Aprovada']);
        $ids = [];

        foreach (['João Conceição; Júnior', 'Bia Menor', 'Saiu Depois'] as $n => $nome) {
            $i = Inscricao::factory()->create(['nome' => $nome, 'telefone' => "554999900000{$n}",
                ...($n === 1 ? ['data_nascimento' => today()->subYears(12), 'responsavel_nome' => 'Mãe da Bia', 'responsavel_telefone' => '5549977776666'] : [])]);
            $this->actingAs($user)->post(route('inscricoes.aprovar.store', $i), ['data_entrada' => today()->toDateString()]);
            $ids[$nome] = $i->id;
        }
        Coralista::where('nome', 'Saiu Depois')->sole()->mudarSituacao(SituacaoCoralista::Desligado, today());

        $this->actingAs($user)->get(route('inscricoes.novos.index'))->assertInertia(fn (Assert $p) => $p
            ->has('novos', 2)
            ->where('novos.0.nome', 'Bia Menor')->where('novos.0.contato', '5549977776666')
            ->where('novos.1.contato', '5549999000000'));

        $vcf = $this->actingAs($user)->get(route('inscricoes.novos.contatos'))->assertOk()->getContent();
        $this->assertSame(2, substr_count($vcf, 'BEGIN:VCARD'));
        $this->assertStringContainsString('FN:João Conceição\; Júnior - Coral 2027', $vcf);
        $this->assertStringContainsString('TEL;TYPE=CELL:+5549999000000', $vcf);
        $this->actingAs($user)->get(route('inscricoes.novos.exportar'))->assertOk();
        $this->actingAs($user)->get(route('inscricoes.novos.imprimir'))->assertOk()->assertSee('Bia Menor');

        $this->actingAs($user)->post(route('inscricoes.novos.marcar'), ['ids' => array_values($ids), 'no_grupo' => true]);
        $this->assertSame($user->id, Inscricao::find($ids['Bia Menor'])->no_grupo_por);
        $this->actingAs($user)->get(route('inscricoes.novos.contatos'))->assertSessionHas('erro');
        $this->actingAs($user)->post(route('inscricoes.novos.marcar'), ['ids' => [$ids['Bia Menor']], 'no_grupo' => false]);
        $this->assertNull(Inscricao::find($ids['Bia Menor'])->no_grupo_em);

        // O convite nunca sai nas páginas públicas.
        auth()->logout();
        foreach (['show', 'enviada'] as $tela) {
            $this->assertStringNotContainsString('chat.whatsapp', $this->get(route("inscricao.{$tela}", ['slug' => $this->coral->slug]))->getContent());
        }
    }

    public function test_vcard_dobra_linha_longa_sem_cortar_acento(): void
    {
        $vcf = Vcard::gerar([['nome' => str_repeat('São João ', 20), 'telefone' => '5549999000000']]);

        foreach (explode("\r\n", $vcf) as $linha) {
            $this->assertLessThanOrEqual(75, strlen($linha));
            $this->assertTrue(mb_check_encoding($linha, 'UTF-8'));
        }
    }

    public function test_divulgacao_aponta_para_o_link_do_coral(): void
    {
        $this->actingAs($this->usuario('Diretor'))->get(route('inscricoes.divulgacao'))->assertInertia(fn (Assert $p) => $p
            ->where('link', $this->coral->urlInscricao())
            ->where('definitivo', false)
            ->where('matriz', fn ($m) => count($m) === strlen($m[0]) && str_starts_with($m[0], '1111111')));
        $this->assertStringNotContainsString('2027', $this->coral->urlInscricao());
    }

    public function test_endereco_do_coral(): void
    {
        $geral = User::factory()->admin()->create(['master' => true]);
        $dados = ['nome' => 'Coral de Teste', 'ativo' => '1'];
        $salvar = fn (string $slug) => $this->actingAs($geral)->put(route('corais.update', $this->coral), [...$dados, 'slug' => $slug]);

        $salvar('adventus')->assertSessionHas('sucesso');
        $this->assertSame('adventus', $this->coral->refresh()->slug);
        $salvar('login')->assertSessionHasErrors('slug');
        $salvar('Com Espaço')->assertSessionHasErrors('slug');
        $this->noOutroCoral(fn () => null);
        $salvar('outro-coral')->assertSessionHasErrors('slug');
        $this->assertSame('outro-coral-2', Coral::gerarSlug('Outro Coral'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('m:127.0.0.1');
        Naipe::aDefinir();
    }
}
