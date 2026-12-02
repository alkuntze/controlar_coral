/** Telefone salvo como 5551999998888 → (51) 99999-8888. */
export function formatarTelefone(telefone: string | null): string {
    if (!telefone) {
        return '';
    }

    const local = telefone.startsWith('55') ? telefone.slice(2) : telefone;
    const ddd = local.slice(0, 2);
    const numero = local.slice(2);

    if (numero.length === 9) {
        return `(${ddd}) ${numero.slice(0, 5)}-${numero.slice(5)}`;
    }

    if (numero.length === 8) {
        return `(${ddd}) ${numero.slice(0, 4)}-${numero.slice(4)}`;
    }

    return telefone;
}

/** Data ISO (2024-03-01) → 01/03/2024. */
export function formatarData(data: string | null): string {
    if (!data) {
        return '';
    }

    const [ano, mes, dia] = data.slice(0, 10).split('-');

    return `${dia}/${mes}/${ano}`;
}

const diaDaSemana = new Intl.DateTimeFormat('pt-BR', {
    weekday: 'short',
    timeZone: 'UTC',
});

/** Data ISO (2026-12-03) → "qui, 03/12/2026". */
export function formatarDataComDia(data: string | null): string {
    if (!data) {
        return '';
    }

    const dia = diaDaSemana
        .format(new Date(`${data.slice(0, 10)}T00:00:00Z`))
        .replace('.', '');

    return `${dia}, ${formatarData(data)}`;
}

/** "19:30" e "21:30" → "19:30–21:30". */
export function formatarHorario(
    inicio: string | null,
    fim: string | null,
): string {
    if (!inicio) {
        return '';
    }

    return fim ? `${inicio}–${fim}` : inicio;
}
