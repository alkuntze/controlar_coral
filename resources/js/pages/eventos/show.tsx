import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    CalendarDays,
    CheckCheck,
    ClipboardCheck,
    Copy,
    LayoutGrid,
    MapPin,
    MessageCircle,
    Mic,
    Pencil,
    Plus,
    Shirt,
    Timer,
    Trash2,
    UserPlus,
    X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { FiltroNaipe } from '@/components/chamada';
import Exportar from '@/components/exportar';
import LinkHistorico from '@/components/link-historico';
import StatusObraBadge from '@/components/status-obra-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import WhatsappIndividual from '@/components/whatsapp-individual';
import AppLayout from '@/layouts/app-layout';
import { avisarErro, avisarSucesso, confirmar } from '@/lib/alertas';
import { formatarDataComDia } from '@/lib/formatos';
import { normalizar } from '@/lib/texto';
import { cn } from '@/lib/utils';
import { copiarTexto, primeiroNome } from '@/lib/whatsapp';
import {
    confirmacao as rotaConfirmacao,
    destroy,
    edit,
    exportar as exportarEscala,
    imprimir as imprimirEvento,
    index,
    setlist as rotaSetlist,
} from '@/routes/eventos';
import { edit as verChamada } from '@/routes/eventos/chamada';
import { todos as rotaConfirmarTodos } from '@/routes/eventos/confirmacao';
import { edit as editarEscala } from '@/routes/eventos/escala';
import { show as verPalco } from '@/routes/eventos/palco';
import { index as whatsapp } from '@/routes/whatsapp';
import type { BreadcrumbItem } from '@/types';

type Evento = {
    id: number;
    tipo_label: string;
    titulo: string;
    data: string;
    hora_inicio: string;
    horario_chegada: string | null;
    local: string | null;
    traje: string | null;
    ocasiao: string | null;
    observacoes: string | null;
    tem_palco: boolean;
    posicionados: number;
    aceita_chamada: boolean;
    chamada_registrada: number;
    chamada_presentes: number;
};

type ItemSetlist = {
    obra_id: number;
    titulo: string;
    autoria: string | null;
    status?: string;
    status_label?: string;
    observacao: string | null;
    /** "Maria Souza (estrofe 2)"; vem do repertório. */
    solistas?: string[];
};

type Escalado = {
    coralista_id: number;
    nome: string;
    naipe_id: number;
    subnaipe: string | null;
    confirmacao: Confirmacao;
    /** Telefone, se pode receber mensagem individual (consentimento + permissão). */
    whatsapp: string | null;
};

type Confirmacao = 'pendente' | 'confirmado' | 'recusado';

type Naipe = { id: number; nome: string; sigla: string };

type Props = {
    evento: Evento;
    setlist: ItemSetlist[];
    escala: Escalado[];
    naipes: Naipe[];
    confirmacoes: { value: Confirmacao; label: string }[];
    obras: { id: number; titulo: string; autoria: string | null }[];
    podeEditar: boolean;
    /** Setlist e escala. */
    podeEscala: boolean;
    podePalco: boolean;
    podeConfirmar: boolean;
    podeFazerChamada: boolean;
    podeExcluir: boolean;
    naipeConfirmavel: number | null;
    podeEnviarWhatsapp: boolean;
};

const estiloConfirmacao: Record<Confirmacao, string> = {
    pendente:
        'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100',
    confirmado:
        'border-green-300 bg-green-50 text-green-900 dark:border-green-800 dark:bg-green-950 dark:text-green-100',
    recusado:
        'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950 dark:text-red-100',
};

