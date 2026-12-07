export type Idade = { anos: number; meses: number; dias: number };

function diasNoMes(ano: number, mes: number): number {
    // Dia 0 do mês seguinte = último dia deste mês (mes de 1 a 12).
    return new Date(Date.UTC(ano, mes, 0)).getUTCDate();
}

/**
 * Idade exata entre o nascimento e a data de referência (ambas aaaa-mm-dd).
 *
 * Conta meses inteiros de calendário a partir do nascimento e os dias que sobram.
 * Quando o mês de destino não tem o dia do nascimento (31 → abril, 29/02 → ano comum),
 * vale o último dia do mês: quem nasceu em 29/02 completa ano em 28/02.
 * Só usa datas, sem horas, para o horário de verão e o fuso não mudarem o resultado.
 *
 * É só a prévia do formulário: a conta oficial (lista, ficha, CSV e impressão) é a de
 * App\Support\Idade, com os mesmos casos em tests/Unit/IdadeTest.php. Mudou lá, mude aqui.
 */
export function calcularIdade(
    nascimento: string,
    referencia: string,
): Idade | null {
    const [na, nm, nd] = nascimento.slice(0, 10).split('-').map(Number);
    const [ra, rm, rd] = referencia.slice(0, 10).split('-').map(Number);

    if ([na, nm, nd, ra, rm, rd].some((n) => !Number.isInteger(n))) {
        return null;
    }

    const nasc = Date.UTC(na, nm - 1, nd);
    const ref = Date.UTC(ra, rm - 1, rd);

    if (ref < nasc) {
        return null;
    }

    // Meses completos: diferença de calendário, menos um se o "mesversário" deste mês ainda não chegou.
    let meses = (ra - na) * 12 + (rm - nm);
    const diaDoMesversario = Math.min(nd, diasNoMes(ra, rm));

    if (rd < diaDoMesversario) {
        meses--;
    }

    // Data em que os meses completos fecham (com o dia ajustado ao tamanho do mês).
    const totalMeses = nm - 1 + meses;
    const anoBase = na + Math.floor(totalMeses / 12);
    const mesBase = (totalMeses % 12) + 1;
    const base = Date.UTC(
        anoBase,
        mesBase - 1,
        Math.min(nd, diasNoMes(anoBase, mesBase)),
    );

    return {
        anos: Math.floor(meses / 12),
        meses: meses % 12,
        dias: Math.round((ref - base) / 86_400_000),
    };
}

/** Data de hoje no aparelho de quem usa, em aaaa-mm-dd. */
export function hojeIso(): string {
    const hoje = new Date();
    const mes = String(hoje.getMonth() + 1).padStart(2, '0');
    const dia = String(hoje.getDate()).padStart(2, '0');

    return `${hoje.getFullYear()}-${mes}-${dia}`;
}

function plural(n: number, singular: string, plural: string): string {
    return `${n} ${n === 1 ? singular : plural}`;
}

/** "52 anos, 1 mês e 13 dias". Vazio sem data ou com data no futuro. */
export function formatarIdade(
    nascimento: string | null | undefined,
    referencia: string = hojeIso(),
): string {
    const idade = nascimento ? calcularIdade(nascimento, referencia) : null;

    if (!idade) {
        return '';
    }

    return `${plural(idade.anos, 'ano', 'anos')}, ${plural(idade.meses, 'mês', 'meses')} e ${plural(idade.dias, 'dia', 'dias')}`;
}
