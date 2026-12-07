<?php

namespace Tests\Unit;

use App\Support\Dispositivo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DispositivoTest extends TestCase
{
    public static function agentes(): array
    {
        return [
            'Chrome no Android (versão escondida)' => [
                'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
                'Celular · Android · Chrome 131',
            ],
            'Samsung Internet' => [
                'Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/25.0 Chrome/121.0.0.0 Mobile Safari/537.36',
                'Celular · Android 14 · Samsung Internet 25',
            ],
            'Safari no iPhone' => [
                'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1',
                'Celular · iOS 17 · Safari 17',
            ],
            'Chrome no iPhone' => [
                'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/131.0.6778.73 Mobile/15E148 Safari/604.1',
                'Celular · iOS 18 · Chrome 131',
            ],
            'tablet Android' => [
                'Mozilla/5.0 (Linux; Android 13; SM-X200) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Tablet · Android 13 · Chrome 120',
            ],
            'iPad' => [
                'Mozilla/5.0 (iPad; CPU OS 16_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.6 Mobile/15E148 Safari/604.1',
                'Tablet · iPadOS 16 · Safari 16',
            ],
            'Edge no Windows' => [
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0',
                'Computador · Windows · Edge 131',
            ],
            'Firefox no Linux' => [
                'Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0',
                'Computador · Linux · Firefox 133',
            ],
            'Safari no Mac' => [
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Safari/605.1.15',
                'Computador · macOS · Safari 18',
            ],
            'desconhecido' => ['Symfony', 'Não identificado'],
        ];
    }

    #[DataProvider('agentes')]
    public function test_descreve_o_dispositivo(string $userAgent, string $esperado): void
    {
        $this->assertSame($esperado, Dispositivo::descrever($userAgent));
    }

    public function test_sem_versoes_e_sem_agente(): void
    {
        $this->assertSame('Computador · Windows · Edge', Dispositivo::descrever(
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0',
            comVersoes: false,
        ));
        $this->assertNull(Dispositivo::descrever(null));
    }
}
