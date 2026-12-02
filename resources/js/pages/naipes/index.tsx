import { Head, Link, router } from '@inertiajs/react';
import { Plus, Star, X } from 'lucide-react';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { show as coralistaShow } from '@/routes/coralistas';
import { index, lider as rotaLider } from '@/routes/naipes';
import { store } from '@/routes/naipes/subnaipes';
import { destroy } from '@/routes/subnaipes';
import type { BreadcrumbItem } from '@/types';

type Naipe = {
    id: number;
    nome: string;
    sigla: string;
    ativos: number;
    lider: { id: number; nome: string } | null;
    /** Coralistas do naipe que podem liderar (não desligados). */
    candidatos: Opcao[];
    subnaipes: { id: number; nome: string; ativos: number }[];
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Naipes', href: index() }];

export default function Naipes({
    naipes,
    podeEditar,
}: {
    naipes: Naipe[];
    podeEditar: boolean;
}) {
    const remover = async (subnaipe: { id: number; nome: string }) => {
        const ok = await confirmar({
            titulo: `Remover o subnaipe ${subnaipe.nome}?`,
            botao: 'Remover',
            perigo: true,
        });

        if (ok) {
            router.delete(destroy(subnaipe.id).url, { preserveScroll: true });
        }
    };

    const definirLider = (naipe: Naipe, coralistaId: string) => {
        router.put(
            rotaLider(naipe.id).url,
            { coralista_id: coralistaId || null },
            { preserveScroll: true },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Naipes" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Naipes"
                    description="Os quatro naipes, o líder de cada um e as subdivisões, com o número de coralistas ativos"
                />

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {naipes.map((naipe) => (
                        <Card key={naipe.id}>
                            <CardHeader>
                                <CardTitle className="flex items-center justify-between">
                                    {naipe.nome}
                                    <span className="text-sm font-normal text-muted-foreground">
                                        {naipe.ativos} ativos
                                    </span>
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor={`lider-${naipe.id}`}
                                        className="flex items-center gap-1.5"
                                    >
                                        <Star className="size-3.5 text-violet-600 dark:text-violet-400" />
                                        Líder do naipe
                                    </Label>
                                    {podeEditar ? (
                                        <NativeSelect
                                            id={`lider-${naipe.id}`}
                                            vazio="Sem líder"
                                            opcoes={naipe.candidatos}
                                            value={naipe.lider?.id ?? ''}
                                            onChange={(e) =>
                                                definirLider(
                                                    naipe,
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    ) : naipe.lider ? (
                                        <Link
                                            href={coralistaShow(naipe.lider.id)}
                                            className="text-sm font-medium hover:underline"
                                        >
                                            {naipe.lider.nome}
                                        </Link>
                                    ) : (
                                        <span className="text-sm text-muted-foreground">
                                            Sem líder
                                        </span>
                                    )}
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    {naipe.subnaipes.length === 0 && (
                                        <span className="text-sm text-muted-foreground">
                                            Sem subnaipes
                                        </span>
                                    )}
                                    {naipe.subnaipes.map((s) => (
                                        <Badge
                                            key={s.id}
                                            variant="secondary"
                                            className="gap-1.5"
                                        >
                                            {s.nome} · {s.ativos}
                                            {podeEditar && (
                                                <button
                                                    type="button"
                                                    aria-label={`Remover ${s.nome}`}
                                                    onClick={() => remover(s)}
                                                    className="cursor-pointer opacity-60 hover:opacity-100"
                                                >
                                                    <X className="size-3" />
                                                </button>
                                            )}
                                        </Badge>
                                    ))}
                                </div>

                                {podeEditar && (
                                    <Formulario
                                        {...store.form(naipe.id)}
                                        legenda={false}
                                        resetOnSuccess
                                        options={{ preserveScroll: true }}
                                        className="space-y-1"
                                    >
                                        {({ processing, errors }) => (
                                            <>
                                                <div className="flex gap-2">
                                                    <Input
                                                        name="nome"
                                                        placeholder={`Novo (ex.: ${naipe.sigla}3)`}
                                                        aria-label={`Novo subnaipe de ${naipe.nome}`}
                                                        required
                                                    />
                                                    <Button
                                                        size="icon"
                                                        variant="outline"
                                                        disabled={processing}
                                                        aria-label="Adicionar"
                                                    >
                                                        <Plus />
                                                    </Button>
                                                </div>
                                                <InputError
                                                    message={errors.nome}
                                                />
                                            </>
                                        )}
                                    </Formulario>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
