import { Head, Link, router } from '@inertiajs/react';
import { ChevronDown, Search, SlidersHorizontal, X } from 'lucide-react';
import { useState } from 'react';
import DataInput from '@/components/data-input';
import Exportar from '@/components/exportar';
import Heading from '@/components/heading';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { exportar, index } from '@/routes/atividades';
import type { BreadcrumbItem } from '@/types';

type Valor = string | string[] | null;

type Atividade = {
    id: number;
    em: string;
    usuario: string;
    acao: string;
    acao_label: string;
    tipo: string | null;
    alvo: string | null;
    link: string | null;
    contexto: string | null;
    mudancas: { campo: string; antes: Valor; depois: Valor }[];
    detalhes: { rotulo: string; valor: Valor }[];
    ip: string | null;
    dispositivo: string | null;
    user_agent: string | null;
    metodo: string | null;
    url: string | null;
};

type Filtros = {
    de: string;
    ate: string;
    usuario: string;
    acao: string;
    tipo: string;
    alvo: string;
    busca: string;
    /** "plataforma": registros sem coral (logins, corais). Só o administrador geral. */
    escopo: string;
};

type Props = {
    atividades: Paginado<Atividade>;
    filtros: Filtros;
    alvoDescricao: string | null;
    vePlataforma: boolean;
    opcoes: { usuarios: Opcao[]; acoes: Opcao[]; tipos: Opcao[] };
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Log do sistema', href: index() },
];

/** Cor do selo de cada ação. */
const CORES: Record<string, string> = {
    criou: 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    alterou:
        'border-sky-300 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-200',
    excluiu:
        'border-red-300 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200',
    login_falhou:
        'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200',
    login_bloqueado:
        'border-red-300 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200',
    exportou:
        'border-violet-300 bg-violet-50 text-violet-800 dark:border-violet-800 dark:bg-violet-950 dark:text-violet-200',
    enviou_whatsapp:
        'border-green-300 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200',
    enviou_email:
        'border-blue-300 bg-blue-50 text-blue-800 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-200',
};

