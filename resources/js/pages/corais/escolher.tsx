import { Head, Link, router } from '@inertiajs/react';
import { Check, ChevronRight, Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { create, entrar, escolher } from '@/routes/corais';
import type { BreadcrumbItem } from '@/types';

type Coral = {
    id: number;
    nome: string;
    local: string | null;
    perfil: string;
    ativo: boolean;
    atual: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Escolha o coral', href: escolher() },
];

export default function EscolherCoral({
    corais,
    podeCriar,
}: {
    corais: Coral[];
    podeCriar: boolean;
}) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Escolha o coral" />

            <div className="max-w-2xl space-y-6 p-4">
                <Heading
                    title="Escolha o coral"
                    description="Você participa de mais de um coral. Depois dá para trocar no topo do menu."
                />

                {corais.length === 0 ? (
                    <div className="space-y-4 rounded-lg border p-6 text-sm text-muted-foreground">
                        <p>Nenhum coral cadastrado ainda.</p>
                        {podeCriar && (
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus /> Cadastrar o primeiro coral
                                </Link>
                            </Button>
                        )}
                    </div>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {corais.map((coral) => (
                            <li key={coral.id}>
                                <button
                                    type="button"
                                    className="flex w-full items-center gap-3 p-4 text-left transition hover:bg-muted/60"
                                    onClick={() =>
                                        router.post(entrar(coral.id).url)
                                    }
                                >
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2 font-medium">
                                            {coral.nome}
                                            {!coral.ativo && (
                                                <Badge variant="destructive">
                                                    Desativado
                                                </Badge>
                                            )}
                                        </div>
                                        <div className="text-sm text-muted-foreground">
                                            {[coral.local, coral.perfil]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </div>
                                    </div>
                                    {coral.atual ? (
                                        <Check className="size-5 text-primary" />
                                    ) : (
                                        <ChevronRight className="size-5 text-muted-foreground" />
                                    )}
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
