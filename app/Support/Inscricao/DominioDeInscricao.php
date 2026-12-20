<?php

namespace App\Support\Inscricao;

use Illuminate\Routing\Events\RouteMatched;

/**
 * Domínio só das inscrições (INSCRICAO_DOMINIO). Nele, o sistema administrativo não existe:
 * qualquer rota que não seja da página pública responde 404, antes de middleware e sessão.
 */
final class DominioDeInscricao
{
    public static function host(): ?string
    {
        return config('app.inscricao_dominio') ?: null;
    }

    public static function isolar(RouteMatched $evento): void
    {
        $host = self::host();

        if ($host !== null && strcasecmp($evento->request->getHost(), $host) === 0) {
            abort_unless($evento->route->getDomain() === $host || $evento->route->uri() === 'up', 404);
        }
    }
}