export default function AtividadesIndex({
    atividades,
    filtros,
    alvoDescricao,
    vePlataforma,
    opcoes,
}: Props) {
    const [abertas, setAbertas] = useState<Set<number>>(new Set());
    // No celular, só a busca fica à mostra; os outros filtros abrem no botão "Filtros".
    const filtrosExtras = [
        filtros.de,
        filtros.ate,
        filtros.usuario,
        filtros.acao,
        filtros.tipo,
        filtros.escopo,
    ].filter((v) => v !== '').length;
    const [verFiltros, setVerFiltros] = useState(filtrosExtras > 0);

    const alternar = (id: number) =>
        setAbertas((atual) => {
            const novo = new Set(atual);

            if (novo.has(id)) {
                novo.delete(id);
            } else {
                novo.add(id);
            }

            return novo;
        });

    const filtrar = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        const dados = Object.fromEntries(new FormData(e.currentTarget));
        router.get(
            index().url,
            { ...dados, alvo: filtros.alvo },
            { preserveState: true },
        );
    };

    const semAlvo = () =>
        router.get(
            index().url,
            { ...filtros, alvo: '' },
            { preserveState: true },
        );

    const temFiltro = Object.entries(filtros).some(([, v]) => v !== '');

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Log do sistema" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Log do sistema"
                    description="Tudo o que foi feito no sistema: quem fez, quando, de onde e o que mudou."
                />

                <form
                    key={JSON.stringify(filtros)}
                    onSubmit={filtrar}
                    className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end"
                >
                    <div className="grid gap-2 sm:col-span-2">
                        <Label htmlFor="busca">Buscar</Label>
                        <div className="relative">
                            <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                id="busca"
                                name="busca"
                                className="pl-9"
                                placeholder="Nome, valor, e-mail, IP…"
                                defaultValue={filtros.busca}
                            />
                        </div>
                    </div>
                    <div
                        className={cn(
                            verFiltros ? 'contents' : 'hidden',
                            'sm:contents',
                        )}
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="de">De</Label>
                            <DataInput
                                id="de"
                                name="de"
                                defaultValue={filtros.de}
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="ate">Até</Label>
                            <DataInput
                                id="ate"
                                name="ate"
                                defaultValue={filtros.ate}
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="usuario">Usuário</Label>
                            <NativeSelect
                                id="usuario"
                                name="usuario"
                                vazio="Todos"
                                opcoes={opcoes.usuarios}
                                defaultValue={filtros.usuario}
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="acao">Ação</Label>
                            <NativeSelect
                                id="acao"
                                name="acao"
                                vazio="Todas"
                                opcoes={opcoes.acoes}
                                defaultValue={filtros.acao}
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="tipo">Tipo de registro</Label>
                            <NativeSelect
                                id="tipo"
                                name="tipo"
                                vazio="Todos"
                                opcoes={opcoes.tipos}
                                defaultValue={filtros.tipo}
                            />
                        </div>
                        {vePlataforma && (
                            <div className="grid gap-2">
                                <Label htmlFor="escopo">Registros</Label>
                                <NativeSelect
                                    id="escopo"
                                    name="escopo"
                                    vazio="Deste coral"
                                    opcoes={[
                                        {
                                            value: 'plataforma',
                                            label: 'Da plataforma (logins, corais)',
                                        },
                                    ]}
                                    defaultValue={filtros.escopo}
                                />
                            </div>
                        )}
                    </div>
                    <div className="flex gap-2 sm:col-span-2 lg:col-span-1">
                        <Button
                            type="button"
                            variant="outline"
                            className="sm:hidden"
                            aria-expanded={verFiltros}
                            onClick={() => setVerFiltros((v) => !v)}
                        >
                            <SlidersHorizontal /> Filtros
                            {filtrosExtras > 0 && ` (${filtrosExtras})`}
                        </Button>
                        <Button type="submit" className="flex-1">
                            Filtrar
                        </Button>
                        {temFiltro && (
                            <Button variant="outline" asChild>
                                <Link href={index()}>Limpar</Link>
                            </Button>
                        )}
                    </div>
                </form>

                {filtros.alvo !== '' && (
                    <div className="flex flex-wrap items-center gap-2 rounded-md border bg-muted/40 px-3 py-2 text-sm">
                        Histórico de:
                        <span className="font-medium">
                            {alvoDescricao ?? `#${filtros.alvo}`}
                        </span>
                        <Button
                            variant="ghost"
                            size="sm"
                            className="ml-auto h-7"
                            onClick={semAlvo}
                        >
                            <X /> Ver todos
                        </Button>
                    </div>
                )}

                <Exportar csv={exportar({ query: filtros }).url} />

                {atividades.total === 0 ? (
                    <p className="rounded-lg border p-8 text-center text-muted-foreground">
                        Nenhuma atividade encontrada.
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {atividades.data.map((a) => (
                            <Linha
                                key={a.id}
                                a={a}
                                aberta={abertas.has(a.id)}
                                alternar={() => alternar(a.id)}
                            />
                        ))}
                    </ul>
                )}

                <Paginacao pagina={atividades} />
            </div>
        </AppLayout>
    );
}

