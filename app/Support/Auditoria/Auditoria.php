<?php

namespace App\Support\Auditoria;

use App\Enums\AcaoAtividade;
use App\Models\Atividade;
use App\Models\Coral;
use App\Models\User;
use App\Support\CoralAtual;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Grava o log do sistema (tabela atividades).
 *
 * - Os models com o trait Auditavel chamam criado/alterado/excluido sozinhos.
 * - Operações em massa usam semRegistro() e registram um resumo com registrar() ou complementar().
 */
class Auditoria
{
    /** Valor mostrado no lugar de senhas, tokens e segredos. */
    public const OCULTO = '••••••';

    /** Colunas que não entram no log. */
    private const IGNORADOS = ['id', 'created_at', 'updated_at', 'remember_token', 'busca', 'path', 'mime'];

    /** Colunas registradas só como "mudou", sem o valor. */
    private const OCULTOS = ['password', 'two_factor_secret', 'two_factor_recovery_codes', 'token_publico', 'anotacoes'];

    private static int $pausas = 0;

    /** @var array<string, array{0: int, 1: Atividade}> Última atividade de cada registro, por requisição. */
    private static array $recentes = [];

    /** Roda o callback sem o registro automático dos models (o chamador registra um resumo). */
    public static function semRegistro(callable $callback): mixed
    {
        self::$pausas++;

        try {
            return $callback();
        } finally {
            self::$pausas--;
        }
    }

    public static function criado(Model $model): void
    {
        if (self::$pausas > 0) {
            return;
        }

        $depois = array_filter(self::valores($model, array_keys($model->getAttributes())), fn ($v) => $v !== null && $v !== '');

        self::registrar(AcaoAtividade::Criou, $model, depois: $depois);
    }

    public static function alterado(Model $model): void
    {
        if (self::$pausas > 0) {
            return;
        }

        $campos = array_values(array_diff(array_keys($model->getChanges()), self::IGNORADOS));

        if ($campos === []) {
            return;
        }

        $antes = [];

        foreach ($campos as $campo) {
            $antes[$campo] = self::normalizar($model, $campo, $model->getOriginal($campo));
        }

        self::registrar(AcaoAtividade::Alterou, $model, $antes, self::valores($model, $campos));
    }

    public static function excluido(Model $model): void
    {
        if (self::$pausas > 0) {
            return;
        }

        $antes = array_filter(self::valores($model, array_keys($model->getAttributes())), fn ($v) => $v !== null && $v !== '');

        self::registrar(AcaoAtividade::Excluiu, $model, $antes);
    }

    /**
     * Acrescenta ao registro do model o que mudou fora dele (pivôs, listas).
     * Junta na atividade de inclusão/alteração da mesma requisição; se não houver, cria uma alteração.
     *
     * @param  array<string, mixed>  $antes
     * @param  array<string, mixed>  $depois
     */
    public static function complementar(Model $model, array $antes, array $depois, ?string $contexto = null): void
    {
        foreach (array_unique([...array_keys($antes), ...array_keys($depois)]) as $campo) {
            $vazio = fn ($v) => $v === null || $v === [] || $v === '';

            if (($antes[$campo] ?? null) === ($depois[$campo] ?? null) || ($vazio($antes[$campo] ?? null) && $vazio($depois[$campo] ?? null))) {
                unset($antes[$campo], $depois[$campo]);
            }
        }

        if ($antes === [] && $depois === []) {
            return;
        }

        $recente = self::$recentes[self::chave($model)] ?? null;

        if ($recente && $recente[0] === spl_object_id(request())) {
            $atividade = $recente[1];

            if ($atividade->acao === AcaoAtividade::Alterou) {
                $atividade->antes = [...($atividade->antes ?? []), ...$antes];
            }

            $atividade->depois = [...($atividade->depois ?? []), ...$depois];
            $atividade->save();

            return;
        }

        self::registrar(AcaoAtividade::Alterou, $model, $antes, $depois, contexto: $contexto);
    }

