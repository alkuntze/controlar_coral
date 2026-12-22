import { Head, Link, router } from '@inertiajs/react';
import { FileText, Headphones, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import StatusObraBadge from '@/components/status-obra-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { create, index, show } from '@/routes/obras';
import type { BreadcrumbItem } from '@/types';

type Linha = {
    id: number;
    titulo: string;
    autoria: string | null;
    formacao: string | null;
    status: string;
    status_label: string;
    ocasioes: string[];
    partituras: number;
    audios: number;
};

type Filtros = { busca: string; status: string; ocasiao: string };

type Props = {
    obras: Paginado<Linha>;
    filtros: Filtros;
    status: Opcao[];
    ocasioes: Opcao[];
    podeGerenciar: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Repertório', href: index() }];

export default function Repertorio({
    obras,
    filtros,
    status,
    ocasioes,
    podeGerenciar,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca);

    const filtrar = (novos: Partial<Filtros>) => {
        router.get(
            index().url,
            { ...filtros, busca, ...novos },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Repertório" />

            <div className="max-w-4xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Repertório"
                        description="Obras do coral com partituras e kits de ensaio por naipe"
                    />
                    {podeGerenciar && (
                        <Button asChild>
                            <Link href={create()}>
                                <Plus /> Nova obra
                            </Link>
                        </Button>
                    )}
                </div>

                <form
                    className="flex flex-wrap gap-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        filtrar({});
                    }}
                >
                    <div className="relative min-w-60 flex-1">
                        <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            className="pl-9"
                            type="search"
                            placeholder="Título, compositor ou arranjador"
                            value={busca}
                            onChange={(e) => setBusca(e.target.value)}
                        />
                    </div>
                    <NativeSelect
                        className="w-48"
                        aria-label="Situação"
                        vazio="Em uso (estudo e prontas)"
                        opcoes={status}
                        value={filtros.status}
                        onChange={(e) => filtrar({ status: e.target.value })}
                    />
                    <NativeSelect
                        className="w-44"
                        aria-label="Ocasião"
                        vazio="Todas as ocasiões"
                        opcoes={ocasioes}
                        value={filtros.ocasiao}
                        onChange={(e) => filtrar({ ocasiao: e.target.value })}
                    />
                </form>

                <ul className="divide-y rounded-lg border">
                    {obras.data.length === 0 && (
                        <li className="p-8 text-center text-muted-foreground">
                            Nenhuma obra encontrada.
                        </li>
                    )}
                    {obras.data.map((o) => (
                        <li key={o.id}>
                            <Link
                                href={show(o.id)}
                                className="flex items-start justify-between gap-4 p-4 hover:bg-muted/50"
                            >
                                <div className="min-w-0 space-y-1">
                                    <p className="font-medium">{o.titulo}</p>
                                    {(o.autoria || o.formacao) && (
                                        <p className="text-sm text-muted-foreground">
                                            {[o.autoria, o.formacao]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    )}
                                    {o.ocasioes.length > 0 && (
                                        <div className="flex flex-wrap gap-1 pt-1">
                                            {o.ocasioes.map((nome) => (
                                                <Badge
                                                    key={nome}
                                                    variant="secondary"
                                                >
                                                    {nome}
                                                </Badge>
                                            ))}
                                        </div>
                                    )}
                                </div>
                                <div className="flex shrink-0 flex-col items-end gap-2">
                                    <StatusObraBadge
                                        status={o.status}
                                        label={o.status_label}
                                    />
                                    <span className="flex gap-3 text-xs text-muted-foreground">
                                        <span
                                            className="inline-flex items-center gap-1"
                                            title="Partituras"
                                        >
                                            <FileText className="size-3.5" />
                                            {o.partituras}
                                        </span>
                                        <span
                                            className="inline-flex items-center gap-1"
                                            title="Kits de áudio"
                                        >
                                            <Headphones className="size-3.5" />
                                            {o.audios}
                                        </span>
                                    </span>
                                </div>
                            </Link>
                        </li>
                    ))}
                </ul>

                <Paginacao pagina={obras} />
            </div>
        </AppLayout>
    );
}
