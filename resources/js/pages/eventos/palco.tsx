import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Copy,
    ImageDown,
    Minus,
    Plus,
    Printer,
    Shuffle,
    UserMinus,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import MiniaturaCoralista from '@/components/miniatura-coralista';
import { Button } from '@/components/ui/button';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import { useArrastar } from '@/hooks/use-arrastar';
import AppLayout from '@/layouts/app-layout';
import { avisarErro, avisarSucesso, confirmar } from '@/lib/alertas';
import { formatarData, formatarDataComDia } from '@/lib/formatos';
import { gerarImagemPalco } from '@/lib/imagem-palco';
import type { LugarImagem } from '@/lib/imagem-palco';
import { corDoNaipe, nomeCurto } from '@/lib/naipes';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/eventos';
import { copiar, imprimir, update } from '@/routes/eventos/palco';
import type { BreadcrumbItem } from '@/types';

type Cantor = {
    id: number;
    nome: string;
    miniatura: string | null;
    naipe_id: number;
    subnaipe: string | null;
    confirmacao: 'pendente' | 'confirmado';
};

type Props = {
    evento: {
        id: number;
        titulo: string;
        data: string;
        hora_inicio: string;
        palco_fileiras: number | null;
        palco_colunas: number | null;
    };
    naipes: { id: number; nome: string; sigla: string }[];
    cantores: Cantor[];
    posicoes: { coralista_id: number; fileira: number; coluna: number }[];
    /** Recusaram a escala: não entram no palco. */
    naoVao: Omit<Cantor, 'confirmacao'>[];
    outros: Opcao[];
    podeEditar: boolean;
    limites: { fileiras: number; colunas: number };
};

/** Lugar no palco → coralista. Chave "fileira-coluna". */
type Mapa = Record<string, number>;

const chave = (fileira: number, coluna: number) => `${fileira}-${coluna}`;

function lugarDe(mapa: Mapa, id: number): string | undefined {
    return Object.keys(mapa).find((k) => mapa[k] === id);
}

/** Quem recusou a escala: fica fora do palco, mas à vista de quem monta o mapa. */
function ListaNaoVao({
    lista,
    naipes,
}: {
    lista: Props['naoVao'];
    naipes: Props['naipes'];
}) {
    if (lista.length === 0) {
        return null;
    }

    const sigla = (id: number) => naipes.find((n) => n.id === id)?.sigla;

    return (
        <section className="space-y-2 rounded-lg border border-dashed p-3">
            <h3 className="text-sm font-medium">
                Não vão ({lista.length})
                <span className="ml-2 font-normal text-muted-foreground">
                    Recusaram a escala; ficam fora do palco.
                </span>
            </h3>
            <ul className="flex flex-wrap gap-2">
                {lista.map((c) => (
                    <li
                        key={c.id}
                        className="flex items-center gap-2 rounded-full border bg-muted/50 py-1 pr-3 pl-1 text-sm text-muted-foreground"
                    >
                        <MiniaturaCoralista
                            nome={c.nome}
                            src={c.miniatura}
                            className="size-7 grayscale"
                        />
                        {nomeCurto(c.nome)}
                        <span className="text-xs opacity-70">
                            {c.subnaipe ?? sigla(c.naipe_id)}
                        </span>
                    </li>
                ))}
            </ul>
        </section>
    );
}