    /**
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>|null  $depois
     * @param  array<string, mixed>  $detalhes  Chaves já legíveis (ex.: "Formato" => "CSV").
     */
    public static function registrar(
        AcaoAtividade $acao,
        ?Model $alvo = null,
        ?array $antes = null,
        ?array $depois = null,
        array $detalhes = [],
        ?string $contexto = null,
        ?string $descricao = null,
        ?User $usuario = null,
    ): Atividade {
        $usuario ??= Auth::user();
        $detalhes = array_filter($detalhes, fn ($v) => $v !== null && $v !== '');

        if ($contexto !== null) {
            $detalhes = ['contexto' => $contexto, ...$detalhes];
        }

        $atividade = Atividade::create([
            'coral_id' => self::coralDoRegistro($alvo),
            'user_id' => $usuario?->id,
            'usuario_nome' => $usuario?->name,
            'acao' => $acao,
            'alvo_tipo' => $alvo?->getMorphClass(),
            'alvo_id' => $alvo?->getKey(),
            'alvo_descricao' => Str::limit($descricao ?? ($alvo ? self::descrever($alvo) : ''), 250) ?: null,
            'antes' => $antes ?: null,
            'depois' => $depois ?: null,
            'detalhes' => $detalhes ?: null,
            ...self::origem(),
        ]);

        if ($alvo) {
            self::$recentes[self::chave($alvo)] = [spl_object_id(request()), $atividade];
        }

        return $atividade;
    }

    /**
     * Coral do registro no log: o do próprio registro, se ele tem coral; senão o coral atual.
     * Ações sobre corais e de login ficam sem coral (só o administrador geral vê).
     */
    private static function coralDoRegistro(?Model $alvo): ?int
    {
        if ($alvo instanceof Coral || $alvo instanceof User && CoralAtual::id() === null) {
            return null;
        }

        return $alvo?->getAttribute('coral_id') ?? CoralAtual::id();
    }

    public static function descrever(Model $model): string
    {
        return method_exists($model, 'descricaoAuditoria') ? $model->descricaoAuditoria() : '#'.$model->getKey();
    }

    /**
     * @param  list<string>  $campos
     * @return array<string, mixed>
     */
    private static function valores(Model $model, array $campos): array
    {
        $valores = [];

        foreach (array_diff($campos, self::IGNORADOS) as $campo) {
            $valores[$campo] = self::normalizar($model, $campo, $model->getAttribute($campo));
        }

        return $valores;
    }

    /** Valor guardável em JSON: enum vira o valor, data vira texto, segredo vira OCULTO. */
    private static function normalizar(Model $model, string $campo, mixed $valor): mixed
    {
        $sigilosos = method_exists($model, 'camposSigilosos') ? $model->camposSigilosos() : [];

        if (in_array($campo, [...self::OCULTOS, ...$sigilosos], true)) {
            return $valor === null || $valor === '' ? null : self::OCULTO;
        }

        return match (true) {
            $valor instanceof BackedEnum => $valor->value,
            $valor instanceof DateTimeInterface => $model->hasCast($campo, ['date', 'immutable_date'])
                ? $valor->format('Y-m-d')
                : $valor->format('Y-m-d H:i:s'),
            $valor instanceof Arrayable => $valor->toArray(),
            default => $valor,
        };
    }

    /** @return array<string, string|null> */
    private static function origem(): array
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return [
                'metodo' => 'CLI',
                'url' => Str::limit('php artisan '.implode(' ', array_slice($_SERVER['argv'] ?? [], 1)), 990),
                'ip' => null,
                'user_agent' => null,
            ];
        }

        $request = request();

        return [
            'metodo' => $request->method(),
            'url' => Str::limit($request->fullUrl(), 990),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490) ?: null,
        ];
    }

    private static function chave(Model $model): string
    {
        return $model->getMorphClass().':'.$model->getKey();
    }
}
