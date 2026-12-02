import { Head, Link, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import DataInput from '@/components/data-input';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { formatarData } from '@/lib/formatos';
import { cn } from '@/lib/utils';
import { destroy, index, store } from '@/routes/ausencias';
import type { BreadcrumbItem } from '@/types';

type Linha = {
    id: number;
    coralista: string;
    naipe: string;
    data_inicio: string;
    data_fim: string;
    motivo: string | null;
    por: string | null;
};

type Props = {
    ausencias: Paginado<Linha>;
    aba: 'proximas' | 'anteriores';
    coralistas: Opcao[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Ausências avisadas', href: index() },
];

const abas = [
    { valor: 'proximas', rotulo: 'Atuais e próximas' },
    { valor: 'anteriores', rotulo: 'Anteriores' },
] as const;

function periodo(l: Linha): string {
    return l.data_inicio === l.data_fim
        ? formatarData(l.data_inicio)
        : `${formatarData(l.data_inicio)} a ${formatarData(l.data_fim)}`;
}

export default function AusenciasIndex({ ausencias, aba, coralistas }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Ausências avisadas" />

            <div className="max-w-3xl space-y-6 p-4">
                <Heading
                    title="Ausências avisadas"
                    description="Quem avisou que vai faltar já aparece como falta justificada na chamada."
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Registrar ausência</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Formulario
                            {...store.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="grid gap-4 sm:grid-cols-2"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="coralista_id">
                                            Coralista
                                        </Label>
                                        <NativeSelect
                                            id="coralista_id"
                                            name="coralista_id"
                                            vazio="Escolha…"
                                            opcoes={coralistas}
                                            required
                                        />
                                        <InputError
                                            message={errors.coralista_id}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="data_inicio">De</Label>
                                        <DataInput
                                            id="data_inicio"
                                            name="data_inicio"
                                            required
                                        />
                                        <InputError
                                            message={errors.data_inicio}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="data_fim">
                                            Até{' '}
                                            <span className="font-normal text-muted-foreground">
                                                (vazio = um dia só)
                                            </span>
                                        </Label>
                                        <DataInput
                                            id="data_fim"
                                            name="data_fim"
                                        />
                                        <InputError message={errors.data_fim} />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="motivo">Motivo</Label>
                                        <Input
                                            id="motivo"
                                            name="motivo"
                                            placeholder="Ex.: viagem, doença, trabalho"
                                        />
                                        <InputError message={errors.motivo} />
                                    </div>
                                    <div>
                                        <Button disabled={processing}>
                                            Registrar
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Formulario>
                    </CardContent>
                </Card>

                <div className="inline-flex rounded-lg bg-muted p-1">
                    {abas.map((a) => (
                        <Link
                            key={a.valor}
                            href={index({ query: { aba: a.valor } })}
                            preserveScroll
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
                    {ausencias.data.length === 0 && (
                        <li className="p-8 text-center text-muted-foreground">
                            Nenhuma ausência.
                        </li>
                    )}
                    {ausencias.data.map((l) => (
                        <li
                            key={l.id}
                            className="flex items-center justify-between gap-4 p-4"
                        >
                            <div className="min-w-0">
                                <p className="font-medium">
                                    {l.coralista}{' '}
                                    <span className="text-xs font-normal text-muted-foreground">
                                        {l.naipe}
                                    </span>
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {periodo(l)}
                                    {l.motivo && ` · ${l.motivo}`}
                                </p>
                                {l.por && (
                                    <p className="text-xs text-muted-foreground">
                                        Lançada por {l.por}
                                    </p>
                                )}
                            </div>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Remover ausência"
                                onClick={async () => {
                                    const ok = await confirmar({
                                        titulo: `Remover a ausência de ${l.coralista}?`,
                                        texto: 'Faltas já justificadas por ela continuam como estão.',
                                        botao: 'Remover',
                                        perigo: true,
                                    });

                                    if (ok) {
                                        router.delete(destroy(l.id).url, {
                                            preserveScroll: true,
                                        });
                                    }
                                }}
                            >
                                <Trash2 />
                            </Button>
                        </li>
                    ))}
                </ul>

                <Paginacao pagina={ausencias} />
            </div>
        </AppLayout>
    );
}
