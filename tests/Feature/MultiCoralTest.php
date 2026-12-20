<?php

namespace Tests\Feature;

use App\Http\Middleware\DefinirCoral;
use App\Jobs\EnviarAvisoPorEmail;
use App\Mail\AvisoMail;
use App\Models\Aviso;
use App\Models\Coral;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\User;
use App\Models\Vinculo;
use App\Support\CoralAtual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route as Rotas;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Isolamento entre corais, troca de coral e área do administrador geral. */
class MultiCoralTest extends TestCase
{
    use RefreshDatabase;

    /** Um registro de cada tipo no outro coral. */
    private function dadosDoOutroCoral(): array
    {
        return $this->noOutroCoral(function () {
            $coralista = Coralista::factory()->create(['nome' => 'Fulana de Fora']);

            return [
                'naipe' => $coralista->naipe,
                'coralista' => $coralista,
                'ensaio' => Ensaio::factory()->create(),
                'obra' => Obra::factory()->create(['titulo' => 'Obra de Fora']),
                'evento' => Evento::factory()->create(['titulo' => 'Evento de Fora']),
                'aviso' => Aviso::factory()->create(['titulo' => 'Aviso de Fora']),
                'grupo' => GrupoWhatsapp::factory()->create(),
            ];
        });
    }

    public function test_registros_de_outro_coral_dao_404(): void
    {
        $fora = $this->dadosDoOutroCoral();
        $admin = User::factory()->admin()->create();

        $rotas = [
            route('coralistas.show', $fora['coralista']),
            route('coralistas.edit', $fora['coralista']),
            route('ensaios.show', $fora['ensaio']),
            route('ensaios.edit', $fora['ensaio']),
            route('obras.show', $fora['obra']),
            route('obras.edit', $fora['obra']),
            route('eventos.show', $fora['evento']),
            route('eventos.edit', $fora['evento']),
            route('eventos.escala.edit', $fora['evento']),
            route('eventos.palco.show', $fora['evento']),
            route('avisos.show', $fora['aviso']),
            route('avisos.edit', $fora['aviso']),
            route('whatsapp.grupos.edit', $fora['grupo']),
        ];

        foreach ($rotas as $url) {
            $this->actingAs($admin)->get($url)->assertNotFound();
        }

        $this->actingAs($admin)->delete(route('obras.destroy', $fora['obra']))->assertNotFound();
        $this->actingAs($admin)->put(route('naipes.lider', $fora['naipe']), ['coralista_id' => null])->assertNotFound();
        $this->assertNotNull(Obra::withoutGlobalScopes()->find($fora['obra']->id));
    }

    public function test_listas_trazem_so_o_coral_atual(): void
    {
        $this->dadosDoOutroCoral();
        Coralista::factory()->create(['nome' => 'Maria Daqui']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('coralistas.index'))
            ->assertInertia(fn (Assert $page) => $page->has('coralistas.data', 1)->where('coralistas.data.0.nome', 'Maria Daqui'));
        $this->actingAs($admin)->get(route('obras.index'))
            ->assertInertia(fn (Assert $page) => $page->has('obras.data', 0));
        $this->actingAs($admin)->get(route('naipes.index'))
            ->assertInertia(fn (Assert $page) => $page->has('naipes', 1));
        $this->actingAs($admin)->get(route('coralistas.exportar'))
            ->assertOk()
            ->assertDontSee('Fulana de Fora');
    }

    public function test_id_de_outro_coral_e_recusado_na_validacao(): void
    {
        $fora = $this->dadosDoOutroCoral();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('coralistas.store'), [
                'nome' => 'Nova', 'telefone' => '(49) 99904-2632', 'data_entrada' => '2026-12-02',
                'naipe_id' => $fora['naipe']->id, 'situacao' => 'ativo',
            ])
            ->assertSessionHasErrors('naipe_id');

