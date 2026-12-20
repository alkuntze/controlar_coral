import '../../css/inscricao.css';
import { escurecerAte, misturar } from '@/lib/cores';
import { carregarImagem, tomDoLogo } from '@/lib/imagem';

/**
 * Desenho do QR Code de inscrição e das artes de divulgação. O código em si (a matriz) vem do servidor.
 * Regras para a leitura nunca falhar: sempre escuro sobre claro, margem de 4 pontos e logo pequeno.
 */

const MARGEM = 4;
/** Parte da largura ocupada pelo logo (a correção de erro no nível H aguenta bem mais). */
const LOGO = 0.22;

export type OpcoesQr = {
    matriz: string[];
    cor: string;
    logo?: string | null;
    fundo?: 'branco' | 'transparente';
};

/** Cor do código: a do coral, escurecida se for clara demais para os leitores. */
export function corDoQr(cor: string): string {
    return escurecerAte(cor, 7);
}

async function comoDataUrl(url: string): Promise<string> {
    const blob = await (await fetch(url)).blob();

    return new Promise((resolve, reject) => {
        const leitor = new FileReader();
        leitor.onload = () => resolve(leitor.result as string);
        leitor.onerror = () => reject(leitor.error);
        leitor.readAsDataURL(blob);
    });
}

/** Olho do canto: anel e miolo arredondados. */
function olho(x: number, y: number): string {
    return (
        `<rect x="${x + 0.5}" y="${y + 0.5}" width="6" height="6" rx="1.6" fill="none" stroke="currentColor" stroke-width="1"/>` +
        `<rect x="${x + 2}" y="${y + 2}" width="3" height="3" rx="0.8" fill="currentColor"/>`
    );
}

/** Marca de alinhamento, perto do canto sem olho: inteira, ajuda a leitura com a câmera inclinada. */
function alinhamento(p: number): string {
    return (
        `<rect x="${p + 0.5}" y="${p + 0.5}" width="4" height="4" rx="1" fill="none" stroke="currentColor" stroke-width="1"/>` +
        `<rect x="${p + 2}" y="${p + 2}" width="1" height="1" rx="0.3" fill="currentColor"/>`
    );
}

