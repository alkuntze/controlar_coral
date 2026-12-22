import { router } from '@inertiajs/react';
import { CheckCheck } from 'lucide-react';
import { useMemo, useState } from 'react';
import MiniaturaCoralista from '@/components/miniatura-coralista';
import { Button } from '@/components/ui/button';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { cn } from '@/lib/utils';

export type StatusPresenca =
    'presente' | 'atraso' | 'falta' | 'falta_justificada';

export type CoralistaChamada = {
    id: number;
    nome: string;
    miniatura: string | null;
    naipe_id: number;
    subnaipe: string | null;
};

type Naipe = { id: number; nome: string; sigla: string };

type Marcacoes = Record<number, StatusPresenca | null>;

const opcoes: {
    valor: StatusPresenca;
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

type Opcoes = {
    naipes: Naipe[];
    coralistas: CoralistaChamada[];
    /** Chamada já gravada: coralista_id → status. */
    chamada: Record<number, StatusPresenca>;
    /** coralista_id → aviso mostrado abaixo do nome; quem tem aviso chega marcado como falta justificada. */
    avisos: Record<number, string>;
    /** Pode marcar agora (permissão e data). */
    editavel: boolean;
    /** Texto quando a chamada ainda não abre (ou não existe); null = sem aviso. */
    avisoFechada: string | null;
    /** Endereço que recebe a chamada. */
    url: string;
    metodo: 'post' | 'put';
    vazio: string;
};

/**
 * Chamada por naipe (ensaio ou evento): devolve a lista e a barra fixa de salvar,
 * para a página pôr a barra fora do bloco com margem.
 */
export function useChamada({
    naipes,
    coralistas,
    chamada,
    avisos,
    editavel,
    avisoFechada,
    url,
    metodo,
    vazio,
}: Opcoes) {
    const inicial = useMemo<Marcacoes>(
        () =>
            Object.fromEntries(
                coralistas.map((c) => [
                    c.id,
                    chamada[c.id] ??
                        (avisos[c.id] ? 'falta_justificada' : null),
                ]),
            ),
        [coralistas, chamada, avisos],
    );
    const [marcacoes, setMarcacoes] = useState<Marcacoes>(inicial);
    const [naipeFiltro, setNaipeFiltro] = useState<number | null>(null);
    const [salvando, setSalvando] = useState(false);

    const alterado = coralistas.some(
        (c) => marcacoes[c.id] !== (chamada[c.id] ?? null),
    );
    const visiveis = coralistas.filter(
        (c) => naipeFiltro === null || c.naipe_id === naipeFiltro,
    );
    const semMarcacao = visiveis.filter((c) => !marcacoes[c.id]).length;

    const contagem = (status: StatusPresenca) =>
        coralistas.filter((c) => marcacoes[c.id] === status).length;

    const marcar = (id: number, status: StatusPresenca | null) =>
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
        router[metodo](
            url,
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

    const secao = (
        <section className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h3 className="text-lg font-medium">Chamada</h3>
                {editavel && semMarcacao > 0 && (
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={todosPresentes}
                    >
                        <CheckCheck /> Marcar os {semMarcacao} restantes como
                        presentes
                    </Button>
                )}
            </div>

            {avisoFechada && (
                <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                    {avisoFechada}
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
                .filter((n) => naipeFiltro === null || n.id === naipeFiltro)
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
                                    {presentes}/{doNaipe.length} presentes
                                </span>
                            </div>
                            <ul className="divide-y">
                                {doNaipe.map((c) => (
                                    <LinhaChamada
                                        key={c.id}
                                        coralista={c}
                                        status={marcacoes[c.id]}
                                        aviso={avisos[c.id]}
                                        editavel={editavel}
                                        onChange={(s) => marcar(c.id, s)}
                                    />
                                ))}
                            </ul>
                        </div>
                    );
                })}

            {coralistas.length === 0 && (
                <p className="p-8 text-center text-muted-foreground">{vazio}</p>
            )}
        </section>
    );

    const rodape =
        editavel && coralistas.length > 0 ? (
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
                    <Button onClick={salvar} disabled={salvando || !alterado}>
                        Salvar chamada
                    </Button>
                </div>
            </div>
        ) : null;

    return { secao, rodape };
}

/** Botões "Todos / Soprano / Contralto…" para mostrar um naipe só. */
export function FiltroNaipe({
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
                'rounded-full border px-3 py-1 text-sm transition-colors max-md:min-h-11 max-md:px-4',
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
    aviso,
    editavel,
    onChange,
}: {
    coralista: CoralistaChamada;
    status: StatusPresenca | null;
    aviso?: string;
    editavel: boolean;
    onChange: (status: StatusPresenca | null) => void;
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
                    {aviso && (
                        <p className="text-xs text-sky-700 dark:text-sky-300">
                            {aviso}
                        </p>
                    )}
                </div>
            </div>
            <ToggleGroup
                type="single"
                variant="outline"
                value={status ?? ''}
                onValueChange={(v) =>
                    onChange((v || null) as StatusPresenca | null)
                }
                disabled={!editavel}
                className="w-full shrink-0 sm:w-auto"
            >
                {opcoes.map((o) => (
                    <ToggleGroupItem
                        key={o.valor}
                        value={o.valor}
                        aria-label={o.longo}
                        className={cn(
                            'h-10 flex-1 px-3 max-md:h-11 sm:flex-none',
                            o.cor,
                        )}
                    >
                        <span className="sm:hidden">{o.curto}</span>
                        <span className="hidden sm:inline">{o.longo}</span>
                    </ToggleGroupItem>
                ))}
            </ToggleGroup>
        </li>
    );
}
