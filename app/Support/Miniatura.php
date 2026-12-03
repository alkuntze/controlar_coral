<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Miniatura quadrada (JPEG) de uma foto do disco local, gerada na primeira vez e guardada ao lado:
 * "coralistas/fotos/abc.png" → "coralistas/fotos/miniaturas/abc.jpg".
 */
class Miniatura
{
    public const LADO = 96;

    public static function caminho(string $foto): string
    {
        return dirname($foto).'/miniaturas/'.pathinfo($foto, PATHINFO_FILENAME).'.jpg';
    }

    /** Caminho da miniatura, gerando se ainda não existir. Null se o servidor não conseguir gerar (sem GD ou formato sem suporte). */
    public static function obter(string $foto): ?string
    {
        $disco = Storage::disk('local');
        $destino = self::caminho($foto);

        if ($disco->exists($destino)) {
            return $destino;
        }

        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg') || ! $disco->exists($foto)) {
            return null;
        }

        $original = @imagecreatefromstring((string) $disco->get($foto));

        if ($original === false) {
            return null;
        }

        // Recorta o centro em quadrado e reduz.
        $largura = imagesx($original);
        $altura = imagesy($original);
        $lado = min($largura, $altura);
        $miniatura = imagecreatetruecolor(self::LADO, self::LADO);
        imagefill($miniatura, 0, 0, (int) imagecolorallocate($miniatura, 255, 255, 255));
        imagecopyresampled($miniatura, $original, 0, 0, intdiv($largura - $lado, 2), intdiv($altura - $lado, 2), self::LADO, self::LADO, $lado, $lado);

        ob_start();
        imagejpeg($miniatura, null, 82);
        $disco->put($destino, (string) ob_get_clean());

        return $destino;
    }

    public static function apagar(string $foto): void
    {
        Storage::disk('local')->delete([$foto, self::caminho($foto)]);
    }
}