/** Mensagem pronta para o grupo: dados do evento, setlist e escala (sem quem não vai). */
function mensagem(
    evento: Evento,
    setlist: ItemSetlist[],
    escala: Escalado[],
    naipes: Naipe[],
): string {
    const linhas = [
        `🎶 *${evento.titulo}*`,
        `📅 ${formatarDataComDia(evento.data)} às ${evento.hora_inicio}`,
    ];

    if (evento.horario_chegada) {
        linhas.push(`⏰ Chegada do coral: ${evento.horario_chegada}`);
    }

    if (evento.local) {
        linhas.push(`📍 ${evento.local}`);
    }

    if (evento.traje) {
        linhas.push(`👔 Traje: ${evento.traje}`);
    }

    if (setlist.length > 0) {
        linhas.push('', '*Setlist*');
        setlist.forEach((item, i) => {
            linhas.push(
                `${i + 1}. ${item.titulo}${item.observacao ? ` (${item.observacao})` : ''}`,
            );

            if (item.solistas?.length) {
                linhas.push(`    🎤 Solo: ${item.solistas.join(', ')}`);
            }
        });
    }

    const cantam = escala.filter((e) => e.confirmacao !== 'recusado');

    if (cantam.length > 0) {
        linhas.push('', '*Escala*');
        naipes.forEach((n) => {
            const nomes = cantam
                .filter((e) => e.naipe_id === n.id)
                .map((e) => e.nome);

            if (nomes.length > 0) {
                linhas.push(`${n.nome}: ${nomes.join(', ')}`);
            }
        });
    }

    if (evento.observacoes) {
        linhas.push('', evento.observacoes);
    }

    return linhas.join('\n');
}

export default function EventoShow({
    evento,
    setlist,
    escala,
    naipes,
    confirmacoes,
    obras,
    podeEditar,
    podeEscala,
    podePalco,
    podeConfirmar,
    podeFazerChamada,
    podeExcluir,
    naipeConfirmavel,
    podeEnviarWhatsapp,
}: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Eventos', href: index() },
        { title: evento.titulo, href: '#' },
    ];

    const texto = mensagem(evento, setlist, escala, naipes);

    const excluir = async () => {
        const ok = await confirmar({
            titulo: `Excluir ${evento.titulo}?`,
            texto: 'O setlist, a escala, a chamada e o mapa do palco deste evento também serão apagados.',
            botao: 'Excluir evento',
            perigo: true,
        });

        if (ok) {
            router.delete(destroy(evento.id).url);
        }
    };

    const copiar = () => {
        if (copiarTexto(texto)) {
            avisarSucesso('Mensagem copiada.');
        } else {
            avisarErro(texto, 'Copie a mensagem manualmente');
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={evento.titulo} />

            <div className="max-w-3xl space-y-8 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-2">
                        <Badge variant="secondary">{evento.tipo_label}</Badge>
                        <h2 className="text-xl font-semibold tracking-tight">
                            {evento.titulo}
                        </h2>
                        <ul className="space-y-1 text-sm text-muted-foreground">
                            <li className="flex items-center gap-2">
                                <CalendarDays className="size-4" />
                                <span>
                                    <span className="capitalize">
                                        {formatarDataComDia(evento.data)}
                                    </span>{' '}
                                    às {evento.hora_inicio}
                                </span>
                            </li>
                            {evento.horario_chegada && (
                                <li className="flex items-center gap-2">
                                    <Timer className="size-4" />
                                    Chegada do coral: {evento.horario_chegada}
                                </li>
                            )}
                            {evento.local && (
                                <li className="flex items-center gap-2">
                                    <MapPin className="size-4" />
                                    {evento.local}
                                </li>
                            )}
                            {evento.traje && (
                                <li className="flex items-center gap-2">
                                    <Shirt className="size-4" />
                                    {evento.traje}
                                </li>
                            )}
                        </ul>
                        {evento.ocasiao && (
                            <Badge variant="outline">{evento.ocasiao}</Badge>
                        )}
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {podeEnviarWhatsapp ? (
                            <Button
                                asChild
                                className="bg-green-600 text-white hover:bg-green-700"
                            >
                                <Link
                                    href={whatsapp({
                                        query: {
                                            texto,
                                            ref: `evento:${evento.id}`,
                                        },
                                    })}
                                >
                                    <MessageCircle /> Enviar no WhatsApp
                                </Link>
                            </Button>
                        ) : (
                            <Button variant="outline" onClick={copiar}>
                                <Copy /> Copiar mensagem
                            </Button>
                        )}
                        <LinkHistorico tipo="evento" id={evento.id} />
                        {podeEditar && (
                            <Button variant="outline" asChild>
                                <Link href={edit(evento.id)}>
                                    <Pencil /> Editar
                                </Link>
                            </Button>
                        )}
                        {podeExcluir && (
                            <Button variant="ghost" onClick={excluir}>
                                <Trash2 /> Excluir
                            </Button>
                        )}
                    </div>
                </div>

                <Exportar
                    csv={exportarEscala(evento.id).url}
                    imprimir={imprimirEvento(evento.id).url}
                />

                {evento.observacoes && (
                    <p className="rounded-lg border bg-muted/40 p-3 text-sm whitespace-pre-line">
                        {evento.observacoes}
                    </p>
                )}

                <Setlist
                    eventoId={evento.id}
                    itens={setlist}
                    obras={obras}
                    podeEditar={podeEscala}
                />

                <Escala
                    eventoId={evento.id}
                    pergunta={(nome) =>
                        `Olá, ${primeiroNome(nome)}! Você confirma presença em *${evento.titulo}*, ${formatarDataComDia(evento.data)} às ${evento.hora_inicio}${evento.horario_chegada ? ` (chegada do coral às ${evento.horario_chegada})` : ''}${evento.local ? `, em ${evento.local}` : ''}? 🎶`
                    }
                    escala={escala}
                    naipes={naipes}
                    confirmacoes={confirmacoes}
                    podeEditar={podeEscala}
                    podeConfirmar={podeConfirmar}
                    naipeConfirmavel={naipeConfirmavel}
                />

                <section className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-4">
                    <div>
                        <h3 className="flex items-center gap-2 font-medium">
                            <LayoutGrid className="size-4 text-muted-foreground" />
                            Mapa do palco
                        </h3>
                        <p className="text-sm text-muted-foreground">
                            {evento.tem_palco
                                ? `${evento.posicionados} coralista(s) posicionado(s).`
                                : 'Ainda não montado.'}
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={verPalco(evento.id)}>
                            {podePalco
                                ? evento.tem_palco
                                    ? 'Abrir o mapa'
                                    : 'Montar o mapa'
                                : 'Ver o mapa'}
                        </Link>
                    </Button>
                </section>

                <section className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-4">
                    <div>
                        <h3 className="flex items-center gap-2 font-medium">
                            <ClipboardCheck className="size-4 text-muted-foreground" />
                            Chamada
                        </h3>
                        <p className="text-sm text-muted-foreground">
                            {evento.chamada_registrada > 0
                                ? `${evento.chamada_presentes} de ${evento.chamada_registrada} presente(s). Conta na frequência dos eventos.`
                                : evento.aceita_chamada
                                  ? 'Ainda não feita. Conta na frequência dos eventos.'
                                  : 'Abre no dia do evento.'}
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={verChamada(evento.id)}>
                            {podeFazerChamada && evento.aceita_chamada
                                ? evento.chamada_registrada > 0
                                    ? 'Abrir a chamada'
                                    : 'Fazer a chamada'
                                : 'Ver a chamada'}
                        </Link>
                    </Button>
                </section>
            </div>
        </AppLayout>
    );
}

