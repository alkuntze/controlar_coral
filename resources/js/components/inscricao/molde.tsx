import { useState } from 'react';
import type { CSSProperties, ReactNode } from 'react';
import { escurecerAte, misturar, textoSobre } from '@/lib/cores';
import { tomDoLogo } from '@/lib/imagem';
import '../../../css/inscricao.css';

export type PaginaInscricao = {
    logo: string | null;
    fundo: string | null;
    foco: string;
    cor: string;
    chamada: string;
    apoio: string | null;
    informacoes: string | null;
};

export type CoralPublico = { nome: string; local: string | null };

const FOCO: Record<string, string> = {
    esquerda: '15% 50%',
    centro: '50% 50%',
    direita: '85% 50%',
};

/** Quatro linhas, uma por voz (soprano, contralto, tenor e baixo), que se encontram. */
function Vozes() {
    return (
        <svg
            className="inscricao-vozes"
            viewBox="0 0 600 900"
            preserveAspectRatio="xMidYMid slice"
            aria-hidden
        >
            <path
                pathLength={1}
                strokeWidth={2}
                d="M-20 150 C 140 40, 250 250, 380 260 S 560 330, 640 300"
            />
            <path
                pathLength={1}
                strokeWidth={4}
                d="M-20 270 C 120 190, 260 330, 380 310 S 560 340, 640 315"
            />
            <path
                pathLength={1}
                strokeWidth={8}
                d="M-20 420 C 130 480, 230 350, 370 365 S 550 350, 640 335"
            />
            <path
                pathLength={1}
                strokeWidth={15}
                d="M-20 560 C 150 640, 220 420, 370 425 S 550 375, 640 360"
            />
        </svg>
    );
}

/** Logo na capa. Desenho escuro com fundo transparente sumiria na cor da capa: ganha uma placa branca. */
function Logo({ src, alt }: { src: string; alt: string }) {
    const [placa, setPlaca] = useState(false);

    return (
        <img
            src={src}
            alt={alt}
            className="inscricao-logo"
            data-placa={placa ? '' : undefined}
            ref={(img) => {
                if (img?.complete && img.naturalWidth) {
                    setPlaca(tomDoLogo(img) === 'escuro');
                }
            }}
            onLoad={(e) => setPlaca(tomDoLogo(e.currentTarget) === 'escuro')}
        />
    );
}

/** Variáveis de cor da página, a partir da cor do coral. */
export function coresDaPagina(cor: string): CSSProperties {
    const capa = escurecerAte(cor, 8);

    return {
        '--cor': cor,
        '--cor-texto': textoSobre(cor),
        '--cor-legivel': escurecerAte(cor, 4.5),
        '--cor-capa': capa,
        '--cor-voz': misturar(capa, '#ffffff', 0.22),
    } as CSSProperties;
}

/**
 * Tela dividida da inscrição: a capa (foto, logo e chamada) de um lado e o conteúdo do outro;
 * no celular, a capa em cima. Usada na página pública e na pré-visualização do sistema: o tamanho
 * vem do espaço disponível (container query), e não da janela.
 */
export default function MoldeInscricao({
    coral,
    pagina,
    prazo,
    altura,
    children,
}: {
    coral: CoralPublico;
    pagina: PaginaInscricao;
    /** "Inscrições até 28 de fevereiro". */
    prazo?: string | null;
    /** Altura da "janela" na pré-visualização. */
    altura?: string;
    children: ReactNode;
}) {
    return (
        <div
            className="inscricao"
            style={
                {
                    ...coresDaPagina(pagina.cor),
                    ...(altura ? { '--altura': altura } : {}),
                } as CSSProperties
            }
        >
            <div className="inscricao-divisao">
                <header
                    className="inscricao-capa"
                    data-foto={pagina.fundo ? '' : undefined}
                >
                    {pagina.fundo ? (
                        <img
                            src={pagina.fundo}
                            alt=""
                            className="inscricao-foto"
                            style={{ objectPosition: FOCO[pagina.foco] }}
                        />
                    ) : (
                        <Vozes />
                    )}

                    <div>
                        {pagina.logo ? (
                            <Logo
                                key={pagina.logo}
                                src={pagina.logo}
                                alt={coral.nome}
                            />
                        ) : (
                            <p className="text-xl font-bold">{coral.nome}</p>
                        )}
                        {coral.local && (
                            <p className={pagina.logo ? 'mt-3' : ''}>
                                {coral.local}
                            </p>
                        )}
                    </div>

                    <div className="max-w-xl space-y-4">
                        <h1>{pagina.chamada}</h1>
                        {pagina.apoio && (
                            <p className="text-xl leading-snug">
                                {pagina.apoio}
                            </p>
                        )}
                        {pagina.informacoes && (
                            <p className="whitespace-pre-line">
                                {pagina.informacoes}
                            </p>
                        )}
                        {prazo && <p className="font-bold">{prazo}</p>}
                    </div>
                </header>

                <main className="inscricao-corpo">
                    <div className="grow">{children}</div>
                    <p className="pt-12 text-center text-base text-[var(--tinta-suave)]">
                        Desenvolvido por{' '}
                        <a
                            href="https://allkbyte.com.br"
                            target="_blank"
                            rel="noopener noreferrer"
                            className="underline underline-offset-4"
                        >
                            ALLKByte Digital Solution
                        </a>
                    </p>
                </main>
            </div>
        </div>
    );
}
