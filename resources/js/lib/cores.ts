/** Contas de contraste (WCAG) para a cor que cada coral escolhe funcionar em qualquer lugar. */

type Rgb = [number, number, number];

const PRETO = '#14181b';
const BRANCO = '#ffffff';

function paraRgb(hex: string): Rgb {
    const n = parseInt(hex.slice(1), 16);

    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

function paraHex(rgb: Rgb): string {
    return `#${rgb.map((v) => Math.round(v).toString(16).padStart(2, '0')).join('')}`;
}

function luminancia(hex: string): number {
    const [r, g, b] = paraRgb(hex).map((v) => {
        const c = v / 255;

        return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

export function contraste(a: string, b: string): number {
    const [maior, menor] = [luminancia(a), luminancia(b)].sort((x, y) => y - x);

    return (maior + 0.05) / (menor + 0.05);
}

/** Mistura `a` com `b` (0 = só a, 1 = só b). */
export function misturar(a: string, b: string, quanto: number): string {
    const [x, y] = [paraRgb(a), paraRgb(b)];

    return paraHex(x.map((v, i) => v + (y[i] - v) * quanto) as Rgb);
}

/** Texto claro ou escuro, o que se lê melhor sobre a cor. */
export function textoSobre(cor: string): string {
    return contraste(cor, BRANCO) >= contraste(cor, PRETO) ? BRANCO : PRETO;
}

/** A mesma cor, escurecida só o necessário para ter esse contraste com o branco. */
export function escurecerAte(cor: string, minimo: number): string {
    let atual = cor;

    for (let i = 1; i <= 20 && contraste(atual, BRANCO) < minimo; i++) {
        atual = misturar(cor, '#000000', i / 20);
    }

    return atual;
}
