import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import Heading from '@/components/heading';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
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
import { create, destroy, edit, index } from '@/routes/usuarios';
import type { BreadcrumbItem } from '@/types';

type Usuario = {
    id: number;
    name: string;
    email: string;
    perfil: string;
    /** Perfil só do próprio naipe: nome do naipe liderado, ou false se não lidera nenhum. */
    naipe: string | false | null;
    coralista: string | null;
    ativo: boolean;
    master: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Usuários', href: index() }];

export default function UsuariosIndex({
    usuarios,
}: {
    usuarios: Paginado<Usuario>;
}) {
    const excluir = async (usuario: Usuario) => {
        const ok = await confirmar({
            titulo: `Remover ${usuario.name} deste coral?`,
            texto: 'A pessoa perde o acesso a este coral. A conta continua valendo nos outros corais, e o cadastro de coralista, se houver, continua.',
            botao: 'Remover do coral',
            perigo: true,
        });

        if (ok) {
            router.delete(destroy(usuario.id).url, { preserveScroll: true });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Usuários" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Usuários"
                        description="Quem acessa este coral e com qual perfil. Líderes de naipe também recebem acesso pela ficha do coralista."
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Novo usuário
                        </Link>
                    </Button>
                </div>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nome</TableHead>
                            <TableHead>E-mail</TableHead>
                            <TableHead>Perfil</TableHead>
                            <TableHead>Naipe</TableHead>
                            <TableHead>Coralista</TableHead>
                            <TableHead>Situação</TableHead>
                            <TableHead className="w-24" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {usuarios.data.map((usuario) => (
                            <TableRow key={usuario.id}>
                                <TableCell className="font-medium">
                                    {usuario.name}
                                    {usuario.master && (
                                        <Badge
                                            variant="secondary"
                                            className="ml-2"
                                        >
                                            Master
                                        </Badge>
                                    )}
                                </TableCell>
                                <TableCell>{usuario.email}</TableCell>
                                <TableCell>{usuario.perfil}</TableCell>
                                <TableCell>
                                    {usuario.naipe === false ? (
                                        <span className="text-amber-700 dark:text-amber-300">
                                            Não lidera naipe
                                        </span>
                                    ) : (
                                        (usuario.naipe ?? '—')
                                    )}
                                </TableCell>
                                <TableCell>
                                    {usuario.coralista ?? '—'}
                                </TableCell>
                                <TableCell>
                                    {usuario.ativo ? (
                                        <Badge variant="outline">Ativo</Badge>
                                    ) : (
                                        <Badge variant="destructive">
                                            Inativo
                                        </Badge>
                                    )}
                                </TableCell>
                                <TableCell className="text-right whitespace-nowrap">
                                    <Button variant="ghost" size="icon" asChild>
                                        <Link
                                            href={edit(usuario.id)}
                                            aria-label={`Editar ${usuario.name}`}
                                        >
                                            <Pencil />
                                        </Link>
                                    </Button>
                                    {!usuario.master && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label={`Remover ${usuario.name} do coral`}
                                            onClick={() => excluir(usuario)}
                                        >
                                            <Trash2 />
                                        </Button>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                <Paginacao pagina={usuarios} />
            </div>
        </AppLayout>
    );
}
