<?php

namespace App\Support\Auditoria;

use App\Enums\AcaoAtividade;
use App\Models\Atividade;
use App\Support\Acesso\Permissoes;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Transforma as atividades em linhas legíveis: nomes dos campos, valores formatados, links. */
class Formatador
{
    /** @var array<string, array<int, string>> Nomes das chaves estrangeiras, por campo e id. */
    private array $nomes = [];

    /** @var array<string, array<int, true>> Registros que ainda existem, por tipo e id. */
    private array $existentes = [];

    /** @param Collection<int, Atividade> $atividades */
    public function __construct(Collection $atividades)
    {
        $this->carregarNomes($atividades);
        $this->carregarExistentes($atividades);
    }

    /** @return array<string, mixed> */
    public function linha(Atividade $a): array
    {
        $detalhes = $a->detalhes ?? [];
        $contexto = $detalhes['contexto'] ?? null;
        unset($detalhes['contexto']);

        return [
            'id' => $a->id,
            'em' => $a->created_at->format('d/m/Y H:i:s'),
            'usuario' => $a->usuario_nome ?? 'Sistema',
            'acao' => $a->acao->value,
            'acao_label' => $a->acao->label(),
            'tipo' => Catalogo::tipo($a->alvo_tipo),
            'alvo' => $a->alvo_descricao,
            'link' => $this->link($a),
            'contexto' => $contexto,
            'mudancas' => $this->mudancas($a),
            'detalhes' => collect($detalhes)
                ->map(fn ($valor, $rotulo) => ['rotulo' => (string) $rotulo, 'valor' => $this->texto($valor)])
                ->values()
                ->all(),
            'ip' => $a->ip,
            'navegador' => self::navegador($a->user_agent),
            'user_agent' => $a->user_agent,
            'metodo' => $a->metodo,
            'url' => $a->url,
        ];
    }

    /** @return list<array{campo: string, antes: string|list<string>|null, depois: string|list<string>|null}> */
    public function mudancas(Atividade $a): array
    {
        $antes = $a->antes ?? [];
        $depois = $a->depois ?? [];
        $campos = array_unique([...array_keys($depois), ...array_keys($antes)]);

        return array_map(fn (string $campo) => [
            'campo' => Catalogo::CAMPOS[$campo] ?? $campo,
            'antes' => array_key_exists($campo, $antes) ? $this->valor($a->alvo_tipo, $campo, $antes[$campo]) : null,
            'depois' => array_key_exists($campo, $depois) ? $this->valor($a->alvo_tipo, $campo, $depois[$campo]) : null,
        ], array_values($campos));
    }

    /** @return string|list<string> */
    private function valor(?string $tipo, string $campo, mixed $valor): string|array
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        if (isset(Catalogo::REFERENCIAS[$campo]) && is_numeric($valor)) {
            return $this->nomes[$campo][(int) $valor] ?? "#{$valor} (excluído)";
        }

        $enum = Catalogo::ENUMS["{$tipo}.{$campo}"] ?? null;

        if ($enum && is_string($valor)) {
            return $enum::tryFrom($valor)?->label() ?? $valor;
        }

        if ($campo === 'permissoes' && is_array($valor)) {
            return array_map(fn ($chave) => Permissoes::rotulo((string) $chave), array_values($valor));
        }

        if ($campo === 'tamanho' && is_numeric($valor)) {
            return $valor >= 1048576
                ? number_format($valor / 1048576, 1, ',', '.').' MB'
                : number_format($valor / 1024, 0, ',', '.').' KB';
        }

        return $this->texto($valor);
    }

    /** @return string|list<string> */
    private function texto(mixed $valor): string|array
    {
        return match (true) {
            $valor === null || $valor === '' => '—',
            is_bool($valor) => $valor ? 'Sim' : 'Não',
            is_array($valor) && array_is_list($valor) => array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE), $valor),
            is_array($valor) => collect($valor)->map(fn ($v, $k) => "{$k}: ".(is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE)))->values()->all(),
            is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1 => Carbon::parse($valor)->format('d/m/Y'),
            is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/', $valor) === 1 => Carbon::parse($valor)->format('d/m/Y H:i'),
            is_string($valor) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $valor) === 1 => substr($valor, 0, 5),
            default => (string) $valor,
        };
    }

    private function link(Atividade $a): ?string
    {
        $rota = Catalogo::TIPOS[$a->alvo_tipo][1] ?? null;

        if (! $rota || ! $a->alvo_id || ! isset($this->existentes[$a->alvo_tipo][$a->alvo_id])) {
            return null;
        }

        return route($rota, $a->alvo_id);
    }

    /** @param Collection<int, Atividade> $atividades */
    private function carregarNomes(Collection $atividades): void
    {
        $ids = [];

        foreach ($atividades as $a) {
            foreach ([$a->antes ?? [], $a->depois ?? []] as $valores) {
                foreach ($valores as $campo => $valor) {
                    if (isset(Catalogo::REFERENCIAS[$campo]) && is_numeric($valor)) {
                        $ids[$campo][] = (int) $valor;
                    }
                }
            }
        }

        foreach ($ids as $campo => $lista) {
            [$classe, $coluna] = Catalogo::REFERENCIAS[$campo];
            $this->nomes[$campo] = $classe::whereKey(array_unique($lista))->pluck($coluna, 'id')->all();
        }
    }

    /** @param Collection<int, Atividade> $atividades */
    private function carregarExistentes(Collection $atividades): void
    {
        $atividades
            ->filter(fn (Atividade $a) => $a->alvo_tipo && $a->alvo_id && $a->acao !== AcaoAtividade::Excluiu)
            ->groupBy('alvo_tipo')
            ->each(function (Collection $grupo, string $tipo) {
                $classe = Relation::getMorphedModel($tipo);

                if ($classe) {
                    $this->existentes[$tipo] = array_fill_keys($classe::whereKey($grupo->pluck('alvo_id')->unique())->pluck('id')->all(), true);
                }
            });
    }

    /** "Chrome no Android", a partir do user agent. */
    public static function navegador(?string $userAgent): ?string
    {
        if (! $userAgent) {
            return null;
        }

        $navegador = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => null,
        };

        $sistema = match (true) {
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iPhone/iPad',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS X') => 'Mac',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => null,
        };

        return match (true) {
            $navegador && $sistema => "{$navegador} no {$sistema}",
            default => $navegador ?? $sistema ?? 'Outro',
        };
    }
}
