import { Head, Link } from '@inertiajs/react';
import {
    Copy,
    Download,
    ExternalLink,
    LoaderCircle,
    Printer,
    Share2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import Heading from '@/components/heading';
import type { PaginaInscricao } from '@/components/inscricao/molde';
import InscricoesAbas from '@/components/inscricoes-abas';
import { Button } from '@/components/ui/button';
import { usePermissoes } from '@/hooks/use-permissoes';
import AppLayout from '@/layouts/app-layout';
import { avisarErro, avisarSucesso } from '@/lib/alertas';
import {
    baixarArquivo,
    compartilharArquivo,
    podeCompartilhar,
} from '@/lib/arquivos';
import { formatarDiaEMes } from '@/lib/formatos';
import { gerarArte, gerarQrPng, gerarQrSvg } from '@/lib/qrcode';
import type { Formato } from '@/lib/qrcode';
import { copiarTexto } from '@/lib/whatsapp';
import { divulgacao, index } from '@/routes/inscricoes';
import { edit as editarPagina } from '@/routes/inscricoes/pagina';
import type { BreadcrumbItem } from '@/types';

type Props = {
    link: string;
    /** Falso enquanto o domínio público não está configurado no servidor. */
    definitivo: boolean;
    matriz: string[];
    coral: string;
    slug: string;
    ano: number | null;
    encerra_em: string | null;
    pagina: PaginaInscricao;
};

const ARTES: {
    formato: Formato;
    titulo: string;
    uso: string;
}[] = [
    {
        formato: 'story',
        titulo: 'Story',
        uso: 'Instagram, Facebook e status do WhatsApp',
    },
    { formato: 'post', titulo: 'Post', uso: 'Feed do Instagram e Facebook' },
    {
        formato: 'cartaz',
        titulo: 'Cartaz A4',
        uso: 'Mural e entrada da igreja',
    },
];

type Imagem = { arquivo: File; url: string };

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Inscrições', href: index() },
    { title: 'Divulgação', href: divulgacao() },
];

/** Imprime só a imagem, em A4 sem margem. */
function imprimirCartaz(url: string): void {
    const quadro = document.createElement('iframe');
    quadro.style.cssText =
        'position:fixed;width:0;height:0;border:0;visibility:hidden';
    quadro.srcdoc = `<style>@page{size:A4;margin:0}body{margin:0}img{display:block;width:210mm;height:296.5mm}</style><img src="${url}" alt="">`;
    quadro.onload = () => {
        const janela = quadro.contentWindow!;
        janela.onafterprint = () => quadro.remove();
        janela.focus();
        janela.print();
    };
    document.body.appendChild(quadro);
}