export default function PalcoEvento({
    evento,
    naipes,
    cantores,
    posicoes,
    naoVao,
    outros,
    podeEditar,
    limites,
}: Props) {
    const inicialFileiras = evento.palco_fileiras ?? 3;
    const inicialColunas =
        evento.palco_colunas ??
        Math.min(
            limites.colunas,
            Math.max(4, Math.ceil(cantores.length / inicialFileiras)),
        );
    const inicialMapa: Mapa = Object.fromEntries(
        posicoes.map((p) => [chave(p.fileira, p.coluna), p.coralista_id]),
    );

    const [fileiras, setFileiras] = useState(inicialFileiras);
    const [colunas, setColunas] = useState(inicialColunas);
    const [mapa, setMapa] = useState<Mapa>(inicialMapa);
    const [selecionado, setSelecionado] = useState<number | null>(null);
    const [origem, setOrigem] = useState('');
    const [salvando, setSalvando] = useState(false);

    const porId = useMemo(
        () => new Map(cantores.map((c) => [c.id, c])),
        [cantores],
    );
    const naipePorId = useMemo(
        () => new Map(naipes.map((n) => [n.id, n])),
        [naipes],
    );

    // Quem ficou fora da grade (ao diminuir) volta para "a posicionar".
    const visivel: Mapa = Object.fromEntries(
        Object.entries(mapa).filter(([k]) => {
            const [f, c] = k.split('-').map(Number);

            return f <= fileiras && c <= colunas;
        }),
    );
    const posicionados = new Set(Object.values(visivel));
    const aPosicionar = cantores.filter((c) => !posicionados.has(c.id));

    const alterado =
        fileiras !== inicialFileiras ||
        colunas !== inicialColunas ||
        JSON.stringify(Object.entries(visivel).sort()) !==
            JSON.stringify(Object.entries(inicialMapa).sort());

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Eventos', href: index() },
        { title: evento.titulo, href: show(evento.id) },
        { title: 'Mapa do palco', href: '#' },
    ];

    // Impressão e imagem usam o mapa salvo: com alterações pendentes, pede para salvar antes.
    const coral = usePage().props.auth.coral?.nome ?? '';
    const temMapaSalvo = evento.palco_fileiras !== null;
    const [gerandoImagem, setGerandoImagem] = useState(false);

    const enviarImagem = async () => {
        const lugares: Record<string, LugarImagem> = {};

        posicoes.forEach((p) => {
            const c = porId.get(p.coralista_id);
            const sigla = c ? (naipePorId.get(c.naipe_id)?.sigla ?? '') : '';

            if (c) {
                lugares[chave(p.fileira, p.coluna)] = {
                    nome: c.nome,
                    sigla,
                    detalhe: c.subnaipe ?? sigla,
                };
            }
        });

        setGerandoImagem(true);

        try {
            const imagem = await gerarImagemPalco({
                coral,
                titulo: evento.titulo,
                subtitulo: `${formatarDataComDia(evento.data)} às ${evento.hora_inicio}`,
                fileiras: evento.palco_fileiras ?? fileiras,
                colunas: evento.palco_colunas ?? colunas,
                lugares,
            });
            const arquivo = new File(
                [imagem],
                `mapa-do-palco-${evento.data}.png`,
                { type: 'image/png' },
            );

            // Celular (e alguns computadores): abre o compartilhar do aparelho, onde aparece o WhatsApp.
            if (navigator.canShare?.({ files: [arquivo] })) {
                try {
                    await navigator.share({
                        files: [arquivo],
                        title: `Mapa do palco · ${evento.titulo}`,
                        text: `Mapa do palco · ${evento.titulo} (${formatarData(evento.data)})`,
                    });
                } catch (erro) {
                    if ((erro as Error).name !== 'AbortError') {
                        throw erro;
                    }
                }

                return;
            }

            // Sem compartilhamento de arquivos: baixa a imagem para anexar no WhatsApp Web.
            const url = URL.createObjectURL(arquivo);
            const link = document.createElement('a');
            link.href = url;
            link.download = arquivo.name;
            link.click();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            avisarSucesso(
                'Imagem baixada. No WhatsApp, abra o grupo, clique no clipe (anexar) e escolha a imagem.',
            );
        } catch {
            avisarErro('Não foi possível gerar a imagem do mapa.');
        } finally {
            setGerandoImagem(false);
        }
    };

    /** Põe a pessoa no lugar. Se estiver ocupado, troca: quem estava lá vai para o lugar antigo (ou sai do palco). */
    const moverPara = (id: number, k: string) => {
        const ocupante = visivel[k];

        if (ocupante === id) {
            return;
        }

        const novo: Mapa = { ...visivel };
        const lugarAntigo = lugarDe(novo, id);

        if (lugarAntigo) {
            delete novo[lugarAntigo];
        }

        if (ocupante !== undefined && lugarAntigo) {
            novo[lugarAntigo] = ocupante;
        }

        novo[k] = id;
        setMapa(novo);
    };

    const tirar = (id: number) => {
        const novo = { ...visivel };
        const lugar = lugarDe(novo, id);

        if (lugar) {
            delete novo[lugar];
            setMapa(novo);
        }
    };

    const { arraste, iniciar, cliqueIgnorado } = useArrastar((id, alvo) => {
        if (alvo === 'fora') {
            tirar(id);
        } else if (alvo.startsWith('l:')) {
            moverPara(id, alvo.slice(2));
        }

        setSelecionado(null);
    }, podeEditar);

    /** Alternativa ao arraste: toque num nome e depois no lugar. */
    const tocarLugar = (fileira: number, coluna: number) => {
        if (!podeEditar || cliqueIgnorado()) {
            return;
        }

        const k = chave(fileira, coluna);
        const ocupante = visivel[k];

        if (selecionado === null) {
            if (ocupante !== undefined) {
                setSelecionado(ocupante);
            }

            return;
        }

        if (ocupante !== selecionado) {
            moverPara(selecionado, k);
        }

        setSelecionado(null);
    };

    const tirarDoPalco = () => {
        if (selecionado !== null) {
            tirar(selecionado);
            setSelecionado(null);
        }
    };

    /** Preenche coluna a coluna, na ordem dos naipes (S à esquerda de quem olha … B à direita). */
    const distribuir = async () => {
        if (posicionados.size > 0) {
            const ok = await confirmar({
                titulo: 'Refazer o mapa por naipe?',
                texto: 'As posições atuais serão substituídas. Você ainda pode ajustar e só vale depois de salvar.',
                botao: 'Distribuir',
            });

            if (!ok) {
                return;
            }
        }

        const ordem = new Map(naipes.map((n, i) => [n.id, i]));
        const lista = [...cantores].sort(
            (a, b) =>
                (ordem.get(a.naipe_id) ?? 99) - (ordem.get(b.naipe_id) ?? 99) ||
                (a.subnaipe ?? '').localeCompare(b.subnaipe ?? '') ||
                a.nome.localeCompare(b.nome),
        );
        const cols = Math.min(
            limites.colunas,
            Math.max(colunas, Math.ceil(lista.length / fileiras)),
        );
        const novo: Mapa = {};
        let i = 0;

        for (let c = 1; c <= cols && i < lista.length; c++) {
            for (let f = fileiras; f >= 1 && i < lista.length; f--) {
                novo[chave(f, c)] = lista[i++].id;
            }
        }

        setColunas(cols);
        setMapa(novo);
        setSelecionado(null);
    };

    const salvar = () => {
        router.put(
            update(evento.id).url,
            {
                fileiras,
                colunas,
                posicoes: Object.entries(visivel).map(([k, id]) => {
                    const [fileira, coluna] = k.split('-').map(Number);

                    return { coralista_id: id, fileira, coluna };
                }),
            },
            {
                preserveScroll: true,
                onStart: () => setSalvando(true),
                onFinish: () => setSalvando(false),
                onError: (erros) =>
                    avisarErro(
                        Object.values(erros)[0] ?? 'Revise o mapa.',
                        'Não foi possível salvar o mapa',
                    ),
            },
        );
    };

    const copiarDeOutro = async () => {
        if (!origem) {
            return;
        }

        const ok = await confirmar({
            titulo: 'Copiar o mapa desse evento?',
            texto: 'O mapa atual é substituído. Só vem quem também canta neste evento; os outros ficam para posicionar.',
            botao: 'Copiar mapa',
        });

        if (ok) {
            router.post(
                copiar(evento.id).url,
                { origem_id: origem },
                { preserveScroll: true },
            );
        }
    };

    const contador = (
        valor: number,
        mudar: (n: number) => void,
        maximo: number,
        rotulo: string,
    ) => (
        <div className="flex items-center gap-2">
            <span className="text-sm text-muted-foreground">{rotulo}</span>
            <div className="inline-flex items-center rounded-md border">
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-8 max-md:size-11"
                    aria-label={`Menos ${rotulo.toLowerCase()}`}
                    disabled={valor <= 1}
                    onClick={() => mudar(valor - 1)}
                >
                    <Minus />
                </Button>
                <span className="w-7 text-center text-sm font-medium tabular-nums">
                    {valor}
                </span>
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-8 max-md:size-11"
                    aria-label={`Mais ${rotulo.toLowerCase()}`}
                    disabled={valor >= maximo}
                    onClick={() => mudar(valor + 1)}
                >
                    <Plus />
                </Button>
            </div>
        </div>
    );

    const sel = selecionado !== null ? porId.get(selecionado) : undefined;
    const arrastado = arraste ? porId.get(arraste.id) : undefined;
    // Evita seleção de texto e o menu de "toque longo" do celular nos itens arrastáveis.
    const arrastavel =
        'select-none touch-manipulation [-webkit-touch-callout:none]';

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Palco – ${evento.titulo}`} />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Mapa do palco"
                        description={`${evento.titulo} · ${formatarDataComDia(evento.data)} às ${evento.hora_inicio}`}
                    />
                    {temMapaSalvo && (
                        <div className="flex flex-col items-end gap-1">
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    variant="outline"
                                    asChild={!alterado}
                                    disabled={alterado}
                                >
                                    {alterado ? (
                                        <span>
                                            <Printer /> Imprimir
                                        </span>
                                    ) : (
                                        <a
                                            href={imprimir(evento.id).url}
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            <Printer /> Imprimir
                                        </a>
                                    )}
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={enviarImagem}
                                    disabled={alterado || gerandoImagem}
                                >
                                    <ImageDown /> Imagem para WhatsApp
                                </Button>
                            </div>
                            {alterado && (
                                <p className="text-xs text-muted-foreground">
                                    Salve o mapa para imprimir ou gerar a
                                    imagem.
                                </p>
                            )}
                        </div>
                    )}
                </div>

                {cantores.length === 0 ? (
                    <>
                        <p className="max-w-3xl rounded-lg border border-dashed p-8 text-center text-muted-foreground">
                            Monte a escala do evento primeiro: só entra no palco
                            quem está na escala e não recusou.
                        </p>
                        <ListaNaoVao lista={naoVao} naipes={naipes} />
                    </>
                ) : (
                    <>
                        {podeEditar && (
                            <div className="flex flex-wrap items-center gap-4">
                                {contador(
                                    fileiras,
                                    setFileiras,
                                    limites.fileiras,
                                    'Fileiras',
                                )}
                                {contador(
                                    colunas,
                                    setColunas,
                                    limites.colunas,
                                    'Colunas',
                                )}
                                <Button variant="outline" onClick={distribuir}>
                                    <Shuffle /> Distribuir por naipe
                                </Button>
                            </div>
                        )}

                        {podeEditar && (
                            <div
                                className={cn(
                                    'rounded-lg border p-3 text-sm',
                                    sel && 'border-primary bg-primary/5',
                                )}
                                aria-live="polite"
                            >
                                {sel ? (
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span>
                                            <strong>{sel.nome}</strong>{' '}
                                            selecionado(a). Toque num lugar
                                            {posicionados.has(sel.id)
                                                ? ' para mudar ou trocar de lugar.'
                                                : ' vazio ou ocupado para posicionar.'}
                                        </span>
                                        <div className="flex gap-2">
                                            {posicionados.has(sel.id) && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={tirarDoPalco}
                                                >
                                                    <UserMinus /> Tirar do palco
                                                </Button>
                                            )}
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    setSelecionado(null)
                                                }
                                            >
                                                Desfazer seleção
                                            </Button>
                                        </div>
                                    </div>
                                ) : (
                                    <span className="text-muted-foreground">
                                        Arraste os nomes até os lugares (no
                                        celular, toque e segure antes de
                                        arrastar). Soltar em cima de alguém
                                        troca os dois de lugar. Se preferir,
                                        toque num nome e depois no lugar.
                                    </span>
                                )}
                            </div>
                        )}

                        {(aPosicionar.length > 0 || arraste) && (
                            <section
                                data-alvo="fora"
                                className={cn(
                                    'space-y-2 rounded-lg p-2 transition-colors',
                                    arraste &&
                                        'border border-dashed border-muted-foreground/40',
                                    arraste?.alvo === 'fora' &&
                                        'border-primary bg-primary/5',
                                )}
                            >
                                <h3 className="text-sm font-medium">
                                    Para posicionar ({aPosicionar.length})
                                    {arraste &&
                                        posicionados.has(arraste.id) && (
                                            <span className="ml-2 font-normal text-muted-foreground">
                                                Solte aqui para tirar do palco
                                            </span>
                                        )}
                                </h3>
                                <div className="flex flex-wrap gap-2">
                                    {aPosicionar.map((c) => (
                                        <button
                                            key={c.id}
                                            type="button"
                                            disabled={!podeEditar}
                                            onPointerDown={iniciar(c.id)}
                                            onContextMenu={(e) =>
                                                e.preventDefault()
                                            }
                                            onClick={() =>
                                                !cliqueIgnorado() &&
                                                setSelecionado(
                                                    selecionado === c.id
                                                        ? null
                                                        : c.id,
                                                )
                                            }
                                            className={cn(
                                                'cursor-grab rounded-full border px-3 py-1 text-sm disabled:cursor-default max-md:py-2.5',
                                                arrastavel,
                                                arraste?.id === c.id &&
                                                    'opacity-40',
                                                corDoNaipe(
                                                    naipePorId.get(c.naipe_id)
                                                        ?.sigla,
                                                ),
                                                selecionado === c.id &&
                                                    'ring-2 ring-primary ring-offset-2 ring-offset-background',
                                            )}
                                        >
                                            {nomeCurto(c.nome)}
                                            <span className="ml-1 text-xs opacity-70">
                                                {c.subnaipe ??
                                                    naipePorId.get(c.naipe_id)
                                                        ?.sigla}
                                            </span>
                                        </button>
                                    ))}
                                </div>
                            </section>
                        )}

                        <section className="space-y-2">
                            <p className="text-center text-xs tracking-wide text-muted-foreground uppercase">
                                Fundo do palco
                            </p>
                            <div className="overflow-x-auto pb-2">
                                <div
                                    className="mx-auto grid w-max gap-1.5"
                                    style={{
                                        gridTemplateColumns: `repeat(${colunas}, minmax(5.25rem, 1fr))`,
                                    }}
                                >
                                    {Array.from(
                                        { length: fileiras },
                                        (_, i) => fileiras - i,
                                    ).flatMap((f) =>
                                        Array.from(
                                            { length: colunas },
                                            (_, j) => j + 1,
                                        ).map((c) => {
                                            const id = visivel[chave(f, c)];
                                            const cantor =
                                                id !== undefined
                                                    ? porId.get(id)
                                                    : undefined;
                                            const naipe = cantor
                                                ? naipePorId.get(
                                                      cantor.naipe_id,
                                                  )
                                                : undefined;

                                            return (
                                                <button
                                                    key={chave(f, c)}
                                                    type="button"
                                                    data-alvo={`l:${chave(f, c)}`}
                                                    onPointerDown={
                                                        id !== undefined
                                                            ? iniciar(id)
                                                            : undefined
                                                    }
                                                    onContextMenu={(e) =>
                                                        e.preventDefault()
                                                    }
                                                    onClick={() =>
                                                        tocarLugar(f, c)
                                                    }
                                                    disabled={!podeEditar}
                                                    aria-label={
                                                        cantor
                                                            ? `Fileira ${f}, coluna ${c}: ${cantor.nome}`
                                                            : `Fileira ${f}, coluna ${c}: vazio`
                                                    }
                                                    className={cn(
                                                        'flex h-28 flex-col items-center justify-center gap-0.5 rounded-md border px-1 text-center text-xs leading-tight transition-shadow disabled:cursor-default',
                                                        arrastavel,
                                                        podeEditar &&
                                                            (cantor
                                                                ? 'cursor-grab'
                                                                : 'cursor-pointer'),
                                                        arraste?.id === id &&
                                                            id !== undefined &&
                                                            'opacity-40',
                                                        arraste?.alvo ===
                                                            `l:${chave(f, c)}` &&
                                                            'ring-2 ring-primary ring-offset-2 ring-offset-background',
                                                        cantor
                                                            ? corDoNaipe(
                                                                  naipe?.sigla,
                                                              )
                                                            : 'border-dashed text-muted-foreground/60 hover:bg-muted',
                                                        cantor?.confirmacao ===
                                                            'pendente' &&
                                                            'border-dashed',
                                                        selecionado !== null &&
                                                            id ===
                                                                selecionado &&
                                                            'ring-2 ring-primary ring-offset-2 ring-offset-background',
                                                    )}
                                                >
                                                    {cantor ? (
                                                        <>
                                                            <MiniaturaCoralista
                                                                nome={
                                                                    cantor.nome
                                                                }
                                                                src={
                                                                    cantor.miniatura
                                                                }
                                                                className="size-14 shrink-0 bg-background/60"
                                                            />
                                                            <span className="line-clamp-1 font-medium">
                                                                {nomeCurto(
                                                                    cantor.nome,
                                                                )}
                                                            </span>
                                                            <span className="opacity-70">
                                                                {cantor.subnaipe ??
                                                                    naipe?.sigla}
                                                            </span>
                                                        </>
                                                    ) : (
                                                        podeEditar && '+'
                                                    )}
                                                </button>
                                            );
                                        }),
                                    )}
                                </div>
                            </div>
                            <p className="text-center text-xs tracking-wide text-muted-foreground uppercase">
                                Frente · público
                            </p>
                        </section>

                        <div className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                            {naipes.map((n) => (
                                <span
                                    key={n.id}
                                    className={cn(
                                        'rounded border px-2 py-0.5',
                                        corDoNaipe(n.sigla),
                                    )}
                                >
                                    {n.nome}
                                </span>
                            ))}
                            <span>
                                Borda tracejada = presença ainda a confirmar.
                            </span>
                        </div>

                        <ListaNaoVao lista={naoVao} naipes={naipes} />

                        {podeEditar && (
                            <div className="sticky bottom-0 -mx-4 flex flex-wrap items-center justify-between gap-3 border-t bg-background/95 p-4 backdrop-blur">
                                <p className="text-sm text-muted-foreground">
                                    {posicionados.size} de {cantores.length}{' '}
                                    posicionados
                                    {alterado && (
                                        <span className="ml-2 font-medium text-amber-700 dark:text-amber-300">
                                            · alterações não salvas
                                        </span>
                                    )}
                                </p>
                                <div className="flex gap-2">
                                    <Button variant="outline" asChild>
                                        <Link href={show(evento.id)}>
                                            Voltar
                                        </Link>
                                    </Button>
                                    <Button
                                        onClick={salvar}
                                        disabled={salvando || !alterado}
                                    >
                                        Salvar mapa
                                    </Button>
                                </div>
                            </div>
                        )}

                        {podeEditar && outros.length > 0 && (
                            <section className="max-w-xl space-y-2 rounded-lg border p-4">
                                <h3 className="font-medium">
                                    Copiar de outro evento
                                </h3>
                                <p className="text-sm text-muted-foreground">
                                    Reaproveita a arrumação de um evento
                                    anterior.
                                </p>
                                <div className="flex gap-2">
                                    <NativeSelect
                                        aria-label="Evento de origem"
                                        vazio="Escolha o evento"
                                        opcoes={outros}
                                        value={origem}
                                        onChange={(e) =>
                                            setOrigem(e.target.value)
                                        }
                                    />
                                    <Button
                                        variant="outline"
                                        disabled={!origem}
                                        onClick={copiarDeOutro}
                                    >
                                        <Copy /> Copiar
                                    </Button>
                                </div>
                            </section>
                        )}
                    </>
                )}
            </div>
            {arraste && arrastado && (
                <div
                    aria-hidden
                    className={cn(
                        'pointer-events-none fixed z-50 -translate-x-1/2 -translate-y-[130%] rounded-full border px-3 py-1 text-sm font-medium shadow-lg',
                        corDoNaipe(naipePorId.get(arrastado.naipe_id)?.sigla),
                    )}
                    style={{ left: arraste.x, top: arraste.y }}
                >
                    {nomeCurto(arrastado.nome)}
                </div>
            )}
        </AppLayout>
    );
}