export async function gerarQrSvg({
    matriz,
    cor,
    logo,
    fundo = 'branco',
}: OpcoesQr): Promise<string> {
    const n = matriz.length;
    const tamanho = n + MARGEM * 2;
    const escura = corDoQr(cor);

    let furoL = 0;
    let furoA = 0;
    let centro = '';

    if (logo) {
        const dados = await comoDataUrl(logo);
        const img = await carregarImagem(dados);
        const proporcao = img.naturalWidth / img.naturalHeight;
        const maior = n * LOGO;
        const l = proporcao >= 1 ? maior : maior * proporcao;
        const a = proporcao >= 1 ? maior / proporcao : maior;
        furoL = l + 1.6;
        furoA = a + 1.6;
        const meio = tamanho / 2;
        const claro = tomDoLogo(img) === 'claro';

        // Logo claro sumiria no branco: ganha uma placa na cor do coral.
        centro =
            (claro
                ? `<rect x="${meio - furoL / 2 + 0.3}" y="${meio - furoA / 2 + 0.3}" width="${furoL - 0.6}" height="${furoA - 0.6}" rx="1" fill="${escura}"/>`
                : '') +
            `<image href="${dados}" x="${meio - l / 2}" y="${meio - a / 2}" width="${l}" height="${a}" preserveAspectRatio="xMidYMid meet"/>`;
    }

    const noOlho = (x: number, y: number) =>
        (x < 7 && y < 7) || (x >= n - 7 && y < 7) || (x < 7 && y >= n - 7);
    // De 25 a 41 pontos há uma marca só. Nos maiores há várias, desenhadas com os pontos comuns.
    const umaMarca = n >= 25 && n < 45;
    const naMarca = (x: number, y: number) =>
        umaMarca && x >= n - 9 && x < n - 4 && y >= n - 9 && y < n - 4;
    const noFuro = (x: number, y: number) =>
        furoL > 0 &&
        Math.abs(x + 0.5 - n / 2) < furoL / 2 + 0.2 &&
        Math.abs(y + 0.5 - n / 2) < furoA / 2 + 0.2;
    const escuro = (x: number, y: number) =>
        x >= 0 &&
        y >= 0 &&
        x < n &&
        y < n &&
        matriz[y][x] === '1' &&
        !noOlho(x, y) &&
        !naMarca(x, y) &&
        !noFuro(x, y);

    // Pontos redondos que se juntam aos vizinhos, formando traços contínuos.
    // Tudo desenhado no mesmo sentido (horário): sentidos opostos abririam furos onde se sobrepõem.
    let pontos = '';

    for (let y = 0; y < n; y++) {
        for (let x = 0; x < n; x++) {
            if (!escuro(x, y)) {
                continue;
            }

            const [px, py] = [x + MARGEM, y + MARGEM];
            pontos += `M${px} ${py + 0.5}a.5 .5 0 1 1 1 0a.5 .5 0 1 1-1 0z`;
            const direita = escuro(x + 1, y);
            const abaixo = escuro(x, y + 1);

            if (direita) {
                pontos += `M${px + 0.5} ${py}h1v1h-1z`;
            }

            if (abaixo) {
                pontos += `M${px} ${py + 0.5}h1v1h-1z`;
            }

            if (direita && abaixo && escuro(x + 1, y + 1)) {
                pontos += `M${px + 0.5} ${py + 0.5}h1v1h-1z`;
            }
        }
    }

    return (
        `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${tamanho} ${tamanho}" width="1024" height="1024" color="${escura}">` +
        (fundo === 'branco'
            ? `<rect width="${tamanho}" height="${tamanho}" fill="#ffffff"/>`
            : '') +
        `<path d="${pontos}" fill="currentColor"/>` +
        olho(MARGEM, MARGEM) +
        olho(MARGEM + n - 7, MARGEM) +
        olho(MARGEM, MARGEM + n - 7) +
        (umaMarca ? alinhamento(MARGEM + n - 9) : '') +
        centro +
        '</svg>'
    );
}

function svgComoImagem(svg: string): Promise<HTMLImageElement> {
    return carregarImagem(
        `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`,
    );
}

function paraPng(canvas: HTMLCanvasElement): Promise<Blob> {
    return new Promise((resolve, reject) =>
        canvas.toBlob(
            (blob) =>
                blob ? resolve(blob) : reject(new Error('Imagem não gerada')),
            'image/png',
        ),
    );
}

export async function gerarQrPng(opcoes: OpcoesQr, lado = 2000): Promise<Blob> {
    const canvas = document.createElement('canvas');
    canvas.width = lado;
    canvas.height = lado;
    canvas
        .getContext('2d')!
        .drawImage(
            await svgComoImagem(await gerarQrSvg(opcoes)),
            0,
            0,
            lado,
            lado,
        );

    return paraPng(canvas);
}

export type Formato = 'story' | 'post' | 'cartaz';

/** Tamanho em pixels: story e post das redes; cartaz A4 a 300 pontos por polegada. */
const TAMANHOS: Record<Formato, [number, number]> = {
    story: [1080, 1920],
    post: [1080, 1350],
    cartaz: [2480, 3508],
};

export type DadosArte = {
    matriz: string[];
    cor: string;
    logo: string | null;
    foto: string | null;
    foco: string;
    coral: string;
    chamada: string;
    /** "Inscrições até 28 de fevereiro". */
    prazo: string | null;
    link: string;
};

function quebrar(
    ctx: CanvasRenderingContext2D,
    texto: string,
    largura: number,
): string[] {
    const linhas: string[] = [];
    let atual = '';

    for (const palavra of texto.split(/\s+/)) {
        const teste = atual ? `${atual} ${palavra}` : palavra;

        if (atual && ctx.measureText(teste).width > largura) {
            linhas.push(atual);
            atual = palavra;
        } else {
            atual = teste;
        }
    }

    return atual ? [...linhas, atual] : linhas;
}

