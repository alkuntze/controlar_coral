<?php

namespace App\Support;

use App\Exceptions\CoralNaoDefinido;
use App\Models\Coral;
use App\Models\Vinculo;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * O coral em que a requisição está (definido pelo middleware DefinirCoral a partir da sessão).
 * Todos os models com PertenceAoCoral filtram e gravam por ele.
 */
final class CoralAtual
{
    private ?Coral $coral = null;

    private ?Vinculo $vinculo = null;

    private static function instancia(): self
    {
        return app(self::class);
    }

    public static function definir(?Coral $coral, ?Vinculo $vinculo = null): void
    {
        $atual = self::instancia();
        $atual->coral = $coral;
        $atual->vinculo = $coral && $vinculo?->coral_id === $coral->id ? $vinculo : null;
    }

    public static function limpar(): void
    {
        self::definir(null);
    }

    public static function coral(): ?Coral
    {
        return self::instancia()->coral;
    }

    public static function id(): ?int
    {
        return self::instancia()->coral?->id;
    }

    /** Vínculo do usuário logado com o coral atual (null para o administrador geral sem vínculo). */
    public static function vinculo(): ?Vinculo
    {
        return self::instancia()->vinculo;
    }

    public static function exigirId(string $contexto = 'dados do coral'): int
    {
        return self::id() ?? throw new CoralNaoDefinido($contexto);
    }

    /** Regra `exists` limitada ao coral atual: id de outro coral é recusado. */
    public static function existe(string $tabela, string $coluna = 'id'): Exists
    {
        return Rule::exists($tabela, $coluna)->where('coral_id', self::exigirId($tabela));
    }

    /**
     * Roda $acao dentro de outro coral e volta ao anterior.
     *
     * @template T
     *
     * @param  callable(): T  $acao
     * @return T
     */
    public static function em(Coral $coral, callable $acao): mixed
    {
        $antes = [self::coral(), self::vinculo()];
        self::definir($coral);

        try {
            return $acao();
        } finally {
            self::definir(...$antes);
        }
    }
}
