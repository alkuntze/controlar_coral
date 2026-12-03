import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, Pencil, Plus, Trash2, Users } from 'lucide-react';
import Heading from '@/components/heading';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { cn } from '@/lib/utils';
import { index as whatsapp } from '@/routes/whatsapp';
import { create, destroy, edit, index } from '@/routes/whatsapp/grupos';
import type { BreadcrumbItem } from '@/types';

type Grupo = {
    id: number;
    nome: string;
    descricao: string | null;
    link_convite: string;
    ativo: boolean;
    envios: number;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'WhatsApp', href: whatsapp() },
    { title: 'Grupos', href: index() },
];

export default function GruposWhatsapp({
    grupos,
}: {
    grupos: Paginado<Grupo>;
}) {
    const excluir = async (grupo: Grupo) => {
        const ok = await confirmar({
            titulo: `Excluir o grupo ${grupo.nome}?`,
            texto: 'Ele só sai do sistema; o grupo continua existindo no WhatsApp.',
            botao: 'Excluir grupo',
            perigo: true,
        });

        if (ok) {
            router.delete(destroy(grupo.id).url, { preserveScroll: true });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Grupos do WhatsApp" />

            <div className="max-w-3xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Grupos do WhatsApp"
                        description="Os grupos do coral para onde as mensagens podem ser enviadas."
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Novo grupo
                        </Link>
                    </Button>
                </div>

                {grupos.total === 0 && (
                    <Card>
                        <CardContent className="flex flex-col items-center gap-2 py-8 text-center text-muted-foreground">
                            <Users className="size-8" />
                            Nenhum grupo cadastrado ainda.
                        </CardContent>
                    </Card>
                )}

                <ul className="space-y-3">
                    {grupos.data.map((g) => (
                        <li
                            key={g.id}
                            className={cn(
                                'flex flex-wrap items-center justify-between gap-3 rounded-lg border p-4',
                                !g.ativo && 'opacity-60',
                            )}
                        >
                            <div className="min-w-0 space-y-1">
                                <p className="flex flex-wrap items-center gap-2 font-medium">
                                    {g.nome}
                                    {!g.ativo && (
                                        <Badge variant="outline">Inativo</Badge>
                                    )}
                                </p>
                                {g.descricao && (
                                    <p className="text-sm text-muted-foreground">
                                        {g.descricao}
                                    </p>
                                )}
                                <p className="text-xs text-muted-foreground">
                                    {g.envios === 0
                                        ? 'Nenhuma mensagem enviada'
                                        : `${g.envios} mensagem(ns) enviada(s)`}
                                </p>
                            </div>
                            <div className="flex items-center gap-1">
                                <Button variant="ghost" size="icon" asChild>
                                    <a
                                        href={g.link_convite}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        aria-label={`Abrir o grupo ${g.nome} no WhatsApp`}
                                    >
                                        <ExternalLink />
                                    </a>
                                </Button>
                                <Button variant="ghost" size="icon" asChild>
                                    <Link
                                        href={edit(g.id)}
                                        aria-label={`Editar ${g.nome}`}
                                    >
                                        <Pencil />
                                    </Link>
                                </Button>
                                {g.envios === 0 && (
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Excluir ${g.nome}`}
                                        onClick={() => excluir(g)}
                                    >
                                        <Trash2 />
                                    </Button>
                                )}
                            </div>
                        </li>
                    ))}
                </ul>

                <Paginacao pagina={grupos} />
            </div>
        </AppLayout>
    );
}
