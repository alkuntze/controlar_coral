import { Head, Link, router } from '@inertiajs/react';
import { Lock, Pencil, Plus, Trash2 } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { create, destroy, edit, index } from '@/routes/perfis';
import type { BreadcrumbItem } from '@/types';

type Perfil = {
    id: number;
    nome: string;
    descricao: string | null;
    administrador: boolean;
    so_proprio_naipe: boolean;
    permissoes: number;
    usuarios: number;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Perfis de acesso', href: index() },
];

export default function PerfisIndex({
    perfis,
    totalPermissoes,
}: {
    perfis: Perfil[];
    totalPermissoes: number;
}) {
    const excluir = async (perfil: Perfil) => {
        const ok = await confirmar({
            titulo: `Excluir o perfil ${perfil.nome}?`,
            texto: 'O perfil deixa de existir neste coral.',
            botao: 'Excluir perfil',
            perigo: true,
        });

        if (ok) {
            router.delete(destroy(perfil.id).url, { preserveScroll: true });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Perfis de acesso" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Perfis de acesso"
                        description="O que cada perfil pode ver e fazer neste coral. Cada usuário tem um perfil."
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Novo perfil
                        </Link>
                    </Button>
                </div>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Perfil</TableHead>
                            <TableHead>Alcance</TableHead>
                            <TableHead>Permissões</TableHead>
                            <TableHead>Usuários</TableHead>
                            <TableHead className="w-24" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {perfis.map((perfil) => (
                            <TableRow key={perfil.id}>
                                <TableCell>
                                    <div className="font-medium">
                                        {perfil.nome}
                                    </div>
                                    {perfil.descricao && (
                                        <div className="text-sm text-muted-foreground">
                                            {perfil.descricao}
                                        </div>
                                    )}
                                </TableCell>
                                <TableCell>
                                    {perfil.so_proprio_naipe ? (
                                        <Badge variant="secondary">
                                            Só o próprio naipe
                                        </Badge>
                                    ) : (
                                        'Todos os naipes'
                                    )}
                                </TableCell>
                                <TableCell>
                                    {perfil.administrador
                                        ? 'Acesso total'
                                        : `${perfil.permissoes} de ${totalPermissoes}`}
                                </TableCell>
                                <TableCell>{perfil.usuarios}</TableCell>
                                <TableCell className="text-right whitespace-nowrap">
                                    {perfil.administrador ? (
                                        <span
                                            className="inline-flex items-center gap-1 text-sm text-muted-foreground"
                                            title="O perfil Administrador não se edita nem se exclui"
                                        >
                                            <Lock className="size-4" /> Fixo
                                        </span>
                                    ) : (
                                        <>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                asChild
                                            >
                                                <Link
                                                    href={edit(perfil.id)}
                                                    aria-label={`Editar ${perfil.nome}`}
                                                >
                                                    <Pencil />
                                                </Link>
                                            </Button>
                                            {perfil.usuarios === 0 && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Excluir ${perfil.nome}`}
                                                    onClick={() =>
                                                        excluir(perfil)
                                                    }
                                                >
                                                    <Trash2 />
                                                </Button>
                                            )}
                                        </>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </AppLayout>
    );
}
