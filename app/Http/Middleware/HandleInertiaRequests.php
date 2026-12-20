<?php

namespace App\Http\Middleware;

use App\Models\Coral;
use App\Models\User;
use App\Support\Acesso\Permissoes;
use App\Support\CoralAtual;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        // Muda quando a pessoa troca de coral: página aberta no coral anterior (em outra aba, por exemplo)
        // recarrega inteira em vez de misturar os dados de um coral com o outro.
        $coral = $request->hasSession() ? $request->session()->get(DefinirCoral::SESSAO) : null;

        return parent::version($request).($coral ? "-coral{$coral}" : '');
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // A página pública não informa a versão do sistema.
            'versao' => $request->routeIs('inscricao.*') ? null : config('app.version'),
            'auth' => [
                'user' => $request->user(),
                // Chaves de permissão no coral atual (App\Support\Acesso\Permissoes). O backend sempre confere de novo.
                'permissoes' => fn () => $this->permissoes($request->user()),
                // Naipe que um perfil restrito enxerga (null para os outros perfis ou sem liderança).
                'naipeRestrito' => fn () => $request->user()?->naipeRestrito(),
                'restritoAoNaipe' => fn () => (bool) $request->user()?->restritoAoNaipe(),
                'administraCoral' => fn () => (bool) $request->user()?->administraCoral(),
                'administradorGeral' => fn () => (bool) $request->user()?->isAdministradorGeral(),
                'perfil' => fn () => $request->user()?->vinculoAtual()?->perfil->nome
                    ?? ($request->user()?->isAdministradorGeral() ? 'Administrador geral' : null),
                'coral' => fn () => CoralAtual::coral()?->only(['id', 'nome']),
                // Corais em que a pessoa pode entrar (para a troca de coral no menu).
                'corais' => fn () => $this->corais($request->user()),
            ],
            'flash' => [
                'sucesso' => fn () => $request->session()->get('sucesso'),
                'erro' => fn () => $request->session()->get('erro'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /** @return list<string> */
    private function permissoes(?User $user): array
    {
        if (! $user || CoralAtual::id() === null) {
            return [];
        }

        return array_values(array_filter(Permissoes::todas(), fn (string $p) => $user->pode($p)));
    }

    /** @return list<array{id: int, nome: string}> */
    private function corais(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $consulta = $user->isAdministradorGeral()
            ? Coral::query()
            : Coral::whereIn('id', $user->vinculosAtivos()->select('coral_id'));

        return $consulta->orderBy('nome')->get(['id', 'nome'])
            ->map(fn (Coral $c) => ['id' => $c->id, 'nome' => $c->nome])
            ->all();
    }
}
