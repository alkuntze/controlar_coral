<?php

namespace Tests\Feature;

use App\Models\Coralista;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Dispositivos e último acesso no cadastro do usuário e na ficha do coralista (só o administrador geral). */
class AcessosDoUsuarioTest extends TestCase
{
    use RefreshDatabase;

    private const CELULAR = 'Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36';

    private const CELULAR_ATUALIZADO = 'Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';

    private const COMPUTADOR = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0';

    private function entrar(User $user, string $agente): void
    {
        $this->withHeader('User-Agent', $agente)
            ->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/logout');
    }

    public function test_log_grava_o_dispositivo(): void
    {
        $pessoa = User::factory()->create();
        $this->entrar($pessoa, self::CELULAR);

        $this->actingAs(User::factory()->admin()->create(['master' => true]))
            ->get(route('atividades.index', ['escopo' => 'plataforma']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('atividades.data', fn ($linhas) => collect($linhas)->pluck('dispositivo')->contains('Celular · Android 14 · Chrome 130')));
    }

    public function test_administrador_geral_ve_os_dispositivos_no_usuario_e_no_coralista(): void
    {
        $coralista = Coralista::factory()->create();
        $pessoa = User::factory()->create();
        $this->vinculo($pessoa)->update(['coralista_id' => $coralista->id]);

        $this->entrar($pessoa, self::CELULAR);
        $this->entrar($pessoa, self::CELULAR_ATUALIZADO);
        $this->entrar($pessoa, self::COMPUTADOR);

        $master = User::factory()->admin()->create(['master' => true]);
        $confere = fn (Assert $page) => $page
            ->has('acessos.dispositivos', 2)
            ->where('acessos.dispositivos.0.dispositivo', 'Computador · Windows · Edge 131')
            // O celular só trocou a versão do Chrome: continua um aparelho, com os dois logins.
            ->where('acessos.dispositivos.1.dispositivo', 'Celular · Android 14 · Chrome 131')
            ->where('acessos.dispositivos.1.vezes', 2)
            ->whereNot('acessos.ultimo', null);

        $this->actingAs($master)->get(route('usuarios.edit', $pessoa))->assertInertia($confere);
        $this->actingAs($master)->get(route('coralistas.show', $coralista))->assertInertia($confere);
    }

    public function test_administrador_do_coral_nao_recebe_os_acessos(): void
    {
        $coralista = Coralista::factory()->create();
        $pessoa = User::factory()->create();
        $this->vinculo($pessoa)->update(['coralista_id' => $coralista->id]);
        $this->entrar($pessoa, self::CELULAR);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('usuarios.edit', $pessoa))
            ->assertInertia(fn (Assert $page) => $page->where('acessos', null));
        $this->actingAs($admin)->get(route('coralistas.show', $coralista))
            ->assertInertia(fn (Assert $page) => $page->where('acessos', null));
    }

    public function test_conta_que_nunca_entrou(): void
    {
        $pessoa = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create(['master' => true]))
            ->get(route('usuarios.edit', $pessoa))
            ->assertInertia(fn (Assert $page) => $page->where('acessos.ultimo', null)->has('acessos.dispositivos', 0));
    }
}
