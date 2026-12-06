import { Head, Link, router } from '@inertiajs/react';
import { LogIn, Pencil, Plus } from 'lucide-react';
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
import { create, edit, entrar, index } from '@/routes/corais';
import type { BreadcrumbItem } from '@/types';

type Coral = {
    id: number;
    nome: string;
    local: string | null;
    ativo: boolean;
    usuarios: number;
    coralistas: number;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Corais', href: index() }];

/** Área do administrador geral: todos os corais da plataforma. */
export default function CoraisIndex({ corais }: { corais: Coral[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Corais" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Corais"
                        description="Cada coral tem os próprios usuários, coralistas, agenda e repertório, sem acesso aos dos outros."
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Novo coral
                        </Link>
                    </Button>
                </div>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Coral</TableHead>
                            <TableHead>Usuários</TableHead>
                            <TableHead>Coralistas</TableHead>
                            <TableHead>Situação</TableHead>
                            <TableHead className="w-32" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {corais.map((coral) => (
                            <TableRow key={coral.id}>
                                <TableCell>
                                    <div className="font-medium">
                                        {coral.nome}
                                    </div>
                                    {coral.local && (
                                        <div className="text-sm text-muted-foreground">
                                            {coral.local}
                                        </div>
                                    )}
                                </TableCell>
                                <TableCell>{coral.usuarios}</TableCell>
                                <TableCell>{coral.coralistas}</TableCell>
                                <TableCell>
                                    {coral.ativo ? (
                                        <Badge variant="outline">Ativo</Badge>
                                    ) : (
                                        <Badge variant="destructive">
                                            Desativado
                                        </Badge>
                                    )}
                                </TableCell>
                                <TableCell className="text-right whitespace-nowrap">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Entrar no ${coral.nome}`}
                                        title="Entrar no coral"
                                        onClick={() =>
                                            router.post(entrar(coral.id).url)
                                        }
                                    >
                                        <LogIn />
                                    </Button>
                                    <Button variant="ghost" size="icon" asChild>
                                        <Link
                                            href={edit(coral.id)}
                                            aria-label={`Editar ${coral.nome}`}
                                        >
                                            <Pencil />
                                        </Link>
                                    </Button>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </AppLayout>
    );
}
