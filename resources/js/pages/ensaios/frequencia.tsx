import { Head, Link, router } from '@inertiajs/react';
import { useRef } from 'react';
import DataInput from '@/components/data-input';
import Exportar from '@/components/exportar';
import Heading from '@/components/heading';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import Percentual from '@/components/percentual';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { frequencia } from '@/routes';
import {
    exportar as exportarFrequencia,
    imprimir as imprimirFrequencia,
} from '@/routes/frequencia';
import type { BreadcrumbItem } from '@/types';

type Origem = 'ensaios' | 'eventos';

const abas: { valor: Origem; rotulo: string }[] = [
    { valor: 'ensaios', rotulo: 'Ensaios' },
    { valor: 'eventos', rotulo: 'Eventos' },
];

type Totais = {
    total: number;
    presentes: number;
    atrasos: number;
    faltas: number;
    justificadas: number;
    percentual: number;
};

type Props = {
    filtros: {
        de: string;
        ate: string;
        naipe: string;
        origem: Origem;
        /** Aba Eventos: um evento só (id) ou "" para todos. */
        evento: string;
    };
    /** Aba Eventos: eventos do período com chamada ("24/12/2026 às 19:30 · Título"). */
    eventos: Opcao[];
    /** Ensaios ou eventos com chamada no período. */
    realizados: number;
    porNaipe: (Totais & { naipe_id: number; naipe: string })[];
    porCoralista: Paginado<
        Totais & {
            coralista_id: number;
            nome: string;
            naipe: string | null;
        }
    >;
    naipes: Opcao[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Frequência', href: frequencia() },
];

function Colunas() {
    return (
        <>
            <TableHead className="text-right">P</TableHead>
            <TableHead className="text-right">A</TableHead>
            <TableHead className="text-right">F</TableHead>
            <TableHead className="text-right">FJ</TableHead>
            <TableHead>Presença</TableHead>
        </>
    );
}

function Celulas({ l }: { l: Totais }) {
    return (
        <>
            <TableCell className="text-right tabular-nums">
                {l.presentes}
            </TableCell>
            <TableCell className="text-right tabular-nums">
                {l.atrasos}
            </TableCell>
            <TableCell className="text-right tabular-nums">
                {l.faltas}
            </TableCell>
            <TableCell className="text-right tabular-nums">
                {l.justificadas}
            </TableCell>
            <TableCell>
                <Percentual valor={l.percentual} />
            </TableCell>
        </>
    );
}

export default function Frequencia({
    filtros,
    realizados,
    porNaipe,
    porCoralista,
    naipes,
    eventos: eventosDoPeriodo,
}: Props) {
    const eventos = filtros.origem === 'eventos';
    const formulario = useRef<HTMLFormElement>(null);
    const eventoEscolhido = eventosDoPeriodo.find(
        (e) => String(e.value) === filtros.evento,
    );

    // Na aba Eventos, mudar as datas (ou o evento) já aplica o filtro e atualiza a lista de eventos.
    const aplicarSeMudou = (valor: string | null, atual: string) => {
        if (eventos && valor && valor !== atual) {
            formulario.current?.requestSubmit();
        }
    };

    const filtrar = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        const dados = Object.fromEntries(new FormData(e.currentTarget));
        router.get(frequencia().url, dados, { preserveState: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Frequência" />

            <div className="max-w-4xl space-y-6 p-4">
                <Heading
                    title="Frequência"
                    description={
                        eventos
                            ? 'Chamada feita depois de cada evento: só conta quem estava na escala. Atraso conta como presença.'
                            : 'Atraso conta como presença. Ensaios cancelados ficam de fora.'
                    }
                />

                <nav className="flex gap-1 border-b" aria-label="Origem">
                    {abas.map((a) => (
                        <Link
                            key={a.valor}
                            href={frequencia({
                                query: {
                                    ...filtros,
                                    evento: '',
                                    origem: a.valor,
                                },
                            })}
                            preserveScroll
                            className={cn(
                                '-mb-px border-b-2 px-4 py-2 text-sm font-medium transition-colors',
                                filtros.origem === a.valor
                                    ? 'border-primary text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {a.rotulo}
                        </Link>
                    ))}
                </nav>

                <Exportar
                    csv={exportarFrequencia({ query: filtros }).url}
                    imprimir={imprimirFrequencia({ query: filtros }).url}
                />

                <form
                    key={`${filtros.de}-${filtros.ate}-${filtros.evento}`}
                    ref={formulario}
                    onSubmit={filtrar}
                    className="grid gap-4 sm:grid-cols-4 sm:items-end"
                >
                    <input type="hidden" name="origem" value={filtros.origem} />
                    <div className="grid gap-2">
                        <Label htmlFor="de">De</Label>
                        <DataInput
                            id="de"
                            name="de"
                            defaultValue={filtros.de}
                            onDataChange={(iso) =>
                                aplicarSeMudou(iso, filtros.de)
                            }
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="ate">Até</Label>
                        <DataInput
                            id="ate"
                            name="ate"
                            defaultValue={filtros.ate}
                            onDataChange={(iso) =>
                                aplicarSeMudou(iso, filtros.ate)
                            }
                        />
                    </div>
                    {naipes.length > 0 && (
                        <div className="grid gap-2">
                            <Label htmlFor="naipe">Naipe</Label>
                            <NativeSelect
                                id="naipe"
                                name="naipe"
                                vazio="Todos"
                                opcoes={naipes}
                                defaultValue={filtros.naipe}
                            />
                        </div>
                    )}
                    <Button type="submit">Filtrar</Button>
                    {eventos && (
                        <div className="grid gap-2 sm:col-span-4">
                            <Label htmlFor="evento">Evento</Label>
                            <NativeSelect
                                id="evento"
                                name="evento"
                                vazio={
                                    eventosDoPeriodo.length === 0
                                        ? 'Nenhum evento com chamada no período'
                                        : `Todos os eventos do período (${eventosDoPeriodo.length})`
                                }
                                opcoes={eventosDoPeriodo}
                                defaultValue={filtros.evento}
                                onChange={(e) =>
                                    aplicarSeMudou(
                                        e.target.value || 'todos',
                                        filtros.evento || 'todos',
                                    )
                                }
                            />
                        </div>
                    )}
                </form>

                <p className="text-sm text-muted-foreground">
                    {eventoEscolhido
                        ? `Só o evento ${eventoEscolhido.label}.`
                        : realizados === 0
                          ? `Nenhum ${eventos ? 'evento' : 'ensaio'} com chamada no período.`
                          : `${realizados} ${eventos ? 'evento(s)' : 'ensaio(s)'} com chamada no período.`}
                </p>

                {porNaipe.length > 0 && (
                    <section className="space-y-3">
                        <h3 className="font-medium">Por naipe</h3>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Naipe</TableHead>
                                    <Colunas />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {porNaipe.map((l) => (
                                    <TableRow key={l.naipe_id}>
                                        <TableCell className="font-medium">
                                            {l.naipe}
                                        </TableCell>
                                        <Celulas l={l} />
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </section>
                )}

                {porCoralista.total > 0 && (
                    <section className="space-y-3">
                        <h3 className="font-medium">
                            Por coralista{' '}
                            <span className="text-sm font-normal text-muted-foreground">
                                (menor presença primeiro)
                            </span>
                        </h3>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Coralista</TableHead>
                                    <Colunas />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {porCoralista.data.map((l) => (
                                    <TableRow key={l.coralista_id}>
                                        <TableCell>
                                            <span className="font-medium">
                                                {l.nome}
                                            </span>
                                            {l.naipe && (
                                                <span className="ml-2 text-xs text-muted-foreground">
                                                    {l.naipe}
                                                </span>
                                            )}
                                        </TableCell>
                                        <Celulas l={l} />
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                        <Paginacao pagina={porCoralista} />
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