function Setlist({
    eventoId,
    itens: iniciais,
    obras,
    podeEditar,
}: {
    eventoId: number;
    itens: ItemSetlist[];
    obras: Props['obras'];
    podeEditar: boolean;
}) {
    const [itens, setItens] = useState(iniciais);
    const [busca, setBusca] = useState('');

    const sugestoes = useMemo(() => {
        const termo = normalizar(busca);

        if (termo === '') {
            return [];
        }

        return obras
            .filter((o) =>
                normalizar(`${o.titulo} ${o.autoria ?? ''}`).includes(termo),
            )
            .slice(0, 8);
    }, [busca, obras]);

    const salvar = (novos: ItemSetlist[]) => {
        setItens(novos);
        router.put(
            rotaSetlist(eventoId).url,
            {
                itens: novos.map((i) => ({
                    obra_id: i.obra_id,
                    observacao: i.observacao,
                })),
            },
            {
                preserveScroll: true,
                preserveState: true,
                // Sem toast a cada clique; erro volta como flash.
                onError: () => setItens(iniciais),
            },
        );
    };

    const mover = (de: number, para: number) => {
        const novos = [...itens];
        const [item] = novos.splice(de, 1);
        novos.splice(para, 0, item);
        salvar(novos);
    };

    const adicionar = (obra: Props['obras'][number]) => {
        salvar([
            ...itens,
            {
                obra_id: obra.id,
                titulo: obra.titulo,
                autoria: obra.autoria,
                observacao: null,
            },
        ]);
        setBusca('');
    };

    const mudarObservacao = (i: number, valor: string) => {
        const observacao = valor.trim() || null;

        if (observacao === itens[i].observacao) {
            return;
        }

        salvar(itens.map((it, j) => (j === i ? { ...it, observacao } : it)));
    };

    return (
        <section className="space-y-3">
            <h3 className="font-medium">Setlist</h3>

            {itens.length === 0 ? (
                <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                    Nenhuma música ainda.
                    {podeEditar && ' Busque no repertório abaixo para incluir.'}
                </p>
            ) : (
                <ol className="divide-y rounded-lg border">
                    {itens.map((item, i) => (
                        <li
                            key={`${item.obra_id}-${i}`}
                            className="flex items-start gap-3 p-3"
                        >
                            <span className="mt-0.5 w-6 shrink-0 text-right font-medium text-muted-foreground tabular-nums">
                                {i + 1}.
                            </span>
                            <div className="min-w-0 flex-1 space-y-1">
                                <p className="font-medium">
                                    {item.titulo}{' '}
                                    {item.status === 'em_estudo' &&
                                        item.status_label && (
                                            <StatusObraBadge
                                                status={item.status}
                                                label={item.status_label}
                                            />
                                        )}
                                </p>
                                {item.autoria && (
                                    <p className="text-xs text-muted-foreground">
                                        {item.autoria}
                                    </p>
                                )}
                                {item.solistas && item.solistas.length > 0 && (
                                    <p className="flex items-center gap-1 text-xs text-amber-800 dark:text-amber-200">
                                        <Mic className="size-3" />
                                        Solo: {item.solistas.join(', ')}
                                    </p>
                                )}
                                {podeEditar ? (
                                    <Input
                                        key={item.observacao ?? ''}
                                        aria-label={`Observação de ${item.titulo}`}
                                        placeholder="Observação (ex.: só 1ª e 3ª estrofes)"
                                        defaultValue={item.observacao ?? ''}
                                        maxLength={255}
                                        onBlur={(e) =>
                                            mudarObservacao(i, e.target.value)
                                        }
                                        className="h-8 text-sm"
                                    />
                                ) : (
                                    item.observacao && (
                                        <p className="text-sm text-muted-foreground italic">
                                            {item.observacao}
                                        </p>
                                    )
                                )}
                            </div>
                            {podeEditar && (
                                <div className="flex shrink-0 items-center">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Subir"
                                        disabled={i === 0}
                                        onClick={() => mover(i, i - 1)}
                                    >
                                        <ArrowUp />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Descer"
                                        disabled={i === itens.length - 1}
                                        onClick={() => mover(i, i + 1)}
                                    >
                                        <ArrowDown />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Tirar ${item.titulo} do setlist`}
                                        onClick={() =>
                                            salvar(
                                                itens.filter((_, j) => j !== i),
                                            )
                                        }
                                    >
                                        <X />
                                    </Button>
                                </div>
                            )}
                        </li>
                    ))}
                </ol>
            )}

            {podeEditar && (
                <div className="relative">
                    <Plus className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={busca}
                        onChange={(e) => setBusca(e.target.value)}
                        placeholder="Incluir música: digite o título ou o compositor"
                        aria-label="Buscar música no repertório"
                        className="pl-9"
                    />
                    {busca && (
                        <ul className="absolute z-10 mt-1 w-full divide-y overflow-hidden rounded-md border bg-popover shadow-md">
                            {sugestoes.length === 0 && (
                                <li className="p-3 text-sm text-muted-foreground">
                                    Nada encontrado no repertório (as obras
                                    arquivadas não aparecem).
                                </li>
                            )}
                            {sugestoes.map((o) => (
                                <li key={o.id}>
                                    <button
                                        type="button"
                                        onClick={() => adicionar(o)}
                                        className="w-full cursor-pointer p-3 text-left hover:bg-muted"
                                    >
                                        <span className="font-medium">
                                            {o.titulo}
                                        </span>
                                        {o.autoria && (
                                            <span className="block text-xs text-muted-foreground">
                                                {o.autoria}
                                            </span>
                                        )}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            )}
        </section>
    );
}

function Escala({
    eventoId,
    pergunta,
    escala: inicial,
    naipes,
    confirmacoes,
    podeEditar,
    podeConfirmar,
    naipeConfirmavel,
}: {
    eventoId: number;
    /** Mensagem para perguntar a confirmação no WhatsApp. */
    pergunta: (nome: string) => string;
    escala: Escalado[];
    naipes: Naipe[];
    confirmacoes: Props['confirmacoes'];
    podeEditar: boolean;
    podeConfirmar: boolean;
    naipeConfirmavel: number | null;
}) {
    const [estado, setEstado] = useState<Record<number, Confirmacao>>(() =>
        Object.fromEntries(inicial.map((e) => [e.coralista_id, e.confirmacao])),
    );

    const lancar = (coralistaId: number, confirmacao: Confirmacao) => {
        const anterior = estado[coralistaId];
        setEstado((s) => ({ ...s, [coralistaId]: confirmacao }));
        router.post(
            rotaConfirmacao(eventoId).url,
            { coralista_id: coralistaId, confirmacao },
            {
                preserveScroll: true,
                preserveState: true,
                onError: () =>
                    setEstado((s) => ({ ...s, [coralistaId]: anterior })),
            },
        );
    };

    const total = (c: Confirmacao) =>
        inicial.filter((e) => (estado[e.coralista_id] ?? e.confirmacao) === c)
            .length;

    const [naipeFiltro, setNaipeFiltro] = useState<number | null>(null);
    const naipesNaEscala = naipes.filter((n) =>
        inicial.some((e) => e.naipe_id === n.id),
    );
    const podeConfirmarNaipe = (naipeId: number) =>
        podeConfirmar &&
        (naipeConfirmavel === null || naipeConfirmavel === naipeId);
    // "Confirmar todos" vale para quem aparece na tela (naipe filtrado) e pode ser confirmado.
    const aConfirmar = inicial.filter(
        (e) =>
            (naipeFiltro === null || e.naipe_id === naipeFiltro) &&
            podeConfirmarNaipe(e.naipe_id) &&
            (estado[e.coralista_id] ?? e.confirmacao) === 'pendente',
    );
    const [confirmandoTodos, setConfirmandoTodos] = useState(false);

    const confirmarTodos = async () => {
        const naipe = naipes.find((n) => n.id === naipeFiltro)?.nome;
        const ok = await confirmar({
            titulo: `Confirmar ${aConfirmar.length} coralista(s)${naipe ? ` de ${naipe}` : ''}?`,
            texto: 'Quem está “a confirmar” passa a confirmado. Quem disse que não vai continua como está.',
            botao: 'Confirmar todos',
            botaoVoltar: 'Voltar',
        });

        if (!ok) {
            return;
        }

        router.post(
            rotaConfirmarTodos(eventoId).url,
            { naipe_id: naipeFiltro },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setConfirmandoTodos(true),
                onFinish: () => setConfirmandoTodos(false),
                onSuccess: () =>
                    setEstado((s) => ({
                        ...s,
                        ...Object.fromEntries(
                            aConfirmar.map((e) => [
                                e.coralista_id,
                                'confirmado' as Confirmacao,
                            ]),
                        ),
                    })),
            },
        );
    };

    return (
        <section className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 className="font-medium">Escala</h3>
                    {inicial.length > 0 && (
                        <p className="text-sm text-muted-foreground">
                            {total('confirmado')} confirmado(s) ·{' '}
                            {total('pendente')} a confirmar ·{' '}
                            {total('recusado')} não vão
                        </p>
                    )}
                </div>
                <div className="flex flex-wrap gap-2">
                    {aConfirmar.length > 0 && (
                        <Button
                            variant="outline"
                            onClick={confirmarTodos}
                            disabled={confirmandoTodos}
                        >
                            <CheckCheck /> Confirmar todos ({aConfirmar.length})
                        </Button>
                    )}
                    {podeEditar && (
                        <Button variant="outline" asChild>
                            <Link href={editarEscala(eventoId)}>
                                <UserPlus />{' '}
                                {inicial.length > 0
                                    ? 'Alterar a escala'
                                    : 'Montar a escala'}
                            </Link>
                        </Button>
                    )}
                </div>
            </div>

            {naipesNaEscala.length > 1 && (
                <div className="flex flex-wrap gap-2">
                    <FiltroNaipe
                        ativo={naipeFiltro === null}
                        onClick={() => setNaipeFiltro(null)}
                    >
                        Todos
                    </FiltroNaipe>
                    {naipesNaEscala.map((n) => (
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

            {inicial.length === 0 ? (
                <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                    Ninguém escalado ainda.
                </p>
            ) : (
                naipes.map((n) => {
                    const doNaipe = inicial.filter((e) => e.naipe_id === n.id);

                    if (
                        doNaipe.length === 0 ||
                        (naipeFiltro !== null && naipeFiltro !== n.id)
                    ) {
                        return null;
                    }

                    const editavel = podeConfirmarNaipe(n.id);

                    return (
                        <div key={n.id} className="rounded-lg border">
                            <p className="border-b bg-muted/40 px-3 py-2 text-sm font-medium">
                                {n.nome}{' '}
                                <span className="font-normal text-muted-foreground">
                                    ({doNaipe.length})
                                </span>
                            </p>
                            <ul className="divide-y">
                                {doNaipe.map((e) => {
                                    const atual =
                                        estado[e.coralista_id] ?? e.confirmacao;

                                    return (
                                        <li
                                            key={e.coralista_id}
                                            className="flex flex-wrap items-center justify-between gap-2 px-3 py-2"
                                        >
                                            <span
                                                className={cn(
                                                    'min-w-0',
                                                    atual === 'recusado' &&
                                                        'text-muted-foreground line-through',
                                                )}
                                            >
                                                {e.nome}
                                                {e.subnaipe && (
                                                    <span className="ml-1 text-xs text-muted-foreground">
                                                        {e.subnaipe}
                                                    </span>
                                                )}
                                            </span>
                                            {editavel &&
                                                atual === 'pendente' &&
                                                e.whatsapp && (
                                                    <WhatsappIndividual
                                                        coralistaId={
                                                            e.coralista_id
                                                        }
                                                        telefone={e.whatsapp}
                                                        texto={pergunta(e.nome)}
                                                        referencia={`evento:${eventoId}`}
                                                        className="ml-auto"
                                                    >
                                                        Perguntar
                                                    </WhatsappIndividual>
                                                )}
                                            {editavel ? (
                                                <div
                                                    role="radiogroup"
                                                    aria-label={`Confirmação de ${e.nome}`}
                                                    className="inline-flex rounded-md border p-0.5"
                                                >
                                                    {confirmacoes.map((c) => (
                                                        <button
                                                            key={c.value}
                                                            type="button"
                                                            role="radio"
                                                            aria-checked={
                                                                atual ===
                                                                c.value
                                                            }
                                                            onClick={() =>
                                                                atual !==
                                                                    c.value &&
                                                                lancar(
                                                                    e.coralista_id,
                                                                    c.value,
                                                                )
                                                            }
                                                            className={cn(
                                                                'cursor-pointer rounded border border-transparent px-2 py-1 text-xs font-medium transition-colors max-md:min-h-11 max-md:px-3 max-md:text-sm',
                                                                atual ===
                                                                    c.value
                                                                    ? estiloConfirmacao[
                                                                          c
                                                                              .value
                                                                      ]
                                                                    : 'text-muted-foreground hover:text-foreground',
                                                            )}
                                                        >
                                                            {c.label}
                                                        </button>
                                                    ))}
                                                </div>
                                            ) : (
                                                <Badge
                                                    variant="outline"
                                                    className={
                                                        estiloConfirmacao[atual]
                                                    }
                                                >
                                                    {
                                                        confirmacoes.find(
                                                            (c) =>
                                                                c.value ===
                                                                atual,
                                                        )?.label
                                                    }
                                                </Badge>
                                            )}
                                        </li>
                                    );
                                })}
                            </ul>
                        </div>
                    );
                })
            )}
        </section>
    );
}
