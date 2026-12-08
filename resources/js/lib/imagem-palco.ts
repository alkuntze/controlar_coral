import { nomeCurto } from '@/lib/naipes';

export type LugarImagem = { nome: string; sigla: string; detalhe: string };

type Dados = {
    coral: string;
    titulo: string;
    subtitulo: string;
    fileiras: number;
    colunas: number;
    /** "fileira-coluna" → quem está no lugar. */
    lugares: Record<string, LugarImagem>;
};

/** Mesmas cores do mapa na tela e da folha impressa (fundo e borda por naipe). */
const cores: Record<string, [string, string]> = {
    S: ['#ffe4e6', '#fda4af'],
    C: ['#fef3c7', '#fcd34d'],
    A: ['#fef3c7', '#fcd34d'],
    T: ['#e0f2fe', '#7dd3fc'],
    B: ['#d1fae5', '#6ee7b7'],
};

const FONTE = '"Instrument Sans", ui-sans-serif, system-ui, sans-serif';
const MARGEM = 32;

/** Corta o texto com reticências para caber na largura. */
function caber(ctx: CanvasRenderingContext2D, texto: string, largura: number) {
    if (ctx.measureText(texto).width <= largura) {
        return texto;
    }

    let corte = texto;

    while (corte.length > 1 && ctx.measureText(`${corte}…`).width > largura) {
        corte = corte.slice(0, -1);
    }

    return `${corte}…`;
}

function retangulo(
    ctx: CanvasRenderingContext2D,
    x: number,
    y: number,
    l: number,
    a: number,
) {
    ctx.beginPath();
    ctx.roundRect(x, y, l, a, 10);
}

/**
 * Desenha o mapa do palco num PNG (para mandar no WhatsApp), com o fundo do palco em cima e o público embaixo,
 * como na tela e na folha impressa.
 */
export async function gerarImagemPalco(dados: Dados): Promise<Blob> {
    await document.fonts.ready;

    const escala = 2;
    // Mapa largo (muitas colunas) fica com células mais estreitas, para a imagem caber melhor na tela do celular.
    const CELULA = {
        largura: dados.colunas > 10 ? 130 : 190,
        altura: 72,
        folga: dados.colunas > 10 ? 6 : 8,
    };
    const gradeL =
        dados.colunas * CELULA.largura + (dados.colunas - 1) * CELULA.folga;
    const gradeA =
        dados.fileiras * CELULA.altura + (dados.fileiras - 1) * CELULA.folga;
    const largura = Math.max(gradeL, 560) + MARGEM * 2;
    const topo = MARGEM + 100;
    const altura = topo + 28 + gradeA + 28 + 40;

    const canvas = document.createElement('canvas');
    canvas.width = largura * escala;
    canvas.height = altura * escala;
    const ctx = canvas.getContext('2d')!;
    ctx.scale(escala, escala);

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, largura, altura);

    // Cabeçalho
    ctx.textBaseline = 'alphabetic';
    ctx.fillStyle = '#6b7280';
    ctx.font = `600 13px ${FONTE}`;
    ctx.fillText(dados.coral.toUpperCase(), MARGEM, MARGEM + 12);
    ctx.fillStyle = '#111827';
    ctx.font = `600 26px ${FONTE}`;
    ctx.fillText(
        caber(ctx, `Mapa do palco · ${dados.titulo}`, largura - MARGEM * 2),
        MARGEM,
        MARGEM + 46,
    );
    ctx.fillStyle = '#374151';
    ctx.font = `400 16px ${FONTE}`;
    ctx.fillText(dados.subtitulo, MARGEM, MARGEM + 72);

    const x0 = (largura - gradeL) / 2;
    const legenda = (texto: string, y: number) => {
        ctx.fillStyle = '#6b7280';
        ctx.font = `600 12px ${FONTE}`;
        ctx.textAlign = 'center';
        ctx.fillText(texto.toUpperCase(), largura / 2, y);
        ctx.textAlign = 'left';
    };

    legenda('Fundo do palco', topo + 14);

    // Fileira 1 = frente: fica embaixo, perto do público.
    for (let f = dados.fileiras; f >= 1; f--) {
        const y =
            topo + 28 + (dados.fileiras - f) * (CELULA.altura + CELULA.folga);

        for (let c = 1; c <= dados.colunas; c++) {
            const x = x0 + (c - 1) * (CELULA.largura + CELULA.folga);
            const lugar = dados.lugares[`${f}-${c}`];

            retangulo(ctx, x, y, CELULA.largura, CELULA.altura);

            if (!lugar) {
                ctx.setLineDash([5, 4]);
                ctx.strokeStyle = '#d1d5db';
                ctx.lineWidth = 1;
                ctx.stroke();
                ctx.setLineDash([]);
                continue;
            }

            const [fundo, borda] = cores[lugar.sigla.toUpperCase()] ?? [
                '#f5f5f5',
                '#d4d4d4',
            ];
            ctx.fillStyle = fundo;
            ctx.fill();
            ctx.strokeStyle = borda;
            ctx.lineWidth = 1.5;
            ctx.stroke();

            const util = CELULA.largura - 16;
            ctx.textAlign = 'center';
            ctx.fillStyle = '#111827';
            ctx.font = `600 16px ${FONTE}`;
            const nome =
                ctx.measureText(lugar.nome).width <= util
                    ? lugar.nome
                    : caber(ctx, nomeCurto(lugar.nome), util);
            ctx.fillText(nome, x + CELULA.largura / 2, y + 32);
            ctx.fillStyle = '#4b5563';
            ctx.font = `400 13px ${FONTE}`;
            ctx.fillText(
                caber(ctx, lugar.detalhe, util),
                x + CELULA.largura / 2,
                y + 54,
            );
            ctx.textAlign = 'left';
        }
    }

    legenda('Frente · público', topo + 28 + gradeA + 22);

    return new Promise((resolve, reject) =>
        canvas.toBlob(
            (blob) =>
                blob ? resolve(blob) : reject(new Error('Imagem não gerada')),
            'image/png',
        ),
    );
}
