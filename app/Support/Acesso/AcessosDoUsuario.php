<?php

namespace App\Support\Acesso;

use App\Enums\AcaoAtividade;
use App\Models\Atividade;
use App\Models\User;
use App\Support\Dispositivo;
use Illuminate\Support\Carbon;

/**
 * Resumo dos acessos de uma conta, montado a partir do log (logins de todos os corais).
 * Só o administrador geral vê: quem chama confere.
 */
class AcessosDoUsuario
{
    /**
     * @return array{
     *     ultimo: array{em: string, dispositivo: ?string, ip: ?string}|null,
     *     dispositivos: list<array{dispositivo: string, primeiro: string, ultimo: string, vezes: int}>
     * }
     */
    public static function resumo(User $user): array
    {
        $ultimo = Atividade::where('user_id', $user->id)->latest('id')->first(['created_at', 'ip', 'user_agent']);

        // Um grupo por navegador exato; depois junta os que só mudaram de versão.
        $porNavegador = Atividade::where('user_id', $user->id)
            ->where('acao', AcaoAtividade::Entrou)
            ->whereNotNull('user_agent')
            ->groupBy('user_agent')
            ->selectRaw('user_agent, count(*) as vezes, min(created_at) as primeiro, max(created_at) as ultimo, max(id) as ultimo_id')
            ->get();

        $dispositivos = $porNavegador
            ->groupBy(fn ($l) => Dispositivo::descrever($l->user_agent, comVersoes: false))
            ->map(function ($grupo) {
                // Pelo id, que não empata quando dois logins caem no mesmo segundo.
                $maisRecente = $grupo->sortByDesc('ultimo_id')->first();

                return [
                    'dispositivo' => Dispositivo::descrever($maisRecente->user_agent),
                    'primeiro' => Carbon::parse($grupo->min('primeiro')),
                    'ultimo' => Carbon::parse($maisRecente->ultimo),
                    'vezes' => (int) $grupo->sum('vezes'),
                    'ultimo_id' => (int) $maisRecente->ultimo_id,
                ];
            })
            ->sortByDesc('ultimo_id')
            ->values()
            ->map(fn ($d) => [
                ...collect($d)->except('ultimo_id')->all(),
                'primeiro' => $d['primeiro']->format('d/m/Y H:i'),
                'ultimo' => $d['ultimo']->format('d/m/Y H:i'),
            ])
            ->all();

        return [
            'ultimo' => $ultimo ? [
                'em' => $ultimo->created_at->format('d/m/Y H:i'),
                'dispositivo' => Dispositivo::descrever($ultimo->user_agent),
                'ip' => $ultimo->ip,
            ] : null,
            'dispositivos' => $dispositivos,
        ];
    }
}
