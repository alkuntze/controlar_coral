/** Cor de cada naipe (pela sigla), usada no mapa de palco e nas listas da escala. */
const cores: Record<string, string> = {
    S: 'border-rose-300 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-100',
    C: 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100',
    A: 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100',
    T: 'border-sky-300 bg-sky-50 text-sky-900 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-100',
    B: 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100',
};

export function corDoNaipe(sigla: string | undefined): string {
    return (
        (sigla && cores[sigla.toUpperCase()]) ||
        'border-neutral-300 bg-neutral-50 text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100'
    );
}

/** "Maria da Silva Souza" → "Maria S." (cabe na célula do palco). */
export function nomeCurto(nome: string): string {
    const partes = nome
        .split(/\s+/)
        .filter(
            (p) =>
                // Só palavras que começam com letra: "(Ludengue)" ou "-" não viram inicial.
                /^\p{L}/u.test(p) &&
                !['da', 'de', 'do', 'das', 'dos', 'e'].includes(
                    p.toLowerCase(),
                ),
        );

    if (partes.length <= 1) {
        return partes[0] ?? nome;
    }

    return `${partes[0]} ${partes[partes.length - 1][0]}.`;
}
