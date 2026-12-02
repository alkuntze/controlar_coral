import { Head, Link } from '@inertiajs/react';
import { CalendarX, ClipboardCheck, Plus } from 'lucide-react';
import Heading from '@/components/heading';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatarDataComDia, formatarHorario } from '@/lib/formatos';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/ensaios';
import type { BreadcrumbItem } from '@/types';

type Linha = {
    id: number;
    data: string;
    hora_inicio: string;
    hora_fim: string | null;
    local: string | null;
    cancelado: boolean;
    chamada: number;
};

type Props = {
    ensaios: Paginado<Linha>;
    aba: 'proximos' | 'anteriores';
    podeGerenciar: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Ensaios', href: index() }];

const abas = [
    { valor: 'proximos', rotulo: 'Próximos' },
    { valor: 'anteriores', rotulo: 'Anteriores' },
] as const;

export default function EnsaiosIndex({ ensaios, aba, podeGerenciar }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Ensaios" />

            <div className="max-w-3xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Ensaios"
                        description="Agenda e chamada. Cada ensaio é cadastrado um a um."
                    />
                    {podeGerenciar && (
                        <Button asChild>
                            <Link href={create()}>
                                <Plus /> Novo ensaio
                            </Link>
                        </Button>
                    )}
                </div>

                <div className="inline-flex rounded-lg bg-muted p-1">
                    {abas.map((a) => (
                        <Link
                            key={a.valor}
                            href={index({ query: { aba: a.valor } })}
                            className={cn(
                                'rounded-md px-3 py-1.5 text-sm font-medium transition-colors',
                                aba === a.valor
                                    ? 'bg-background shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {a.rotulo}
                        </Link>
                    ))}
                </div>

                <ul className="divide-y rounded-lg border">
                    {ensaios.data.length === 0 && (
                        <li className="p-8 text-center text-muted-foreground">
                            {aba === 'proximos'
                                ? 'Nenhum ensaio marcado.'
                                : 'Nenhum ensaio anterior.'}
                        </li>
                    )}
                    {ensaios.data.map((e) => (
                        <li key={e.id}>
                            <Link
                                href={show(e.id)}
                                className="flex items-center justify-between gap-4 p-4 hover:bg-muted/50"
                            >
                                <div className="min-w-0">
                                    <p
                                        className={cn(
                                            'font-medium capitalize',
                                            e.cancelado &&
                                                'text-muted-foreground line-through',
                                        )}
                                    >
                                        {formatarDataComDia(e.data)}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {formatarHorario(
                                            e.hora_inicio,
                                            e.hora_fim,
                                        )}
                                        {e.local && ` · ${e.local}`}
                                    </p>
                                </div>
                                {e.cancelado ? (
                                    <Badge variant="outline">
                                        <CalendarX /> Cancelado
                                    </Badge>
                                ) : e.chamada > 0 ? (
                                    <Badge
                                        variant="outline"
                                        className="border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200"
                                    >
                                        <ClipboardCheck /> Chamada: {e.chamada}
                                    </Badge>
                                ) : null}
                            </Link>
                        </li>
                    ))}
                </ul>

                <Paginacao pagina={ensaios} />
            </div>
        </AppLayout>
    );
}
