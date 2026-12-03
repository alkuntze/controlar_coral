<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Itens por página das listas. A escolha (?por_pagina=) fica guardada na sessão
 * e vale para todas as listas até a pessoa trocar de novo.
 */
class Paginacao
{
    public const OPCOES = [10, 25, 50, 100];

    public const PADRAO = 25;

    public static function porPagina(Request $request): int
    {
        $pedido = $request->integer('por_pagina');

        if (in_array($pedido, self::OPCOES, true)) {
            if ($request->hasSession()) {
                $request->session()->put('por_pagina', $pedido);
            }

            return $pedido;
        }

        $salvo = $request->hasSession() ? (int) $request->session()->get('por_pagina') : 0;

        return in_array($salvo, self::OPCOES, true) ? $salvo : self::PADRAO;
    }

    /**
     * Pagina uma coleção já calculada (ex.: o relatório de frequência).
     *
     * @template T
     *
     * @param  Collection<int, T>  $itens
     * @return LengthAwarePaginator<int, T>
     */
    public static function colecao(Collection $itens, Request $request): LengthAwarePaginator
    {
        $porPagina = self::porPagina($request);
        $pagina = max(1, $request->integer('page', 1));

        return (new LengthAwarePaginator(
            $itens->forPage($pagina, $porPagina)->values(),
            $itens->count(),
            $porPagina,
            $pagina,
            ['path' => $request->url(), 'pageName' => 'page'],
        ))->onEachSide(1)->withQueryString();
    }
}
