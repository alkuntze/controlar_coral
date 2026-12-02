import { Head, Link } from '@inertiajs/react';
import DataInput from '@/components/data-input';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { index, show, store, update } from '@/routes/eventos';
import type { BreadcrumbItem } from '@/types';

type Dados = {
    tipo: string;
    titulo: string;
    data: string;
    hora_inicio: string;
    horario_chegada: string | null;
    local: string | null;
    traje: string | null;
    ocasiao_id: number | null;
    observacoes: string | null;
};

type Props = {
    evento?: Dados & { id: number };
    /** Ao criar: local, horários e traje do último evento do mesmo tipo. */
    sugestao?: Dados;
    tipos: Opcao[];
    ocasioes: Opcao[];
};

export default function EventoForm({
    evento,
    sugestao,
    tipos,
    ocasioes,
}: Props) {
    const editando = evento !== undefined;
    const valores = evento ?? sugestao;
    const titulo = editando ? `Editar ${evento.titulo}` : 'Novo evento';

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Eventos', href: index() },
        ...(editando ? [{ title: evento.titulo, href: show(evento.id) }] : []),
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
                            : 'Setlist, escala e mapa do palco vêm depois, na página do evento.'
                    }
                />

                <Formulario
                    {...(editando ? update.form(evento.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 sm:grid-cols-[12rem_1fr]">
                                <div className="grid gap-2">
                                    <Label htmlFor="tipo">Tipo</Label>
                                    <NativeSelect
                                        id="tipo"
                                        name="tipo"
                                        required
                                        opcoes={tipos}
                                        defaultValue={valores?.tipo}
                                    />
                                    <InputError message={errors.tipo} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="titulo">Título</Label>
                                    <Input
                                        id="titulo"
                                        name="titulo"
                                        required
                                        maxLength={255}
                                        placeholder="Ex.: Missa do 1º domingo do Advento"
                                        defaultValue={valores?.titulo}
                                    />
                                    <InputError message={errors.titulo} />
                                </div>
                            </div>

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
                                    <Label htmlFor="horario_chegada">
                                        Chegada do coral
                                    </Label>
                                    <Input
                                        id="horario_chegada"
                                        name="horario_chegada"
                                        type="time"
                                        defaultValue={
                                            valores?.horario_chegada ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.horario_chegada}
                                    />
                                </div>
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
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="local">Local</Label>
                                <Input
                                    id="local"
                                    name="local"
                                    placeholder="Ex.: Igreja matriz"
                                    defaultValue={valores?.local ?? ''}
                                />
                                <InputError message={errors.local} />
                            </div>

                            <div className="grid gap-6 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="traje">Traje</Label>
                                    <Input
                                        id="traje"
                                        name="traje"
                                        placeholder="Ex.: Beca azul"
                                        defaultValue={valores?.traje ?? ''}
                                    />
                                    <InputError message={errors.traje} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="ocasiao_id">
                                        Ocasião ou tempo litúrgico
                                    </Label>
                                    <NativeSelect
                                        id="ocasiao_id"
                                        name="ocasiao_id"
                                        vazio="Nenhuma"
                                        opcoes={ocasioes}
                                        defaultValue={valores?.ocasiao_id ?? ''}
                                    />
                                    <InputError message={errors.ocasiao_id} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="observacoes">Observações</Label>
                                <textarea
                                    id="observacoes"
                                    name="observacoes"
                                    rows={3}
                                    placeholder="Ex.: entrada pela lateral"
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
                                            editando ? show(evento.id) : index()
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