function Linha({
    a,
    aberta,
    alternar,
}: {
    a: Atividade;
    aberta: boolean;
    alternar: () => void;
}) {
    const resumo =
        a.mudancas.length > 0
            ? `${a.mudancas.length} ${a.mudancas.length === 1 ? 'campo' : 'campos'}`
            : null;

    return (
        <li>
            <button
                type="button"
                onClick={alternar}
                aria-expanded={aberta}
                className="flex w-full items-start gap-3 px-4 py-3 text-left hover:bg-muted/50"
            >
                <div className="min-w-0 flex-1 space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge
                            variant="outline"
                            className={cn('shrink-0', CORES[a.acao])}
                        >
                            {a.acao_label}
                        </Badge>
                        {a.tipo && (
                            <span className="text-sm text-muted-foreground">
                                {a.tipo}
                            </span>
                        )}
                        {a.alvo && (
                            <span className="min-w-0 font-medium break-words">
                                {a.alvo}
                            </span>
                        )}
                        {a.contexto && (
                            <span className="text-sm text-muted-foreground">
                                · {a.contexto}
                            </span>
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {a.em} · {a.usuario}
                        {a.ip && ` · ${a.ip}`}
                        {resumo && ` · ${resumo}`}
                    </p>
                </div>
                <ChevronDown
                    className={cn(
                        'mt-1 size-4 shrink-0 text-muted-foreground transition-transform',
                        aberta && 'rotate-180',
                    )}
                />
            </button>

            {aberta && <Detalhes a={a} />}
        </li>
    );
}

function Detalhes({ a }: { a: Atividade }) {
    const soDepois = a.acao === 'criou';
    const soAntes = a.acao === 'excluiu';

    return (
        <div className="space-y-4 border-t bg-muted/20 px-4 py-4 text-sm">
            {a.link && (
                <Link
                    href={a.link}
                    className="text-primary underline-offset-4 hover:underline"
                >
                    Abrir o registro
                </Link>
            )}

            {a.mudancas.length > 0 && (
                <div className="overflow-hidden rounded-md border bg-background">
                    <div className="hidden grid-cols-[minmax(8rem,1fr)_2fr_2fr] gap-3 border-b bg-muted/50 px-3 py-2 text-xs font-medium text-muted-foreground sm:grid">
                        <span>Campo</span>
                        <span>{soAntes ? 'Valor' : 'Antes'}</span>
                        <span>{soDepois ? 'Valor' : 'Depois'}</span>
                    </div>
                    <ul className="divide-y">
                        {a.mudancas.map((m) => (
                            <li
                                key={m.campo}
                                className="grid gap-1 px-3 py-2 sm:grid-cols-[minmax(8rem,1fr)_2fr_2fr] sm:gap-3"
                            >
                                <span className="font-medium">{m.campo}</span>
                                {!soDepois && (
                                    <Celula
                                        rotulo={soAntes ? 'Valor' : 'Antes'}
                                        valor={m.antes}
                                        className={
                                            soAntes
                                                ? undefined
                                                : 'text-red-700 dark:text-red-300'
                                        }
                                    />
                                )}
                                {soDepois && (
                                    <span className="hidden sm:block" />
                                )}
                                {!soAntes && (
                                    <Celula
                                        rotulo={soDepois ? 'Valor' : 'Depois'}
                                        valor={m.depois}
                                        className={
                                            soDepois
                                                ? undefined
                                                : 'text-emerald-700 dark:text-emerald-300'
                                        }
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {a.detalhes.length > 0 && (
                <dl className="grid gap-x-4 gap-y-2 sm:grid-cols-[max-content_1fr]">
                    {a.detalhes.map((d) => (
                        <div key={d.rotulo} className="contents">
                            <dt className="text-muted-foreground">
                                {d.rotulo}
                            </dt>
                            <dd className="mb-1 break-words whitespace-pre-line sm:mb-0">
                                <Texto valor={d.valor} />
                            </dd>
                        </div>
                    ))}
                </dl>
            )}

            <dl className="grid gap-x-4 gap-y-1 text-xs text-muted-foreground sm:grid-cols-[max-content_1fr]">
                <dt>Quando</dt>
                <dd>{a.em}</dd>
                <dt>Quem</dt>
                <dd>{a.usuario}</dd>
                {a.ip && (
                    <>
                        <dt>IP</dt>
                        <dd>{a.ip}</dd>
                    </>
                )}
                {a.dispositivo && (
                    <>
                        <dt>Dispositivo</dt>
                        <dd title={a.user_agent ?? undefined}>
                            {a.dispositivo}
                        </dd>
                    </>
                )}
                {a.url && (
                    <>
                        <dt>Endereço</dt>
                        <dd className="break-all">
                            {a.metodo} {a.url}
                        </dd>
                    </>
                )}
            </dl>
        </div>
    );
}

function Celula({
    rotulo,
    valor,
    className,
}: {
    rotulo: string;
    valor: Valor;
    className?: string;
}) {
    return (
        <div className={cn('min-w-0 break-words', className)}>
            <span className="mr-1 text-xs text-muted-foreground sm:hidden">
                {rotulo}:
            </span>
            <Texto valor={valor} />
        </div>
    );
}

function Texto({ valor }: { valor: Valor }) {
    if (valor === null) {
        return <span className="text-muted-foreground">—</span>;
    }

    if (Array.isArray(valor)) {
        return valor.length === 0 ? (
            <span className="text-muted-foreground">(vazio)</span>
        ) : (
            <ul className="list-inside list-disc">
                {valor.map((v, i) => (
                    <li key={i}>{v}</li>
                ))}
            </ul>
        );
    }

    return <span className="whitespace-pre-line">{valor}</span>;
}