export default function Divulgacao({
    link,
    definitivo,
    matriz,
    coral,
    slug,
    ano,
    encerra_em,
    pagina,
}: Props) {
    const { pode } = usePermissoes();
    const [qr, setQr] = useState<string | null>(null);
    const [artes, setArtes] = useState<Partial<Record<Formato, Imagem>>>({});

    useEffect(() => {
        let ativo = true;
        const urls: string[] = [];

        const gerar = async () => {
            const svg = await gerarQrSvg({
                matriz,
                cor: pagina.cor,
                logo: pagina.logo,
            });

            if (ativo) {
                setQr(svg);
            }

            for (const { formato } of ARTES) {
                const blob = await gerarArte(formato, {
                    matriz,
                    cor: pagina.cor,
                    logo: pagina.logo,
                    foto: pagina.fundo,
                    foco: pagina.foco,
                    coral,
                    chamada: pagina.chamada,
                    prazo: encerra_em
                        ? `Inscrições até ${formatarDiaEMes(encerra_em)}`
                        : null,
                    link,
                });

                if (!ativo) {
                    return;
                }

                const url = URL.createObjectURL(blob);
                urls.push(url);
                setArtes((a) => ({
                    ...a,
                    [formato]: {
                        arquivo: new File(
                            [blob],
                            `inscricao-${slug}-${formato}.png`,
                            { type: 'image/png' },
                        ),
                        url,
                    },
                }));
            }
        };

        gerar().catch(() => {
            if (ativo) {
                avisarErro(
                    'Não foi possível gerar as imagens. Recarregue a página.',
                );
            }
        });

        return () => {
            ativo = false;
            urls.forEach((u) => URL.revokeObjectURL(u));
        };
    }, [matriz, pagina, coral, encerra_em, link, slug]);

    const opcoes = { matriz, cor: pagina.cor, logo: pagina.logo };

    const baixarPng = async (fundo: 'branco' | 'transparente') => {
        try {
            const blob = await gerarQrPng({ ...opcoes, fundo });
            baixarArquivo(
                new File(
                    [blob],
                    `qrcode-${slug}${fundo === 'transparente' ? '-transparente' : ''}.png`,
                    { type: 'image/png' },
                ),
            );
        } catch {
            avisarErro('Não foi possível gerar o QR Code.');
        }
    };

    const compartilhar = (arquivo: File) =>
        compartilharArquivo(arquivo, `${pagina.chamada}: ${link}`).catch(() =>
            avisarErro('Não foi possível compartilhar. Baixe a imagem.'),
        );

    const copiar = () =>
        copiarTexto(link)
            ? avisarSucesso('Link copiado.')
            : avisarErro('Selecione o link e copie.');

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Divulgação" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Divulgação e QR Code"
                    description="Link e imagens para as redes sociais e a equipe de comunicação"
                />
                <InscricoesAbas atual="divulgacao" />

                {!definitivo && (
                    <p className="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">
                        Este link ainda não é o definitivo: falta configurar o
                        domínio público no servidor. Não imprima nem publique o
                        QR Code por enquanto.
                    </p>
                )}
                {ano === null && (
                    <p className="rounded-lg border p-4 text-sm">
                        Não há período de inscrição aberto nem agendado. Quem
                        abrir o link verá que as inscrições estão encerradas.
                    </p>
                )}

                <section className="grid gap-6 rounded-lg border p-4 sm:grid-cols-[14rem_minmax(0,1fr)]">
                    <div className="flex aspect-square items-center justify-center rounded-md border bg-white p-1">
                        {qr ? (
                            <img
                                src={`data:image/svg+xml;charset=utf-8,${encodeURIComponent(qr)}`}
                                alt={`QR Code de ${link}`}
                                className="size-full"
                            />
                        ) : (
                            <LoaderCircle className="animate-spin text-neutral-400" />
                        )}
                    </div>
                    <div className="space-y-5">
                        <div className="space-y-2">
                            <h3 className="font-medium">Link da inscrição</h3>
                            <p className="break-all select-all">{link}</p>
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={copiar}
                                >
                                    <Copy /> Copiar link
                                </Button>
                                <Button variant="outline" size="sm" asChild>
                                    <a
                                        href={link}
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <ExternalLink /> Abrir página
                                    </a>
                                </Button>
                            </div>
                        </div>
                        <div className="space-y-2">
                            <h3 className="font-medium">Só o QR Code</h3>
                            <p className="text-sm text-muted-foreground">
                                Para a equipe montar as próprias artes. Use
                                sempre sobre fundo claro.
                            </p>
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    size="sm"
                                    onClick={() => baixarPng('branco')}
                                >
                                    <Download /> PNG
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => baixarPng('transparente')}
                                >
                                    <Download /> PNG transparente
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={!qr}
                                    onClick={() =>
                                        qr &&
                                        baixarArquivo(
                                            new File(
                                                [qr],
                                                `qrcode-${slug}.svg`,
                                                {
                                                    type: 'image/svg+xml',
                                                },
                                            ),
                                        )
                                    }
                                >
                                    <Download /> SVG
                                </Button>
                            </div>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            O endereço não muda de um ano para o outro, então o
                            mesmo QR Code continua valendo.
                        </p>
                    </div>
                </section>

                <section className="space-y-4">
                    <div>
                        <h3 className="font-medium">Artes prontas</h3>
                        <p className="text-sm text-muted-foreground">
                            Usam a foto, o logo, a cor e a chamada da página de
                            inscrição.{' '}
                            {pode('inscricoes.configurar') && (
                                <Link
                                    href={editarPagina()}
                                    className="underline underline-offset-4"
                                >
                                    Editar página
                                </Link>
                            )}
                        </p>
                    </div>
                    <div className="grid items-end gap-6 sm:grid-cols-3">
                        {ARTES.map(({ formato, titulo, uso }) => {
                            const arte = artes[formato];

                            return (
                                <div key={formato} className="space-y-3">
                                    {arte ? (
                                        <img
                                            src={arte.url}
                                            alt={`Arte: ${titulo}`}
                                            className="max-h-[28rem] rounded-md border"
                                        />
                                    ) : (
                                        <div className="flex h-72 items-center justify-center rounded-md border">
                                            <LoaderCircle className="animate-spin text-muted-foreground" />
                                        </div>
                                    )}
                                    <div>
                                        <p className="font-medium">{titulo}</p>
                                        <p className="text-sm text-muted-foreground">
                                            {uso}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={!arte}
                                            onClick={() =>
                                                arte &&
                                                baixarArquivo(arte.arquivo)
                                            }
                                        >
                                            <Download /> Baixar
                                        </Button>
                                        {formato === 'cartaz' && (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                disabled={!arte}
                                                onClick={() =>
                                                    arte &&
                                                    imprimirCartaz(arte.url)
                                                }
                                            >
                                                <Printer /> Imprimir ou PDF
                                            </Button>
                                        )}
                                        {arte &&
                                            podeCompartilhar(arte.arquivo) && (
                                                <Button
                                                    size="sm"
                                                    onClick={() =>
                                                        compartilhar(
                                                            arte.arquivo,
                                                        )
                                                    }
                                                >
                                                    <Share2 /> Compartilhar
                                                </Button>
                                            )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