        $this->assertSame(0, Coralista::where('nome', 'Nova')->count());
    }

    public function test_registro_novo_vai_para_o_coral_atual(): void
    {
        $naipe = Naipe::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('coralistas.store'), [
                'nome' => 'Nova', 'telefone' => '(49) 99904-2632', 'data_entrada' => '2026-12-02',
                'naipe_id' => $naipe->id, 'situacao' => 'ativo',
            ])
            ->assertRedirect();

        $this->assertSame($this->coral->id, Coralista::where('nome', 'Nova')->sole()->coral_id);
    }

    public function test_quem_esta_em_dois_corais_escolhe_e_troca(): void
    {
        $user = User::factory()->create();
        $outro = $this->noOutroCoral(function (Coral $coral) use ($user) {
            $vinculo = new Vinculo(['perfil_id' => $coral->perfilPorNome('Secretária')->id, 'ativo' => true]);
            $vinculo->forceFill(['coral_id' => $coral->id, 'user_id' => $user->id])->save();
            Coralista::factory()->create(['nome' => 'Fulana de Fora']);

            return $coral;
        });
        Coralista::factory()->create(['nome' => 'Maria Daqui']);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('corais.escolher'));
        $this->actingAs($user)->get(route('corais.escolher'))
            ->assertInertia(fn (Assert $page) => $page->has('corais', 2));

        $this->actingAs($user)->post(route('corais.entrar', $outro))->assertRedirect(route('dashboard'));
        $this->assertSame($outro->id, session(DefinirCoral::SESSAO));

        $this->actingAs($user)->get(route('coralistas.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.perfil', 'Secretária')
                ->where('coralistas.data.0.nome', 'Fulana de Fora'));

        $this->actingAs($user)->withSession([DefinirCoral::SESSAO => $this->coral->id])->get(route('coralistas.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.perfil', 'Regente')
                ->where('coralistas.data.0.nome', 'Maria Daqui'));
    }

    public function test_nao_entra_em_coral_sem_vinculo_nem_com_vinculo_inativo(): void
    {
        $user = User::factory()->create();
        $outro = $this->noOutroCoral(fn (Coral $c) => $c);

        $this->actingAs($user)->post(route('corais.entrar', $outro))->assertForbidden();
        $this->actingAs($user)->withSession([DefinirCoral::SESSAO => $outro->id])->get(route('coralistas.index'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.coral.id', $this->coral->id));

        $this->vinculo($user)->update(['ativo' => false]);
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('corais.escolher'));
    }

    public function test_coral_desativado_bloqueia_a_entrada(): void
    {
        $user = User::factory()->create();
        $this->coral->update(['ativo' => false]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('corais.escolher'));
    }

    public function test_login_recusado_para_quem_nao_tem_coral(): void
    {
        $user = User::factory()->create(['password' => 'senha-segura-1']);
        $this->vinculo($user)->delete();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'senha-segura-1'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_administrador_geral_entra_em_qualquer_coral_e_cria_coral(): void
    {
        $master = User::factory()->admin()->create(['master' => true]);
        $outro = $this->noOutroCoral(fn (Coral $c) => $c);

        $this->actingAs($master)->post(route('corais.entrar', $outro))->assertRedirect(route('dashboard'));
        $this->actingAs($master)->get(route('usuarios.index'))->assertOk();

        $this->actingAs($master)->post(route('corais.store'), [
            'nome' => 'Coral Novo', 'cidade' => 'Chapecó', 'admin_email' => 'regente@novo.local',
            'admin_nome' => 'Ana', 'admin_password' => 'senha-segura-1', 'admin_password_confirmation' => 'senha-segura-1',
        ])->assertRedirect(route('corais.index'));

        $novo = Coral::where('nome', 'Coral Novo')->sole();
        $ana = User::where('email', 'regente@novo.local')->sole();
        $this->assertTrue($ana->vinculos()->sole()->perfil->administrador);
        $this->assertSame($novo->id, $ana->vinculos()->sole()->coral_id);
        // Os 4 naipes e o "A definir".
        $this->assertSame(5, Naipe::withoutGlobalScopes()->where('coral_id', $novo->id)->count());
        $this->assertSame(6, $novo->perfis()->count());
    }

    public function test_so_o_administrador_geral_gerencia_corais(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('corais.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('corais.create'))->assertForbidden();
        $this->actingAs($admin)->put(route('corais.update', $this->coral), ['nome' => 'X'])->assertForbidden();
    }

    public function test_log_fica_separado_por_coral(): void
    {
        $admin = User::factory()->admin()->create();
        $this->noOutroCoral(fn () => Obra::factory()->create(['titulo' => 'Obra de Fora']));
        Obra::factory()->create(['titulo' => 'Obra Daqui']);

        $this->actingAs($admin)->get(route('atividades.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('atividades.data', fn ($linhas) => collect($linhas)->pluck('alvo')->contains('Obra Daqui')
                    && collect($linhas)->pluck('alvo')->doesntContain('Obra de Fora')));
    }

    public function test_link_publico_do_kit_mostra_o_coral_da_obra(): void
    {
        $arquivo = $this->noOutroCoral(function () {
            $obra = Obra::factory()->create(['titulo' => 'Ave Maria']);

            return $obra->arquivos()->create([
                'tipo' => 'partitura', 'titulo' => 'Partitura', 'path' => 'x.pdf', 'mime' => 'application/pdf', 'tamanho' => 10,
            ]);
        }, 'Coral do Kit');
        CoralAtual::limpar();

        $this->get(route('kit.show', $arquivo->token_publico))
            ->assertInertia(fn (Assert $page) => $page->where('coral', 'Coral do Kit')->where('obra.titulo', 'Ave Maria'));
    }

    public function test_frequencia_nao_mistura_presencas_de_outro_coral(): void
    {
        $this->noOutroCoral(function () {
            $coralista = Coralista::factory()->create();
            $ensaio = Ensaio::factory()->create(['data' => today()->subDay()]);
            $ensaio->presencas()->create(['coralista_id' => $coralista->id, 'naipe_id' => $coralista->naipe_id, 'status' => 'presente']);
        });
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('frequencia'))
            ->assertInertia(fn (Assert $page) => $page->where('realizados', 0)->has('porNaipe', 0)->has('porCoralista.data', 0));
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->has('presencaNaipes', 0));
    }

    public function test_email_do_aviso_roda_sem_coral_na_requisicao_e_so_para_o_coral_do_aviso(): void
    {
        Mail::fake();
        $this->noOutroCoral(fn () => Coralista::factory()->create(['email' => 'fora@x.local', 'consentimento_em' => now()]));
        Coralista::factory()->create(['email' => 'daqui@x.local', 'consentimento_em' => now()]);
        $aviso = Aviso::factory()->create(['para_todos' => true]);

        CoralAtual::limpar();
        (new EnviarAvisoPorEmail($aviso))->handle();

        Mail::assertSent(AvisoMail::class, 1);
        Mail::assertSent(AvisoMail::class, fn (AvisoMail $m) => $m->hasTo('daqui@x.local'));
        $this->assertNull(CoralAtual::id());
    }

    public function test_pagina_com_registro_na_url_abre(): void
    {
        $admin = User::factory()->admin()->create();
        $evento = Evento::factory()->create();

        $this->actingAs($admin)->get(route('eventos.show', $evento))->assertOk();
        $this->actingAs($admin)->get(route('eventos.edit', $evento))->assertOk();
    }

    public function test_pagina_aberta_no_coral_anterior_recarrega_depois_da_troca(): void
    {
        $master = User::factory()->admin()->create(['master' => true]);
        $outro = $this->noOutroCoral(fn (Coral $c) => $c);

        $versaoAntes = $this->actingAs($master)->get(route('eventos.index'))->viewData('page')['version'];
        $this->actingAs($master)->post(route('corais.entrar', $outro));

        // Navegação do Inertia vinda da página do coral anterior: o servidor manda recarregar (409).
        $this->actingAs($master)
            ->get(route('eventos.index'), ['X-Inertia' => 'true', 'X-Inertia-Version' => $versaoAntes])
            ->assertStatus(409);

        $versaoDepois = $this->actingAs($master)->get(route('eventos.index'))->viewData('page')['version'];
        $this->assertNotSame($versaoAntes, $versaoDepois);
        $this->actingAs($master)
            ->get(route('eventos.index'), ['X-Inertia' => 'true', 'X-Inertia-Version' => $versaoDepois])
            ->assertOk();
    }

    /** Toda rota da aplicação com login passa pelo middleware do coral. */
    public function test_nenhuma_rota_fica_fora_do_middleware_coral(): void
    {
        $semCoral = collect(Rotas::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => str_starts_with($r->getActionName(), 'App\\Http\\Controllers\\'))
            ->filter(fn (Route $r) => in_array('auth', $r->gatherMiddleware(), true))
            ->reject(fn (Route $r) => collect($r->gatherMiddleware())->contains(fn ($m) => $m === 'coral'))
            ->map(fn (Route $r) => $r->getName() ?? $r->uri())
            ->reject(fn (string $nome) => str_starts_with($nome, 'corais.') || str_starts_with($nome, 'settings')
                || in_array($nome, ['profile.edit', 'profile.update', 'user-password.update', 'appearance.edit', 'security.edit'], true))
            ->values();

        $this->assertSame([], $semCoral->all(), 'Rotas sem o middleware coral: '.$semCoral->join(', '));
    }
}
