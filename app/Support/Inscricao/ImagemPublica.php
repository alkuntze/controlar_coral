<?php

namespace App\Support\Inscricao;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imagem que vai para a página pública. Nunca guarda o arquivo enviado: a imagem é redesenhada, o que
 * elimina código escondido e dados da câmera (local da foto). Só JPG e PNG.
 */
final class ImagemPublica
{
    /** Lado máximo aceito: acima disso a memória do servidor não daria conta de abrir. */
    public const LADO_MAXIMO_ENVIO = 4000;

    /** Guarda na pasta e devolve o caminho, ou null se não for uma imagem válida. */
    public static function guardar(UploadedFile $arquivo, string $pasta, int $ladoMaximo): ?string
    {
        $conteudo = (string) file_get_contents($arquivo->getRealPath());
        $info = @getimagesizefromstring($conteudo);

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)
            || max($info[0], $info[1]) > self::LADO_MAXIMO_ENVIO || min($info[0], $info[1]) < 1) {
            return null;
        }

        $png = $info[2] === IMAGETYPE_PNG;

        // Servidor com GD sem JPEG (ambiente de desenvolvimento): tira os metadados sem redesenhar.
        $limpo = ! $png && ! function_exists('imagecreatefromjpeg')
            ? self::limparJpeg($conteudo)
            : self::redesenhar($conteudo, $png, $ladoMaximo);

        if ($limpo === null) {
            return null;
        }

        $caminho = $pasta.'/'.Str::random(40).($png ? '.png' : '.jpg');
        Storage::disk('local')->put($caminho, $limpo);

        return $caminho;
    }

    private static function redesenhar(string $conteudo, bool $png, int $ladoMaximo): ?string
    {
        $original = @imagecreatefromstring($conteudo);

        if ($original === false) {
            return null;
        }

        [$l, $a] = [imagesx($original), imagesy($original)];
        $escala = min(1, $ladoMaximo / max($l, $a));
        [$nl, $na] = [max(1, (int) round($l * $escala)), max(1, (int) round($a * $escala))];
        $nova = imagecreatetruecolor($nl, $na);

        if ($png) {
            imagealphablending($nova, false);
            imagesavealpha($nova, true);
            imagefill($nova, 0, 0, (int) imagecolorallocatealpha($nova, 0, 0, 0, 127));
        }

        imagecopyresampled($nova, $original, 0, 0, 0, 0, $nl, $na, $l, $a);

        ob_start();
        $png ? imagepng($nova, null, 8) : imagejpeg($nova, null, 84);

        return (string) ob_get_clean() ?: null;
    }

    /** Só os segmentos necessários para abrir a foto: sem EXIF, comentários nem nada depois do fim. */
    private static function limparJpeg(string $dados): ?string
    {
        if (! str_starts_with($dados, "\xFF\xD8")) {
            return null;
        }

        $saida = "\xFF\xD8";
        $i = 2;
        $tamanho = strlen($dados);

        while ($i + 4 <= $tamanho && $dados[$i] === "\xFF") {
            $marca = ord($dados[$i + 1]);
            $bloco = unpack('n', substr($dados, $i + 2, 2))[1];

            if ($marca === 0xDA) {
                $fim = strrpos($dados, "\xFF\xD9");

                return $fim === false ? null : $saida.substr($dados, $i, $fim - $i + 2);
            }

            // APP1–APP13, APP15 e comentários ficam de fora (APP0 e APP14 dizem como ler as cores).
            if (! ($marca >= 0xE1 && $marca <= 0xEF && $marca !== 0xEE) && $marca !== 0xFE) {
                $saida .= substr($dados, $i, $bloco + 2);
            }

            $i += $bloco + 2;
        }

        return null;
    }
}
