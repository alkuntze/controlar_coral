<?php

namespace App\Services;

use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Models\Naipe;
use App\Models\User;
use App\Support\Telefone;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Importa coralistas de um CSV (planilha). Tudo ou nada: se alguma linha tiver erro,
 * nada é gravado e os erros voltam com o número da linha.
 *
 * Colunas (cabeçalho obrigatório, em qualquer ordem): nome, naipe, telefone, email,
 * data_nascimento, data_entrada, subnaipe. Só nome e naipe são obrigatórios.
 */
class ImportacaoCoralistas
{
    public const COLUNAS = ['nome', 'naipe', 'subnaipe', 'telefone', 'email', 'data_nascimento', 'data_entrada'];

    /** @var Collection<int, Naipe> */
    private Collection $naipes;

    public function __construct()
    {
        $this->naipes = Naipe::with('subnaipes')->get();
    }

    /**
     * @return array{importados: int, ignorados: list<string>, erros: list<string>}
     */
    public function importar(string $conteudo, ?User $por = null): array
    {
        $linhas = $this->lerCsv($conteudo);

        if ($linhas === []) {
            return ['importados' => 0, 'ignorados' => [], 'erros' => ['O arquivo está vazio.']];
        }

        $cabecalho = array_map(fn ($c) => Str::of($c)->lower()->ascii()->trim()->replace([' ', '-'], '_')->toString(), array_shift($linhas));

        foreach (['nome', 'naipe'] as $obrigatoria) {
            if (! in_array($obrigatoria, $cabecalho, true)) {
                return ['importados' => 0, 'ignorados' => [], 'erros' => ["Falta a coluna \"{$obrigatoria}\" no cabeçalho."]];
            }
        }

        $existentes = Coralista::naoAnonimizados()->pluck('nome')->map(fn ($n) => Str::lower(Str::squish($n)))->flip();
        $validos = [];
        $ignorados = [];
        $erros = [];

        foreach ($linhas as $i => $valores) {
            $numero = $i + 2; // +1 do cabeçalho, +1 porque a planilha começa em 1

            if (count(array_filter($valores, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $linha = [];
            foreach ($cabecalho as $posicao => $coluna) {
                $linha[$coluna] = trim((string) ($valores[$posicao] ?? ''));
            }

            $resultado = $this->validarLinha($linha);

            if (is_string($resultado)) {
                $erros[] = "Linha {$numero}: {$resultado}";

                continue;
            }

            $chave = Str::lower(Str::squish($resultado['dados']['nome']));
            if ($existentes->has($chave)) {
                $ignorados[] = "Linha {$numero}: {$resultado['dados']['nome']} já está cadastrado(a).";

                continue;
            }

            $existentes[$chave] = true;
            $validos[] = $resultado;
        }

        if ($erros !== []) {
            return ['importados' => 0, 'ignorados' => $ignorados, 'erros' => $erros];
        }

        DB::transaction(function () use ($validos, $por) {
            foreach ($validos as $v) {
                Coralista::cadastrar($v['dados'], $v['naipe_id'], $v['subnaipe_id'], SituacaoCoralista::Ativo, $por);
            }
        });

        return ['importados' => count($validos), 'ignorados' => $ignorados, 'erros' => []];
    }

    /**
     * @param  array<string, string>  $linha
     * @return string|array{dados: array<string, mixed>, naipe_id: int, subnaipe_id: int|null}
     */
    private function validarLinha(array $linha): string|array
    {
        $nome = Str::squish($linha['nome'] ?? '');
        if ($nome === '') {
            return 'o nome é obrigatório.';
        }

        $naipe = $this->acharNaipe($linha['naipe'] ?? '');
        if (! $naipe) {
            return "naipe \"{$linha['naipe']}\" não encontrado (use S, C, T, B ou o nome).";
        }

        $subnaipeId = null;
        if (($linha['subnaipe'] ?? '') !== '') {
            $subnaipe = $naipe->subnaipes->first(fn ($s) => Str::lower($s->nome) === Str::lower($linha['subnaipe']));
            if (! $subnaipe) {
                return "subnaipe \"{$linha['subnaipe']}\" não existe no naipe {$naipe->nome}.";
            }
            $subnaipeId = $subnaipe->id;
        }

        $email = ($linha['email'] ?? '') ?: null;
        if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "e-mail \"{$email}\" inválido.";
        }

        $telefone = Telefone::normalizar($linha['telefone'] ?? null);
        if ($telefone && strlen($telefone) < 12) {
            return "telefone \"{$linha['telefone']}\" sem DDD.";
        }

        $nascimento = $this->data($linha['data_nascimento'] ?? '');
        if ($nascimento === false) {
            return "data de nascimento \"{$linha['data_nascimento']}\" inválida (use dd/mm/aaaa).";
        }

        $entrada = $this->data($linha['data_entrada'] ?? '');
        if ($entrada === false) {
            return "data de entrada \"{$linha['data_entrada']}\" inválida (use dd/mm/aaaa).";
        }

        return [
            'dados' => [
                'nome' => $nome,
                'email' => $email,
                'telefone' => $telefone,
                'data_nascimento' => $nascimento,
                'data_entrada' => $entrada ?? today(),
            ],
            'naipe_id' => $naipe->id,
            'subnaipe_id' => $subnaipeId,
        ];
    }

    private function acharNaipe(string $valor): ?Naipe
    {
        $valor = Str::lower(Str::ascii(trim($valor)));

        return $this->naipes->first(fn (Naipe $n) => Str::lower($n->sigla) === $valor || Str::lower(Str::ascii($n->nome)) === $valor);
    }

    /** null = vazio; false = inválida. Aceita dd/mm/aaaa e aaaa-mm-dd. */
    private function data(string $valor): CarbonImmutable|false|null
    {
        if ($valor === '') {
            return null;
        }

        foreach (['d/m/Y', 'Y-m-d', 'd/m/y'] as $formato) {
            try {
                $data = CarbonImmutable::createFromFormat("!{$formato}", $valor);
                if ($data && $data->format($formato) === $valor) {
                    return $data;
                }
            } catch (Throwable) {
                // tenta o próximo formato
            }
        }

        return false;
    }

    /** @return list<list<string|null>> */
    private function lerCsv(string $conteudo): array
    {
        // Remove BOM e converte de Windows-1252 (Excel em português) quando não for UTF-8.
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo);
        if (! mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
        }

        $primeiraLinha = strtok($conteudo, "\n") ?: '';
        $separador = substr_count($primeiraLinha, ';') >= substr_count($primeiraLinha, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $conteudo);
        rewind($stream);

        $linhas = [];
        while (($valores = fgetcsv($stream, separator: $separador, escape: '')) !== false) {
            $linhas[] = $valores;
        }
        fclose($stream);

        return $linhas;
    }
}
