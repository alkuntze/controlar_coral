import { Head, Link, router } from '@inertiajs/react';
import {
    Copy,
    ExternalLink,
    FileText,
    Headphones,
    MessageCircle,
    Pencil,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import LinkHistorico from '@/components/link-historico';
import SolistasObra from '@/components/solistas-obra';
import type { Candidato, Solista } from '@/components/solistas-obra';
import StatusObraBadge from '@/components/status-obra-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import UploadArquivoObra from '@/components/upload-arquivo-obra';
import AppLayout from '@/layouts/app-layout';
import { avisarErro, avisarSucesso, confirmar } from '@/lib/alertas';
import { formatarTamanho } from '@/lib/formatos';
import { copiarTexto } from '@/lib/whatsapp';
import { destroy as destroyArquivo, novoLink } from '@/routes/arquivos';
import { destroy, edit, index } from '@/routes/obras';
import { index as whatsapp } from '@/routes/whatsapp';
import type { BreadcrumbItem } from '@/types';

type Obra = {
    id: number;
    titulo: string;
    autoria: string | null;
    formacao: string | null;
    idioma: string | null;
    status: string;
    status_label: string;
    observacoes: string | null;
    ocasioes: string[];
};

type Arquivo = {
    id: number;
    tipo: 'partitura' | 'kit_audio';
    titulo: string;
    destino: string;
    tamanho: number;
    audio: boolean;
    link_publico: string;
    url: string;
};

type Props = {
    obra: Obra;
    arquivos: Arquivo[];
    solistas: Solista[];
    candidatos: Candidato[];
    naipes: {
        id: number;
        nome: string;
        subnaipes: { id: number; nome: string }[];
    }[];
    podeEditar: boolean;
    podeEnviarWhatsapp: boolean;
};

/** Mensagem pronta com os links de todos os arquivos da obra. */
function mensagemWhatsapp(obra: Obra, arquivos: Arquivo[]): string {
    const linhas = arquivos.map(
        (a) =>
            `${a.tipo === 'partitura' ? '📄' : '🎧'} ${a.titulo}: ${a.link_publico}`,
    );

    return [
        `🎶 *${obra.titulo}*${obra.autoria ? ` (${obra.autoria})` : ''}`,
        '',
        ...linhas,
    ].join('\n');
}

export default function ObraShow({
    obra,
    arquivos,
    solistas,
    candidatos,
    naipes,
    podeEditar,
    podeEnviarWhatsapp,
}: Props) {
    const partituras = arquivos.filter((a) => a.tipo === 'partitura');
    const kits = arquivos.filter((a) => a.tipo === 'kit_audio');

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Repertório', href: index() },
        { title: obra.titulo, href: '#' },
    ];

    const excluirObra = async () => {
        const ok = await confirmar({
            titulo: `Excluir ${obra.titulo}?`,
            texto:
                arquivos.length > 0
                    ? `Os ${arquivos.length} arquivo(s) e seus links também serão apagados. Para tirar do repertório sem apagar, use a situação “Arquivada”.`
                    : 'Para tirar do repertório sem apagar, use a situação “Arquivada”.',
            botao: 'Excluir obra',
            perigo: true,
        });

        if (ok) {
            router.delete(destroy(obra.id).url);
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={obra.titulo} />

            <div className="max-w-3xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-2">
                        <h2 className="text-xl font-semibold tracking-tight">
                            {obra.titulo}
                        </h2>
                        {obra.autoria && (
                            <p className="text-muted-foreground">
                                {obra.autoria}
                            </p>
                        )}
                        <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            <StatusObraBadge
                                status={obra.status}
                                label={obra.status_label}
                            />
                            {[obra.formacao, obra.idioma]
                                .filter(Boolean)
                                .join(' · ')}
                        </div>
                        {obra.ocasioes.length > 0 && (
                            <div className="flex flex-wrap gap-1">
                                {obra.ocasioes.map((nome) => (
                                    <Badge key={nome} variant="secondary">
                                        {nome}
                                    </Badge>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {podeEnviarWhatsapp && arquivos.length > 0 && (
                            <Button
                                asChild
                                className="bg-green-600 text-white hover:bg-green-700"
                            >
                                <Link
                                    href={whatsapp({
                                        query: {
                                            texto: mensagemWhatsapp(
                                                obra,
                                                arquivos,
                                            ),
                                        },
                                    })}
                                >
                                    <MessageCircle /> Enviar no WhatsApp
                                </Link>
                            </Button>
                        )}
                        <LinkHistorico tipo="obra" id={obra.id} />
                        {podeEditar && (
                            <>
                                <Button variant="outline" asChild>
                                    <Link href={edit(obra.id)}>
                                        <Pencil /> Editar
                                    </Link>
                                </Button>
                                <Button variant="ghost" onClick={excluirObra}>
                                    <Trash2 /> Excluir
                                </Button>
                            </>
                        )}
                    </div>
                </div>

                {obra.observacoes && (
                    <p className="rounded-lg border bg-muted/40 p-3 text-sm whitespace-pre-line">
                        {obra.observacoes}
                    </p>
                )}

                <SolistasObra
                    obraId={obra.id}
                    solistas={solistas}
                    candidatos={candidatos}
                    podeEditar={podeEditar}
                />

                <ListaArquivos
                    titulo="Partituras"
                    icone={FileText}
                    vazio="Nenhuma partitura ainda."
                    arquivos={partituras}
                    podeEditar={podeEditar}
                />
                <ListaArquivos
                    titulo="Kits de áudio"
                    icone={Headphones}
                    vazio="Nenhum kit de áudio ainda."
                    arquivos={kits}
                    podeEditar={podeEditar}
                />

                {podeEditar && (
                    <UploadArquivoObra obraId={obra.id} naipes={naipes} />
                )}
            </div>
        </AppLayout>
    );
}

function ListaArquivos({
    titulo,
    icone: Icone,
    vazio,
    arquivos,
    podeEditar,
}: {
    titulo: string;
    icone: typeof FileText;
    vazio: string;
    arquivos: Arquivo[];
    podeEditar: boolean;
}) {
    const copiarLink = (a: Arquivo) => {
        if (copiarTexto(a.link_publico)) {
            avisarSucesso(
                'Link copiado. Quem receber abre sem precisar de login.',
            );
        } else {
            avisarErro(a.link_publico, 'Copie o link manualmente');
        }
    };

    const gerarNovoLink = async (a: Arquivo) => {
        const ok = await confirmar({
            titulo: 'Gerar um link novo?',
            texto: 'O link atual para de funcionar, inclusive o que já foi mandado no WhatsApp. Use se o link vazou para fora do coral.',
            botao: 'Gerar link novo',
            perigo: true,
        });

        if (ok) {
            router.post(novoLink(a.id).url, {}, { preserveScroll: true });
        }
    };

    const remover = async (a: Arquivo) => {
        const ok = await confirmar({
            titulo: `Remover ${a.titulo}?`,
            texto: 'O arquivo é apagado e o link dele para de funcionar.',
            botao: 'Remover',
            perigo: true,
        });

        if (ok) {
            router.delete(destroyArquivo(a.id).url, { preserveScroll: true });
        }
    };

    return (
        <section className="space-y-3">
            <h3 className="flex items-center gap-2 font-medium">
                <Icone className="size-4 text-muted-foreground" />
                {titulo}
            </h3>
            {arquivos.length === 0 ? (
                <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                    {vazio}
                </p>
            ) : (
                <ul className="divide-y rounded-lg border">
                    {arquivos.map((a) => (
                        <li key={a.id} className="space-y-2 p-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="min-w-0">
                                    <p className="font-medium">{a.titulo}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {a.destino} ·{' '}
                                        {formatarTamanho(a.tamanho)}
                                    </p>
                                </div>
                                <div className="flex items-center gap-1">
                                    {!a.audio && (
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            asChild
                                        >
                                            <a
                                                href={a.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                <ExternalLink /> Abrir
                                            </a>
                                        </Button>
                                    )}
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => copiarLink(a)}
                                    >
                                        <Copy /> Copiar link
                                    </Button>
                                    {podeEditar && (
                                        <>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Gerar link novo"
                                                title="Gerar link novo"
                                                onClick={() => gerarNovoLink(a)}
                                            >
                                                <RefreshCw />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Remover ${a.titulo}`}
                                                onClick={() => remover(a)}
                                            >
                                                <Trash2 />
                                            </Button>
                                        </>
                                    )}
                                </div>
                            </div>
                            {a.audio && (
                                <audio
                                    controls
                                    preload="none"
                                    src={a.url}
                                    className="h-10 w-full"
                                />
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
