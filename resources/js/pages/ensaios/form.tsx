import { Head, Link } from '@inertiajs/react';
import DataInput from '@/components/data-input';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatarData } from '@/lib/formatos';
import { index, show, store, update } from '@/routes/ensaios';
import type { BreadcrumbItem } from '@/types';

type Dados = {
    data: string;
    hora_inicio: string;
    hora_fim: string | null;
    local: string | null;
    observacoes?: string | null;
};

type Props = {
    ensaio?: Dados & { id: number };
    /** Ao criar: horário e local do último ensaio, uma semana depois. */
    sugestao?: Dados;
};

export default function EnsaioForm({ ensaio, sugestao }: Props) {
    const editando = ensaio !== undefined;
    const valores = ensaio ?? sugestao;
    const titulo = editando
        ? `Editar ensaio de ${formatarData(ensaio.data)}`
        : 'Novo ensaio';

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Ensaios', href: index() },
        ...(editando
            ? [{ title: formatarData(ensaio.data), href: show(ensaio.id) }]
            : []),
        { title: editando ? 'Editar' : 'Novo', href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={titulo} />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title={titulo}
                    description={
                        editando
                            ? undefined
                            : 'Já vem com o horário e o local do último ensaio, uma semana depois.'
                    }
                />

                <Formulario
                    {...(editando ? update.form(ensaio.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="data">Data</Label>
                                <DataInput
                                    id="data"
                                    name="data"
                                    required
                                    defaultValue={valores?.data}
                                />
                                <InputError message={errors.data} />
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="hora_inicio">Início</Label>
                                    <Input
                                        id="hora_inicio"
                                        name="hora_inicio"
                                        type="time"
                                        required
                                        defaultValue={valores?.hora_inicio}
                                    />
                                    <InputError message={errors.hora_inicio} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="hora_fim">Término</Label>
                                    <Input
                                        id="hora_fim"
                                        name="hora_fim"
                                        type="time"
                                        defaultValue={valores?.hora_fim ?? ''}
                                    />
                                    <InputError message={errors.hora_fim} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="local">Local</Label>
                                <Input
                                    id="local"
                                    name="local"
                                    placeholder="Ex.: Salão paroquial"
                                    defaultValue={valores?.local ?? ''}
                                />
                                <InputError message={errors.local} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="observacoes">Observações</Label>
                                <textarea
                                    id="observacoes"
                                    name="observacoes"
                                    rows={3}
                                    placeholder="Ex.: trazer a pasta de Natal"
                                    defaultValue={valores?.observacoes ?? ''}
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                />
                                <InputError message={errors.observacoes} />
                            </div>

                            <div className="flex gap-3">
                                <Button disabled={processing}>Salvar</Button>
                                <Button variant="outline" asChild>
                                    <Link
                                        href={
                                            editando ? show(ensaio.id) : index()
                                        }
                                    >
                                        Cancelar
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Formulario>
            </div>
        </AppLayout>
    );
}
