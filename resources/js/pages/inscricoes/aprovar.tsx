import { Head, Link } from '@inertiajs/react';
import DataInput from '@/components/data-input';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatarTelefone } from '@/lib/formatos';
import { show as verCoralista } from '@/routes/coralistas';
import { index, show } from '@/routes/inscricoes';
import { store } from '@/routes/inscricoes/aprovar';
import type { BreadcrumbItem } from '@/types';

type Props = {
    inscricao: {
        id: number;
        nome: string;
        telefone: string;
        email: string;
        idade: string;
    };
    existente: { id: number; nome: string } | null;
    hoje: string;
};

export default function AprovarInscricao({
    inscricao: i,
    existente,
    hoje,
}: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Inscrições', href: index() },
        { title: i.nome, href: show(i.id) },
        { title: 'Aprovar', href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Aprovar ${i.nome}`} />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title={`Aprovar ${i.nome}`}
                    description={`${i.idade}. ${formatarTelefone(i.telefone)}, ${i.email}`}
                />

                {existente && (
                    <p className="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">
                        Este WhatsApp ou e-mail já está no cadastro de{' '}
                        <Link
                            href={verCoralista(existente.id)}
                            className="font-medium underline underline-offset-4"
                        >
                            {existente.nome}
                        </Link>
                        . Se for a mesma pessoa, não aprove: ficaria cadastrada
                        duas vezes.
                    </p>
                )}

                <p className="text-sm text-muted-foreground">
                    A pessoa entra no cadastro de coralistas no naipe “A
                    definir” e já aparece na chamada. O naipe é escolhido no
                    teste de voz.
                </p>

                <Formulario {...store.form(i.id)} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid max-w-xs gap-2">
                                <Label htmlFor="data_entrada">
                                    Data de entrada no coral
                                </Label>
                                <DataInput
                                    id="data_entrada"
                                    name="data_entrada"
                                    defaultValue={hoje}
                                    required
                                />
                                <InputError message={errors.data_entrada} />
                            </div>
                            <div className="flex gap-3">
                                <Button disabled={processing}>
                                    Aprovar e criar coralista
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={show(i.id)}>Cancelar</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Formulario>
            </div>
        </AppLayout>
    );
}
