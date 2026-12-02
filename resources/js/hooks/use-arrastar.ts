import { useEffect, useRef, useState } from 'react';
import type { PointerEvent as ReactPointerEvent } from 'react';

/** Arraste em andamento: quem está sendo levado, onde está o ponteiro e o alvo debaixo dele. */
export type Arraste = { id: number; x: number; y: number; alvo: string | null };

type Inicio = {
    id: number;
    x: number;
    y: number;
    toque: boolean;
    ativo: boolean;
    timer?: number;
};

/** Com o mouse, o arraste começa depois de mover alguns pixels (um clique simples continua sendo clique). */
const DISTANCIA_MOUSE = 5;
/** No celular, tocar e segurar começa o arraste; mover o dedo antes disso rola a página normalmente. */
const ESPERA_TOQUE = 250;
const TOLERANCIA_TOQUE = 8;

/** Elemento solto embaixo do ponteiro com o atributo data-alvo (ex.: "l:2-3" ou "fora"). */
function alvoEm(x: number, y: number): string | null {
    const el = document
        .elementFromPoint(x, y)
        ?.closest<HTMLElement>('[data-alvo]');

    return el?.dataset.alvo ?? null;
}

/**
 * Arrastar e soltar com Pointer Events, sem biblioteca: funciona com mouse e com o dedo.
 * - Arrastáveis: `onPointerDown={iniciar(id)}`.
 * - Alvos: atributo `data-alvo`.
 * - Depois de um arraste, `cliqueIgnorado()` evita que o clique de soltar dispare a ação de toque.
 */
export function useArrastar(
    soltar: (id: number, alvo: string) => void,
    habilitado: boolean,
) {
    const [arraste, setArraste] = useState<Arraste | null>(null);
    const inicio = useRef<Inicio | null>(null);
    const ignorarClique = useRef(false);
    const aoSoltar = useRef(soltar);

    useEffect(() => {
        aoSoltar.current = soltar;
    }, [soltar]);

    useEffect(() => {
        if (!habilitado) {
            return;
        }

        const mover = (e: PointerEvent) => {
            const i = inicio.current;

            if (!i) {
                return;
            }

            if (!i.ativo) {
                const distancia = Math.hypot(e.clientX - i.x, e.clientY - i.y);

                if (i.toque) {
                    // Moveu antes de segurar: é rolagem, não arraste.
                    if (distancia > TOLERANCIA_TOQUE) {
                        window.clearTimeout(i.timer);
                        inicio.current = null;
                    }

                    return;
                }

                if (distancia < DISTANCIA_MOUSE) {
                    return;
                }

                i.ativo = true;
            }

            setArraste({
                id: i.id,
                x: e.clientX,
                y: e.clientY,
                alvo: alvoEm(e.clientX, e.clientY),
            });
        };

        const terminar = (e: PointerEvent) => {
            const i = inicio.current;
            inicio.current = null;

            if (!i) {
                return;
            }

            window.clearTimeout(i.timer);

            if (i.ativo) {
                // O navegador dispara um clique logo depois de soltar; ele não deve contar como toque.
                ignorarClique.current = true;
                window.setTimeout(() => (ignorarClique.current = false), 50);

                const alvo =
                    e.type === 'pointerup'
                        ? alvoEm(e.clientX, e.clientY)
                        : null;

                if (alvo) {
                    aoSoltar.current(i.id, alvo);
                }
            }

            setArraste(null);
        };

        // Durante o arraste com o dedo, a página não rola.
        const travarRolagem = (e: TouchEvent) => {
            if (inicio.current?.ativo) {
                e.preventDefault();
            }
        };

        window.addEventListener('pointermove', mover);
        window.addEventListener('pointerup', terminar);
        window.addEventListener('pointercancel', terminar);
        window.addEventListener('touchmove', travarRolagem, { passive: false });

        return () => {
            window.removeEventListener('pointermove', mover);
            window.removeEventListener('pointerup', terminar);
            window.removeEventListener('pointercancel', terminar);
            window.removeEventListener('touchmove', travarRolagem);
        };
    }, [habilitado]);

    const iniciar = (id: number) => (e: ReactPointerEvent) => {
        if (!habilitado || e.button !== 0) {
            return;
        }

        const i: Inicio = {
            id,
            x: e.clientX,
            y: e.clientY,
            toque: e.pointerType !== 'mouse',
            ativo: false,
        };

        if (i.toque) {
            i.timer = window.setTimeout(() => {
                if (inicio.current !== i) {
                    return;
                }

                i.ativo = true;
                setArraste({ id, x: i.x, y: i.y, alvo: null });
                navigator.vibrate?.(15);
            }, ESPERA_TOQUE);
        }

        inicio.current = i;
    };

    return {
        arraste,
        iniciar,
        cliqueIgnorado: () => ignorarClique.current,
    };
}
