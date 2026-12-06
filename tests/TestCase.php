<?php

namespace Tests;

use App\Models\Coral;
use App\Models\PerfilAcesso;
use App\Models\User;
use App\Models\Vinculo;
use App\Support\CoralAtual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /** Coral em que os testes rodam (criado com os perfis padrão, sem naipes nem ocasiões). */
    protected ?Coral $coral = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (isset(class_uses_recursive(static::class)[RefreshDatabase::class])) {
            $this->coral = Coral::create(['nome' => 'Coral de Teste']);
            $this->coral->criarPerfisPadrao();
            CoralAtual::definir($this->coral);
        }
    }

    /**
     * Cada requisição começa sem coral, como em produção: quem define é o middleware "coral".
     * Depois dela, o coral de teste volta a valer para as factories e asserções.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $antes = [CoralAtual::coral(), CoralAtual::vinculo()];
        CoralAtual::limpar();

        try {
            return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        } finally {
            CoralAtual::definir(...$antes);
        }
    }

    /** Cria outro coral (com perfis padrão) e roda $acao dentro dele. */
    protected function noOutroCoral(callable $acao, string $nome = 'Outro Coral'): mixed
    {
        $coral = Coral::where('nome', $nome)->first();

        if (! $coral) {
            $coral = Coral::create(['nome' => $nome]);
            $coral->criarPerfisPadrao();
        }

        return CoralAtual::em($coral, fn () => $acao($coral));
    }

    /** Vínculo do usuário com o coral de teste. */
    protected function vinculo(User $user): Vinculo
    {
        return $user->vinculos()->where('coral_id', $this->coral->id)->firstOrFail();
    }

    protected function perfil(string $nome): PerfilAcesso
    {
        return $this->coral->perfis()->where('nome', $nome)->firstOrFail();
    }

    protected function skipUnlessFortifyFeature(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
