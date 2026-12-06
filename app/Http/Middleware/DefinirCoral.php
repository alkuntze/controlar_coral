<?php

namespace App\Http\Middleware;

use App\Models\Coral;
use App\Models\User;
use App\Models\Vinculo;
use App\Support\CoralAtual;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Define o coral da requisição a partir da sessão (coral_id) e confere se o usuário pode estar nele.
 * Quem tem um coral só entra nele direto. Sem coral válido: "obrigatorio" manda escolher o coral;
 * "opcional" segue sem coral (configurações da conta, área do administrador geral).
 */
class DefinirCoral
{
    public const SESSAO = 'coral_id';

    public function handle(Request $request, Closure $next, string $modo = 'obrigatorio'): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $user->esquecerVinculo();
        [$coral, $vinculo] = $this->daSessao($request, $user) ?? $this->unico($request, $user) ?? [null, null];

        CoralAtual::definir($coral, $vinculo);

        if (! $coral && $modo === 'obrigatorio') {
            return redirect()->route('corais.escolher');
        }

        return $next($request);
    }

    /** @return array{Coral, Vinculo|null}|null */
    private function daSessao(Request $request, User $user): ?array
    {
        $id = $request->session()->get(self::SESSAO);

        if (! $id) {
            return null;
        }

        $resolvido = self::resolver($user, (int) $id);

        if (! $resolvido) {
            $request->session()->forget(self::SESSAO);
        }

        return $resolvido;
    }

    /** @return array{Coral, Vinculo}|null */
    private function unico(Request $request, User $user): ?array
    {
        $ativos = $user->vinculosAtivos()->with(['coral', 'perfil'])->limit(2)->get();

        if ($ativos->count() !== 1) {
            return null;
        }

        $vinculo = $ativos->first();
        $request->session()->put(self::SESSAO, $vinculo->coral_id);

        return [$vinculo->coral, $vinculo];
    }

    /**
     * O coral e o vínculo, se o usuário pode entrar nele: vínculo ativo em coral ativo,
     * ou o administrador geral (em qualquer coral, mesmo sem vínculo).
     *
     * @return array{Coral, Vinculo|null}|null
     */
    public static function resolver(User $user, int $coralId): ?array
    {
        $coral = Coral::find($coralId);

        if (! $coral) {
            return null;
        }

        $vinculo = $user->vinculos()->with('perfil')->where('coral_id', $coral->id)->first();

        if ($user->isAdministradorGeral()) {
            return [$coral, $vinculo];
        }

        if (! $coral->ativo || ! $vinculo || ! $vinculo->ativo) {
            return null;
        }

        return [$coral, $vinculo];
    }
}
