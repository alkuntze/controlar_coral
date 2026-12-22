import { Head, Link, router } from '@inertiajs/react';
import { Mail, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { create, index, show } from '@/routes/avisos';
import type { BreadcrumbItem } from '@/types';

type Linha = {
    id: number;
    titulo: string;
    resumo: string;
    publico: string;
    por: string | null;
    em: string;
    email_enviado: boolean;
};

type Props = {
    avisos: Paginado<Linha>;
    busca: string;
    podeCriar: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Avisos', href: index() }];

export default function AvisosIndex({ avisos, busca, podeCriar }: Props) {
    const [termo, setTermo] = useState(busca);

    const buscar = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(index().url, termo ? { busca: termo } : {}, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Avisos" />

            <div className="max-w-3xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Avisos"
                        description="Comunicados para o coral todo ou por naipe, enviados por e-mail ou pelo WhatsApp."
                    />
                    {podeCriar && (
                        <Button asChild>
                            <Link href={create()}>
                                <Plus /> Novo aviso
                            </Link>
                        </Button>
                    )}
                </div>

                <form onSubmit={buscar} className="relative" role="search">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        type="search"
                        value={termo}
                        onChange={(e) => setTermo(e.target.value)}
                        placeholder="Buscar no título ou no texto"
                        aria-label="Buscar avisos"
                        className="pl-9"
                    />
                </form>

                <ul className="divide-y rounded-lg border">
                    {avisos.data.length === 0 && (
                        <li className="p-8 text-center text-muted-foreground">
                            {busca
                                ? 'Nenhum aviso encontrado.'
                                : 'Nenhum aviso ainda.'}
                        </li>
                    )}
                    {avisos.data.map((a) => (
                        <li key={a.id}>
                            <Link
                                href={show(a.id)}
                                className="block space-y-1 p-4 hover:bg-muted/50"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <p className="font-medium">{a.titulo}</p>
                                    <Badge
                                        variant="secondary"
                                        className="shrink-0"
                                    >
                                        {a.publico}
                                    </Badge>
                                </div>
                                <p className="line-clamp-2 text-sm text-muted-foreground">
                                    {a.resumo}
                                </p>
                                <p className="flex items-center gap-2 text-xs text-muted-foreground">
                                    {a.em}
                                    {a.por && ` · ${a.por}`}
                                    {a.email_enviado && (
                                        <span className="inline-flex items-center gap-1">
                                            · <Mail className="size-3.5" />{' '}
                                            e-mail enviado
                                        </span>
                                    )}
                                </p>
                            </Link>
                        </li>
                    ))}
                </ul>

                <Paginacao pagina={avisos} />
            </div>
        </AppLayout>
    );
}
