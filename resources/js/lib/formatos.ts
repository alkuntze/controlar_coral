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

/**
 * Máscara de telefone enquanto digita: 49999042632 → (49) 99904-2632.
 * Aceita número colado com DDI (+55 49 99904-2632) e fixo de 8 dígitos ((49) 3333-4444).
 */
export function mascararTelefone(valor: string): string {
    let digitos = valor.replace(/\D/g, '');

    if (digitos.length > 11 && digitos.startsWith('55')) {
        digitos = digitos.slice(2);
    }

    digitos = digitos.slice(0, 11);

    if (digitos.length <= 2) {
        return digitos.length ? `(${digitos}` : '';
    }

    const ddd = digitos.slice(0, 2);
    const numero = digitos.slice(2);

    if (numero.length <= 4) {
        return `(${ddd}) ${numero}`;
    }

    // Até 8 dígitos o hífen fica depois do 4º; com 9 (celular), depois do 5º.
    const corte = numero.length === 9 ? 5 : 4;

    return `(${ddd}) ${numero.slice(0, corte)}-${numero.slice(corte)}`;
}

/** 1536000 → "1,5 MB". */
export function formatarTamanho(bytes: number): string {
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toLocaleString('pt-BR', { maximumFractionDigits: 1 })} MB`;
}

/** Data ISO (2027-02-28) → "28 de fevereiro". */
export function formatarDiaEMes(data: string): string {
    return new Intl.DateTimeFormat('pt-BR', {
        day: 'numeric',
        month: 'long',
        timeZone: 'UTC',
    }).format(new Date(`${data.slice(0, 10)}T00:00:00Z`));
}
