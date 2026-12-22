import { Link, router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

export type Paginado<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    first_page_url: string;
    last_page_url: string;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: { url: string | null; label: string; active: boolean }[];
};

type Visita = {
    only?: string[];
    preserveState?: boolean;
    preserveScroll: boolean;
};

/** Mesmas opções de App\Support\Paginacao::OPCOES. */
const OPCOES = [10, 25, 50, 100];

/**
 * Rodapé das listas: total, itens por página e navegação.
 * No celular mostra "Página X de Y" no lugar dos números.
 * A escolha de itens por página fica guardada na sessão e vale para todas as listas.
 */
export default function Paginacao({
    pagina,
    apenas,
    className,
}: {
    pagina: Paginado<unknown>;
    /** Recarrega só estas props e mantém o resto da tela (ex.: texto digitado). */
    apenas?: string[];
    className?: string;
}) {
    const visita: Visita = apenas
        ? { only: apenas, preserveState: true, preserveScroll: true }
        : { preserveScroll: true };

    if (pagina.total === 0) {
        return null;
    }

    // O primeiro e o último item de "links" são "Anterior" e "Próxima".
    const numeros = pagina.links.slice(1, -1);

    function mudarPorPagina(valor: string) {
        const url = new URL(window.location.href);
        url.searchParams.set('por_pagina', valor);
        url.searchParams.delete('page');
        router.visit(url.pathname + url.search, visita);
    }

    return (
        <div
            className={cn(
                'flex flex-col gap-3 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between',
                className,
            )}
        >
            <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                <span>
                    {pagina.from}–{pagina.to} de {pagina.total}
                </span>
                {pagina.total > OPCOES[0] && (
                    <label className="flex items-center gap-2">
                        <select
                            value={pagina.per_page}
                            onChange={(e) => mudarPorPagina(e.target.value)}
                            aria-label="Itens por página"
                            className="h-8 rounded-md border border-input bg-transparent px-2 text-sm text-foreground shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        >
                            {OPCOES.map((n) => (
                                <option key={n} value={n}>
                                    {n}
                                </option>
                            ))}
                        </select>
                        por página
                    </label>
                )}
            </div>

            {pagina.last_page > 1 && (
                <nav
                    aria-label="Paginação"
                    className="flex items-center justify-between gap-1 sm:justify-end"
                >
                    <div className="flex gap-1">
                        <Botao
                            visita={visita}
                            href={
                                pagina.current_page > 1
                                    ? pagina.first_page_url
                                    : null
                            }
                            rotulo="Primeira página"
                        >
                            <ChevronsLeft />
                        </Botao>
                        <Botao
                            visita={visita}
                            href={pagina.prev_page_url}
                            rotulo="Anterior"
                        >
                            <ChevronLeft />
                        </Botao>
                    </div>

                    <span className="px-2 sm:hidden">
                        Página {pagina.current_page} de {pagina.last_page}
                    </span>

                    <div className="hidden gap-1 sm:flex">
                        {numeros.map((l, i) =>
                            l.url === null ? (
                                <span
                                    key={`reticencias-${i}`}
                                    className="flex w-8 items-center justify-center"
                                >
                                    …
                                </span>
                            ) : (
                                <Button
                                    key={l.label}
                                    variant={l.active ? 'default' : 'outline'}
                                    size="sm"
                                    className="min-w-8 px-2"
                                    asChild
                                >
                                    <Link
                                        href={l.url}
                                        {...visita}
                                        aria-current={
                                            l.active ? 'page' : undefined
                                        }
                                    >
                                        {l.label}
                                    </Link>
                                </Button>
                            ),
                        )}
                    </div>

                    <div className="flex gap-1">
                        <Botao
                            visita={visita}
                            href={pagina.next_page_url}
                            rotulo="Próxima"
                        >
                            <ChevronRight />
                        </Botao>
                        <Botao
                            visita={visita}
                            href={
                                pagina.current_page < pagina.last_page
                                    ? pagina.last_page_url
                                    : null
                            }
                            rotulo="Última página"
                        >
                            <ChevronsRight />
                        </Botao>
                    </div>
                </nav>
            )}
        </div>
    );
}

function Botao({
    href,
    rotulo,
    visita,
    children,
}: {
    href: string | null;
    rotulo: string;
    visita: Visita;
    children: ReactNode;
}) {
    if (!href) {
        return (
            <Button
                variant="outline"
                size="icon"
                className="size-8 max-md:size-11"
                disabled
                aria-label={rotulo}
            >
                {children}
            </Button>
        );
    }

    return (
        <Button
            variant="outline"
            size="icon"
            className="size-8 max-md:size-11"
            asChild
            title={rotulo}
        >
            <Link href={href} {...visita} aria-label={rotulo}>
                {children}
            </Link>
        </Button>
    );
}
