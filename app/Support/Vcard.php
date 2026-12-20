<?php

namespace App\Support;

/** Contatos em .vcf (vCard 3.0, o formato que Android e iPhone importam de uma vez). */
class Vcard
{
    /** @param iterable<array{nome: string, telefone: string}> $contatos telefone só com dígitos e DDI */
    public static function gerar(iterable $contatos): string
    {
        $saida = '';

        foreach ($contatos as $c) {
            $nome = self::escapar($c['nome']);
            $saida .= implode("\r\n", array_map(self::dobrar(...), [
                'BEGIN:VCARD',
                'VERSION:3.0',
                "N:;{$nome};;;",
                "FN:{$nome}",
                'TEL;TYPE=CELL:+'.preg_replace('/\D/', '', $c['telefone']),
                'END:VCARD',
            ]))."\r\n";
        }

        return $saida;
    }

    /** Ponto e vírgula, vírgula, barra e quebra de linha têm significado no formato. */
    private static function escapar(string $texto): string
    {
        $texto = preg_replace('/\s+/u', ' ', trim($texto)) ?? '';

        return str_replace(['\\', ';', ','], ['\\\\', '\\;', '\\,'], $texto);
    }

    /** Linhas de até 75 bytes, sem cortar um acento no meio. */
    private static function dobrar(string $linha): string
    {
        $partes = [];

        while (strlen($linha) > 73) {
            $parte = mb_strcut($linha, 0, 73, 'UTF-8');
            $partes[] = $parte;
            $linha = substr($linha, strlen($parte));
        }

        return implode("\r\n ", [...$partes, $linha]);
    }
}
