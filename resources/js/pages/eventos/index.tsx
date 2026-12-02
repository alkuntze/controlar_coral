import { Head, Link } from '@inertiajs/react';
import { ListMusic, Plus, Users } from 'lucide-react';
import Heading from '@/components/heading';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatarDataComDia } from '@/lib/formatos';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/eventos';
import type { BreadcrumbItem } from '@/types';

type Linha = {
    id: number;
    tipo: string;
    tipo_label: string;
    titulo: string;
    data: string;
    hora_inicio: string;
    local: string | null;
    musicas: number;
    escalados: number;
    confirmados: number;
    pendentes: number;
};

type Props = {
    eventos: Paginado<Linha>;
    aba: 'proximos' | 'anteriores';
    podeGerenciar: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Eventos', href: index() }];

const abas = [
    { valor: 'proximos', rotulo: 'Próximos' },
    { valor: 'anteriores', rotulo: 'Anteriores' },
] as const;

export default function EventosIndex({ eventos, aba, podeGerenciar }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Eventos" />

            <div className="max-w-3xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Eventos"
                        description="Cultos, missas e apresentações, com setlist, escala e mapa do palco."
                    />
                    {podeGerenciar && (
                        <Button asChild>
                            <Link href={create()}>
                                <Plus /> Novo evento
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
                    {eventos.data.length === 0 && (
                        <li className="p-8 text-center text-muted-foreground">
                            {aba === 'proximos'
                                ? 'Nenhum evento marcado.'
                                : 'Nenhum evento anterior.'}
                        </li>
                    )}
                    {eventos.data.map((e) => (
                        <li key={e.id}>
                            <Link
                                href={show(e.id)}
                                className="flex items-center justify-between gap-4 p-4 hover:bg-muted/50"
                            >
                                <div className="min-w-0 space-y-0.5">
                                    <p className="truncate font-medium">
                                        {e.titulo}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        <span className="capitalize">
                                            {formatarDataComDia(e.data)}
                                        </span>{' '}
                                        · {e.hora_inicio}
                                        {e.local && ` · ${e.local}`}
                                    </p>
                                    <p className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                                        <span>{e.tipo_label}</span>
                                        <span className="inline-flex items-center gap-1">
                                            <ListMusic className="size-3.5" />
                                            {e.musicas} música(s)
                                        </span>
                                        <span className="inline-flex items-center gap-1">
                                            <Users className="size-3.5" />
                                            {e.escalados} na escala
                                        </span>
                                    </p>
                                </div>
                                {e.escalados > 0 && (
                                    <Badge
                                        variant="outline"
                                        className={cn(
                                            'shrink-0',
                                            e.pendentes > 0
                                                ? 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200'
                                                : 'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200',
                                        )}
                                    >
                                        {e.pendentes > 0
                                            ? `${e.pendentes} a confirmar`
                                            : `${e.confirmados} confirmados`}
                                    </Badge>
                                )}
                            </Link>
                        </li>
                    ))}
                </ul>

                <Paginacao pagina={eventos} />
            </div>
        </AppLayout>
    );
}
