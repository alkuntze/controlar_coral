<?php

namespace App\Support;

/**
 * Dispositivo de acesso a partir do user agent que o navegador envia (já gravado em atividades.user_agent).
 * Ex.: "Celular · Android 14 · Chrome 131".
 *
 * Os navegadores escondem parte dos dados: Chrome no Android manda "Android 10; K" no lugar da versão
 * real, macOS sempre aparece como 10.15 e o Windows 11 se apresenta como 10. Nesses casos a versão
 * do sistema é omitida em vez de mostrar um número errado. O iPad no Safari se diz Mac e sai como computador.
 */
class Dispositivo
{
    /** @return array{tipo: ?string, sistema: ?string, versao_sistema: ?string, navegador: ?string, versao_navegador: ?string}|null */
    public static function ler(?string $userAgent): ?array
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return null;
        }

        [$sistema, $versaoSistema] = self::sistema($userAgent);
        [$navegador, $versaoNavegador] = self::navegador($userAgent);

        return [
            'tipo' => self::tipo($userAgent, $sistema),
            'sistema' => $sistema,
            'versao_sistema' => $versaoSistema,
            'navegador' => $navegador,
            'versao_navegador' => $versaoNavegador,
        ];
    }

    /** "Celular · Android 14 · Chrome 131"; sem versões: "Celular · Android · Chrome". */
    public static function descrever(?string $userAgent, bool $comVersoes = true): ?string
    {
        $d = self::ler($userAgent);

        if ($d === null) {
            return null;
        }

        $partes = array_filter([
            $d['tipo'],
            self::juntar($d['sistema'], $comVersoes ? $d['versao_sistema'] : null),
            self::juntar($d['navegador'], $comVersoes ? $d['versao_navegador'] : null),
        ]);

        return $partes === [] ? 'Não identificado' : implode(' · ', $partes);
    }

    private static function juntar(?string $nome, ?string $versao): ?string
    {
        return $nome === null ? null : trim("{$nome} {$versao}");
    }

    private static function tipo(string $ua, ?string $sistema): ?string
    {
        return match (true) {
            str_contains($ua, 'iPad') => 'Tablet',
            str_contains($ua, 'Android') && ! str_contains($ua, 'Mobile') => 'Tablet',
            (bool) preg_match('/iPhone|iPod|Android|Mobi|Windows Phone/', $ua) => 'Celular',
            $sistema !== null => 'Computador',
            default => null,
        };
    }

    /** @return array{0: ?string, 1: ?string} */
    private static function sistema(string $ua): array
    {
        if (preg_match('/Android (\d+)/', $ua, $m)) {
            // "Android 10; K" é o valor fixo do Chrome: a versão real não vem.
            return ['Android', str_contains($ua, 'Android 10; K') ? null : $m[1]];
        }

        if (preg_match('/(iPhone|iPad|iPod).*? OS (\d+)_/', $ua, $m)) {
            return [$m[1] === 'iPad' ? 'iPadOS' : 'iOS', $m[2]];
        }

        return match (true) {
            str_contains($ua, 'Windows') => ['Windows', null],
            str_contains($ua, 'CrOS') => ['ChromeOS', null],
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => ['macOS', null],
            str_contains($ua, 'Linux') => ['Linux', null],
            default => [null, null],
        };
    }

    /** @return array{0: ?string, 1: ?string} */
    private static function navegador(string $ua): array
    {
        // A ordem importa: Edge, Opera e Samsung também dizem "Chrome"; quase todos dizem "Safari".
        $regras = [
            'Edge' => '/Edg(?:e|A|iOS)?\/(\d+)/',
            'Opera' => '/(?:OPR|OPiOS)\/(\d+)/',
            'Samsung Internet' => '/SamsungBrowser\/(\d+)/',
            'Firefox' => '/(?:Firefox|FxiOS)\/(\d+)/',
            'Chrome' => '/(?:Chrome|CriOS)\/(\d+)/',
            'Safari' => '/Version\/(\d+).*Safari\//',
        ];

        foreach ($regras as $nome => $regra) {
            if (preg_match($regra, $ua, $m)) {
                return [$nome, $m[1]];
            }
        }

        return str_contains($ua, 'Safari/') ? ['Safari', null] : [null, null];
    }
}
