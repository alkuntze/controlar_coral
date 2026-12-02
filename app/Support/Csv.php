<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Planilha CSV para o Excel em português: separador ";" e BOM para os acentos abrirem certos. */
class Csv
{
    /**
     * @param  list<string>  $cabecalho
     * @param  iterable<array<int, mixed>>  $linhas
     */
    public static function baixar(string $arquivo, array $cabecalho, iterable $linhas): StreamedResponse
    {
        return response()->streamDownload(function () use ($cabecalho, $linhas) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF");
            fputcsv($saida, $cabecalho, ';', '"', '');

            foreach ($linhas as $linha) {
                fputcsv($saida, array_map(self::celula(...), $linha), ';', '"', '');
            }

            fclose($saida);
        }, $arquivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Evita que o Excel execute fórmulas vindas de dados digitados (=, +, -, @). */
    private static function celula(mixed $valor): string
    {
        $texto = (string) ($valor ?? '');

        return preg_match('/^[=+\-@\t\r]/', $texto) ? "'{$texto}" : $texto;
    }
}
