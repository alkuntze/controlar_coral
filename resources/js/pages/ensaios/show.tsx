import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarCheck,
    CalendarX,
    Clock,
    MapPin,
    MessageCircle,
    Pencil,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { useChamada } from '@/components/chamada';
import type { CoralistaChamada, StatusPresenca } from '@/components/chamada';
import LinkHistorico from '@/components/link-historico';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import {
    formatarData,
    formatarDataComDia,
    formatarHorario,
} from '@/lib/formatos';
import {
    cancelar,
    chamada as rotaChamada,
    destroy,
    edit,
    index,
} from '@/routes/ensaios';
import { index as whatsapp } from '@/routes/whatsapp';
import type { BreadcrumbItem } from '@/types';

type Ensaio = {
    id: number;
    data: string;
    hora_inicio: string;
    hora_fim: string | null;
    local: string | null;
    observacoes: string | null;
    cancelado: boolean;
    aceita_chamada: boolean;
};

type Props = {
    ensaio: Ensaio;
    naipes: { id: number; nome: string; sigla: string }[];
    coralistas: CoralistaChamada[];
    chamada: Record<number, StatusPresenca>;
    /** coralista_id → motivo da ausência avisada que cobre a data. */
    ausencias: Record<number, string>;
    podeEditar: boolean;
    podeExcluir: boolean;
    podeFazerChamada: boolean;
    podeEnviarWhatsapp: boolean;
};

/** Lembrete (ou aviso de cancelamento) pronto para o grupo do coral. */
function mensagemEnsaio(ensaio: Ensaio): string {
    const data = formatarDataComDia(ensaio.data);

    if (ensaio.cancelado) {
        return `❌ *Ensaio cancelado*\nO ensaio de ${data} não vai acontecer.`;
    }

    return [
        '🎵 *Lembrete de ensaio*',
        `📅 ${data}`,
        `⏰ ${formatarHorario(ensaio.hora_inicio, ensaio.hora_fim)}`,
        ensaio.local ? `📍 ${ensaio.local}` : null,
        ensaio.observacoes ? `\n${ensaio.observacoes}` : null,
    ]
        .filter(Boolean)
        .join('\n');
}

export default function EnsaioShow({
    ensaio,
    naipes,
    coralistas,
    chamada,
    ausencias,
    podeEditar,
    podeExcluir,
    podeFazerChamada,
    podeEnviarWhatsapp,
}: Props) {
    const editavel = podeFazerChamada && ensaio.aceita_chamada;
    const avisos = useMemo(
        () =>
            Object.fromEntries(
                Object.entries(ausencias).map(([id, motivo]) => [
                    id,
                    `Avisou: ${motivo}`,
                ]),
            ),
        [ausencias],
    );
    const { secao, rodape } = useChamada({
        naipes,
        coralistas,
        chamada,
        avisos,
        editavel,
        avisoFechada: ensaio.aceita_chamada
            ? null
            : ensaio.cancelado
              ? 'Ensaio cancelado: não há chamada e ele não entra no % de presença.'
              : 'A chamada abre no dia do ensaio. Ausências avisadas já aparecem marcadas abaixo.',
        url: rotaChamada(ensaio.id).url,
        metodo: 'post',
        vazio: 'Nenhum coralista ativo.',
    });

    const [alternando, setAlternando] = useState(false);

    // Cancelar tira o ensaio do % de presença: pede confirmação. Reativar não.
    const alternarCancelamento = async () => {
        if (!ensaio.cancelado) {
            const temChamada = Object.keys(chamada).length > 0;
            const ok = await confirmar({
                titulo: `Cancelar o ensaio de ${formatarData(ensaio.data)}?`,
                texto: temChamada
                    ? 'A chamada já registrada fica guardada, mas o ensaio deixa de contar no % de presença. Dá para reativar depois.'
                    : 'O ensaio deixa de contar no % de presença e não terá chamada. Dá para reativar depois.',
                botao: 'Cancelar ensaio',
                botaoVoltar: 'Manter ensaio',
                perigo: true,
            });

            if (!ok) {
                return;
            }
        }

        router.post(
            cancelar(ensaio.id).url,
            {},
            {
                preserveScroll: true,
                onStart: () => setAlternando(true),
                onFinish: () => setAlternando(false),
            },
        );
    };

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Ensaios', href: index() },
        { title: formatarData(ensaio.data), href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Ensaio ${formatarData(ensaio.data)}`} />

            <div className="max-w-3xl space-y-6 p-4 pb-28">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1">
                        <h2 className="text-xl font-semibold tracking-tight capitalize">
                            {formatarDataComDia(ensaio.data)}
                        </h2>
                        <p className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                            <span className="inline-flex items-center gap-1">
                                <Clock className="size-4" />
                                {formatarHorario(
                                    ensaio.hora_inicio,
                                    ensaio.hora_fim,
                                )}
                            </span>
                            {ensaio.local && (
                                <span className="inline-flex items-center gap-1">
                                    <MapPin className="size-4" />
                                    {ensaio.local}
                                </span>
                            )}
                        </p>
                        {ensaio.cancelado && (
                            <Badge variant="outline">
                                <CalendarX /> Cancelado
                            </Badge>
                        )}
                    </div>

                    {podeEnviarWhatsapp && (
                        <Button
                            asChild
                            className="bg-green-600 text-white hover:bg-green-700"
                        >
                            <Link
                                href={whatsapp({
                                    query: {
                                        texto: mensagemEnsaio(ensaio),
                                        ref: `ensaio:${ensaio.id}`,
                                    },
                                })}
                            >
                                <MessageCircle />{' '}
                                {ensaio.cancelado
                                    ? 'Avisar o cancelamento'
                                    : 'Lembrete no WhatsApp'}
                            </Link>
                        </Button>
                    )}

                    {podeEditar && (
                        <div className="flex flex-wrap gap-2">
                            <LinkHistorico tipo="ensaio" id={ensaio.id} />
                            <Button variant="outline" asChild>
                                <Link href={edit(ensaio.id)}>
                                    <Pencil /> Editar
                                </Link>
                            </Button>
                            <Button
                                variant="outline"
                                disabled={alternando}
                                onClick={alternarCancelamento}
                            >
                                {ensaio.cancelado ? (
                                    <>
                                        <CalendarCheck /> Reativar
                                    </>
                                ) : (
                                    <>
                                        <CalendarX /> Cancelar ensaio
                                    </>
                                )}
                            </Button>
                            {podeExcluir && (
                                <Button
                                    variant="ghost"
                                    onClick={async () => {
                                        const ok = await confirmar({
                                            titulo: 'Excluir este ensaio da agenda?',
                                            texto: 'Ele ainda não tem chamada, então nada mais é afetado.',
                                            botao: 'Excluir ensaio',
                                            perigo: true,
                                        });

                                        if (ok) {
                                            router.delete(
                                                destroy(ensaio.id).url,
                                            );
                                        }
                                    }}
                                >
                                    <Trash2 /> Excluir
                                </Button>
                            )}
                        </div>
                    )}
                </div>

                {ensaio.observacoes && (
                    <p className="rounded-lg border bg-muted/40 p-3 text-sm whitespace-pre-line">
                        {ensaio.observacoes}
                    </p>
                )}

                {secao}
            </div>

            {rodape}
        </AppLayout>
    );
}
