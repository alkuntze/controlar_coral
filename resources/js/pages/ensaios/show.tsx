import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarCheck,
    CalendarX,
    CheckCheck,
    Clock,
    MapPin,
    MessageCircle,
    Pencil,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import LinkHistorico from '@/components/link-historico';
import MiniaturaCoralista from '@/components/miniatura-coralista';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import {
    formatarData,
    formatarDataComDia,
    formatarHorario,
} from '@/lib/formatos';
import { cn } from '@/lib/utils';
import {
    cancelar,
    chamada as rotaChamada,
    destroy,
    edit,
    index,
} from '@/routes/ensaios';
import { index as whatsapp } from '@/routes/whatsapp';
import type { BreadcrumbItem } from '@/types';

type Status = 'presente' | 'atraso' | 'falta' | 'falta_justificada';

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

type Coralista = {
    id: number;
    nome: string;
    miniatura: string | null;
    naipe_id: number;
    subnaipe: string | null;
};

type Props = {
    ensaio: Ensaio;
    naipes: { id: number; nome: string; sigla: string }[];
    coralistas: Coralista[];
    chamada: Record<number, Status>;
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

const opcoes: {
    valor: Status;
    curto: string;
    longo: string;
    cor: string;
}[] = [
    {
        valor: 'presente',
        curto: 'P',
        longo: 'Presente',
        cor: 'data-[state=on]:bg-green-600 data-[state=on]:text-white',
    },
    {
        valor: 'atraso',
        curto: 'A',
        longo: 'Atraso',
        cor: 'data-[state=on]:bg-amber-500 data-[state=on]:text-white',
    },
    {
        valor: 'falta',
        curto: 'F',
        longo: 'Falta',
        cor: 'data-[state=on]:bg-red-600 data-[state=on]:text-white',
    },
    {
        valor: 'falta_justificada',
        curto: 'FJ',
        longo: 'Justificada',
        cor: 'data-[state=on]:bg-sky-600 data-[state=on]:text-white',
    },
];

type Marcacoes = Record<number, Status | null>;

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
    // Quem avisou ausência já vem como falta justificada, se ainda não tem chamada.
    const inicial = useMemo<Marcacoes>(
        () =>
            Object.fromEntries(
                coralistas.map((c) => [
                    c.id,
                    chamada[c.id] ??
                        (ausencias[c.id] ? 'falta_justificada' : null),
                ]),
            ),
        [coralistas, chamada, ausencias],
    );
    const [marcacoes, setMarcacoes] = useState<Marcacoes>(inicial);
    const [naipeFiltro, setNaipeFiltro] = useState<number | null>(null);
    const [salvando, setSalvando] = useState(false);

    const editavel = podeFazerChamada && ensaio.aceita_chamada;
    const alterado = coralistas.some(
        (c) => marcacoes[c.id] !== (chamada[c.id] ?? null),
    );
    const visiveis = coralistas.filter(
        (c) => naipeFiltro === null || c.naipe_id === naipeFiltro,
    );
    const semMarcacao = visiveis.filter((c) => !marcacoes[c.id]).length;

    const contagem = (status: Status) =>
        coralistas.filter((c) => marcacoes[c.id] === status).length;

    const marcar = (id: number, status: Status | null) =>
        setMarcacoes((atual) => ({ ...atual, [id]: status }));

    const todosPresentes = () =>
        setMarcacoes((atual) => {
            const novo = { ...atual };
            visiveis.forEach((c) => {
                novo[c.id] ??= 'presente';
            });

            return novo;
        });

    const salvar = () => {
        router.post(
            rotaChamada(ensaio.id).url,
            {
                presencas: coralistas.map((c) => ({
                    coralista_id: c.id,
                    status: marcacoes[c.id] ?? null,
                })),
            },
            {
                preserveScroll: true,
                onStart: () => setSalvando(true),
                onFinish: () => setSalvando(false),
            },
        );
    };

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

                <section className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h3 className="text-lg font-medium">Chamada</h3>
                        {editavel && semMarcacao > 0 && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={todosPresentes}
                            >
                                <CheckCheck /> Marcar os {semMarcacao} restantes
                                como presentes
                            </Button>
                        )}
                    </div>

                    {!ensaio.aceita_chamada && (
                        <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                            {ensaio.cancelado
                                ? 'Ensaio cancelado: não há chamada e ele não entra no % de presença.'
                                : 'A chamada abre no dia do ensaio. Ausências avisadas já aparecem marcadas abaixo.'}
                        </p>
                    )}

                    {naipes.length > 1 && (
                        <div className="flex flex-wrap gap-2">
                            <FiltroNaipe
                                ativo={naipeFiltro === null}
                                onClick={() => setNaipeFiltro(null)}
                            >
                                Todos
                            </FiltroNaipe>
                            {naipes.map((n) => (
                                <FiltroNaipe
                                    key={n.id}
                                    ativo={naipeFiltro === n.id}
                                    onClick={() => setNaipeFiltro(n.id)}
                                >
                                    {n.nome}
                                </FiltroNaipe>
                            ))}
                        </div>
                    )}

                    {naipes
                        .filter(
                            (n) => naipeFiltro === null || n.id === naipeFiltro,
                        )
                        .map((naipe) => {
                            const doNaipe = coralistas.filter(
                                (c) => c.naipe_id === naipe.id,
                            );

                            if (doNaipe.length === 0) {
                                return null;
                            }

                            const presentes = doNaipe.filter(
                                (c) =>
                                    marcacoes[c.id] === 'presente' ||
                                    marcacoes[c.id] === 'atraso',
                            ).length;

                            return (
                                <div
                                    key={naipe.id}
                                    className="overflow-hidden rounded-lg border"
                                >
                                    <div className="flex items-center justify-between bg-muted/50 px-4 py-2 text-sm font-medium">
                                        <span>{naipe.nome}</span>
                                        <span className="text-muted-foreground">
                                            {presentes}/{doNaipe.length}{' '}
                                            presentes
                                        </span>
                                    </div>
                                    <ul className="divide-y">
                                        {doNaipe.map((c) => (
                                            <LinhaChamada
                                                key={c.id}
                                                coralista={c}
                                                status={marcacoes[c.id]}
                                                ausencia={ausencias[c.id]}
                                                editavel={editavel}
                                                onChange={(s) =>
                                                    marcar(c.id, s)
                                                }
                                            />
                                        ))}
                                    </ul>
                                </div>
                            );
                        })}

                    {coralistas.length === 0 && (
                        <p className="p-8 text-center text-muted-foreground">
                            Nenhum coralista ativo.
                        </p>
                    )}
                </section>
            </div>

            {editavel && coralistas.length > 0 && (
                <div className="sticky bottom-0 z-10 border-t bg-background/95 px-4 py-3 backdrop-blur">
                    <div className="flex max-w-3xl items-center justify-between gap-3">
                        <div className="flex flex-wrap gap-x-3 gap-y-1 text-sm">
                            {opcoes.map((o) => (
                                <span key={o.valor}>
                                    <span className="font-semibold">
                                        {contagem(o.valor)}
                                    </span>{' '}
                                    <span className="text-muted-foreground">
                                        {o.curto}
                                    </span>
                                </span>
                            ))}
                            {alterado && (
                                <span className="text-amber-600 dark:text-amber-400">
                                    não salva
                                </span>
                            )}
                        </div>
                        <Button
                            onClick={salvar}
                            disabled={salvando || !alterado}
                        >
                            Salvar chamada
                        </Button>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}

function FiltroNaipe({
    ativo,
    onClick,
    children,
}: {
    ativo: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                'rounded-full border px-3 py-1 text-sm transition-colors',
                ativo
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'hover:bg-muted',
            )}
        >
            {children}
        </button>
    );
}