/** Como quebrar(), mas com linhas de tamanho parecido: nenhuma palavra sozinha no fim. */
function quebrarParelho(
    ctx: CanvasRenderingContext2D,
    texto: string,
    largura: number,
): string[] {
    const linhas = quebrar(ctx, texto, largura);

    for (let l = largura * 0.97; l > largura * 0.4; l -= largura * 0.03) {
        const tentativa = quebrar(ctx, texto, l);

        if (
            tentativa.length > linhas.length ||
            tentativa.some((t) => ctx.measureText(t).width > l)
        ) {
            break;
        }

        linhas.splice(0, linhas.length, ...tentativa);
    }

    return linhas;
}

/** Arte pronta: foto em cima; embaixo, na cor do coral, a chamada, o QR Code e o link. */
export async function gerarArte(formato: Formato, d: DadosArte): Promise<Blob> {
    const [L, A] = TAMANHOS[formato];
    // Tudo em relação à largura de 1080, para o cartaz sair igual e nítido.
    const u = L / 1080;
    const margem = 80 * u;
    const util = L - margem * 2;
    const capa = escurecerAte(d.cor, 8);
    const titulo = 'Alegreya, Georgia, serif';
    const texto = '"Alegreya Sans", system-ui, sans-serif';

    await Promise.all([
        document.fonts.load(`800 80px ${titulo}`, d.chamada),
        document.fonts.load(`700 32px ${texto}`),
        document.fonts.load(`500 32px ${texto}`),
    ]);

    const canvas = document.createElement('canvas');
    canvas.width = L;
    canvas.height = A;
    const ctx = canvas.getContext('2d')!;
    ctx.fillStyle = capa;
    ctx.fillRect(0, 0, L, A);

    // Medidas de baixo para cima: o que sobra em cima é da foto.
    const qrLado = (formato === 'post' ? 360 : 440) * u;
    let corpo = (formato === 'story' ? 112 : 96) * u;
    let linhas: string[];

    do {
        ctx.font = `800 ${corpo}px ${titulo}`;
        linhas = quebrarParelho(ctx, d.chamada, util);
        corpo -= 4 * u;
    } while (
        (linhas.length > 3 ||
            linhas.some((l) => ctx.measureText(l).width > util)) &&
        corpo > 48 * u
    );

    corpo += 4 * u;
    const rodape = A - (formato === 'story' ? 150 : 72) * u;
    const yQr = rodape - 76 * u - qrLado;
    const yTitulo = yQr - 64 * u - (linhas.length - 1) * corpo * 1.02;
    const topo = yTitulo - corpo * 0.8;

    if (d.foto) {
        const img = await carregarImagem(d.foto);
        const alturaFoto = Math.min(A, topo + 60 * u);
        const escala = Math.max(
            L / img.naturalWidth,
            alturaFoto / img.naturalHeight,
        );
        const [il, ia] = [
            img.naturalWidth * escala,
            img.naturalHeight * escala,
        ];
        const fx =
            { esquerda: 0.15, centro: 0.5, direita: 0.85 }[d.foco] ?? 0.5;
        ctx.save();
        ctx.beginPath();
        ctx.rect(0, 0, L, alturaFoto);
        ctx.clip();
        ctx.drawImage(img, (L - il) * fx, (alturaFoto - ia) / 2, il, ia);
        const veu = ctx.createLinearGradient(0, 0, 0, alturaFoto);
        veu.addColorStop(0, `${capa}cc`);
        veu.addColorStop(0.4, `${capa}26`);
        veu.addColorStop(0.75, `${capa}66`);
        veu.addColorStop(1, capa);
        ctx.fillStyle = veu;
        ctx.fillRect(0, 0, L, alturaFoto);
        ctx.restore();
    } else {
        // Sem foto: as quatro vozes, como na página.
        ctx.strokeStyle = misturar(capa, '#ffffff', 0.22);
        ctx.lineCap = 'round';
        const h = topo;
        [
            [0.25, 0.1, 0.42, 0.52, 3],
            [0.42, 0.3, 0.56, 0.54, 6],
            [0.62, 0.74, 0.5, 0.57, 12],
            [0.82, 0.95, 0.6, 0.61, 22],
        ].forEach(([a, b, c, e, grossura]) => {
            ctx.lineWidth = grossura * u;
            ctx.beginPath();
            ctx.moveTo(-20 * u, h * a);
            ctx.bezierCurveTo(L * 0.28, h * b, L * 0.4, h * c, L * 0.64, h * e);
            ctx.quadraticCurveTo(
                L * 0.85,
                h * (e + 0.05),
                L + 20 * u,
                h * 0.56,
            );
            ctx.stroke();
        });
    }

    // Logo (ou nome do coral) no alto.
    const yLogo = (formato === 'story' ? 150 : 72) * u;

    if (d.logo) {
        const img = await carregarImagem(d.logo);
        const escala = Math.min(
            (420 * u) / img.naturalWidth,
            (170 * u) / img.naturalHeight,
        );
        const [ll, la] = [
            img.naturalWidth * escala,
            img.naturalHeight * escala,
        ];

        if (tomDoLogo(img) === 'escuro') {
            const folga = 22 * u;
            ctx.fillStyle = '#ffffff';
            ctx.beginPath();
            ctx.roundRect(
                margem,
                yLogo,
                ll + folga * 2,
                la + folga * 2,
                16 * u,
            );
            ctx.fill();
            ctx.drawImage(img, margem + folga, yLogo + folga, ll, la);
        } else {
            ctx.drawImage(img, margem, yLogo, ll, la);
        }
    } else {
        ctx.fillStyle = '#ffffff';
        ctx.font = `700 ${44 * u}px ${texto}`;
        ctx.fillText(d.coral, margem, yLogo + 44 * u);
    }

    ctx.fillStyle = '#ffffff';
    ctx.font = `800 ${corpo}px ${titulo}`;
    linhas.forEach((linha, i) =>
        ctx.fillText(linha, margem, yTitulo + i * corpo * 1.02),
    );

    ctx.beginPath();
    ctx.roundRect(margem, yQr, qrLado, qrLado, 24 * u);
    ctx.fill();
    ctx.drawImage(
        await svgComoImagem(
            await gerarQrSvg({ matriz: d.matriz, cor: d.cor, logo: d.logo }),
        ),
        margem + 6 * u,
        yQr + 6 * u,
        qrLado - 12 * u,
        qrLado - 12 * u,
    );

    const xTexto = margem + qrLado + 48 * u;
    const larguraTexto = L - margem - xTexto;
    ctx.fillStyle = '#ffffff';
    ctx.font = `500 ${44 * u}px ${texto}`;
    let y = yQr + 44 * u;

    for (const linha of quebrar(
        ctx,
        'Aponte a câmera do celular para o código e faça a sua inscrição.',
        larguraTexto,
    )) {
        ctx.fillText(linha, xTexto, y);
        y += 52 * u;
    }

    if (d.prazo) {
        ctx.font = `700 ${44 * u}px ${texto}`;
        const linhasPrazo = quebrarParelho(ctx, d.prazo, larguraTexto);
        linhasPrazo.forEach((linha, i) =>
            ctx.fillText(
                linha,
                xTexto,
                yQr + qrLado - 10 * u - (linhasPrazo.length - 1 - i) * 52 * u,
            ),
        );
    }

    // Link por extenso, para quem não usa a câmera: encolhe até caber.
    const link = d.link.replace(/^https?:\/\//, '');
    let corpoLink = 46 * u;

    do {
        ctx.font = `700 ${corpoLink}px ${texto}`;
        corpoLink -= u;
    } while (ctx.measureText(link).width > util && corpoLink > 20 * u);

    ctx.fillText(link, margem, rodape);

    return paraPng(canvas);
}