function LinhaChamada({
    coralista,
    status,
    ausencia,
    editavel,
    onChange,
}: {
    coralista: Coralista;
    status: Status | null;
    ausencia?: string;
    editavel: boolean;
    onChange: (status: Status | null) => void;
}) {
    return (
        <li className="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex min-w-0 items-center gap-3">
                <MiniaturaCoralista
                    nome={coralista.nome}
                    src={coralista.miniatura}
                    className="size-10"
                />
                <div className="min-w-0">
                    <p className="truncate font-medium">
                        {coralista.nome}
                        {coralista.subnaipe && (
                            <span className="ml-2 text-xs text-muted-foreground">
                                {coralista.subnaipe}
                            </span>
                        )}
                    </p>
                    {ausencia && (
                        <p className="text-xs text-sky-700 dark:text-sky-300">
                            Avisou: {ausencia}
                        </p>
                    )}
                </div>
            </div>
            <ToggleGroup
                type="single"
                variant="outline"
                value={status ?? ''}
                onValueChange={(v) => onChange((v || null) as Status | null)}
                disabled={!editavel}
                className="w-full shrink-0 sm:w-auto"
            >
                {opcoes.map((o) => (
                    <ToggleGroupItem
                        key={o.valor}
                        value={o.valor}
                        aria-label={o.longo}
                        className={cn('h-10 flex-1 px-3 sm:flex-none', o.cor)}
                    >
                        <span className="sm:hidden">{o.curto}</span>
                        <span className="hidden sm:inline">{o.longo}</span>
                    </ToggleGroupItem>
                ))}
            </ToggleGroup>
        </li>
    );
}
