import { Head, Link } from '@inertiajs/react';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { index, show, store, update } from '@/routes/obras';
import type { BreadcrumbItem } from '@/types';

type Obra = {
    id: number;
    titulo: string;
    compositor: string | null;
    arranjador: string | null;
    formacao: string | null;
    idioma: string | null;
    status: string;
    observacoes: string | null;
    ocasioes: number[];
};

type Props = {
    obra?: Obra;
    status: Opcao[];
    ocasioes: { id: number; nome: string }[];
    formacoes: string[];
    idiomas: string[];
};

export default function ObraForm({
    obra,
    status,
    ocasioes,
    formacoes,
    idiomas,
}: Props) {
    const editando = obra !== undefined;
    const titulo = editando ? `Editar ${obra.titulo}` : 'Nova obra';

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Repertório', href: index() },
        ...(editando ? [{ title: obra.titulo, href: show(obra.id) }] : []),
        { title: editando ? 'Editar' : 'Nova', href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={titulo} />

            <div className="max-w-2xl space-y-6 p-4">
                <Heading
                    title={titulo}
                    description={
                        editando
                            ? undefined
                            : 'Depois de salvar, você adiciona a partitura e os kits de áudio.'
                    }
                />

                <Formulario
                    {...(editando ? update.form(obra.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="titulo">Título</Label>
                                <Input
                                    id="titulo"
                                    name="titulo"
                                    required
                                    maxLength={200}
                                    defaultValue={obra?.titulo}
                                />
                                <InputError message={errors.titulo} />
                            </div>

                            <div className="grid gap-6 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="compositor">
                                        Compositor
                                    </Label>
                                    <Input
                                        id="compositor"
                                        name="compositor"
                                        defaultValue={obra?.compositor ?? ''}
                                    />
                                    <InputError message={errors.compositor} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="arranjador">
                                        Arranjador
                                    </Label>
                                    <Input
                                        id="arranjador"
                                        name="arranjador"
                                        defaultValue={obra?.arranjador ?? ''}
                                    />
                                    <InputError message={errors.arranjador} />
                                </div>
                            </div>

                            <div className="grid gap-6 sm:grid-cols-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="formacao">Formação</Label>
                                    <Input
                                        id="formacao"
                                        name="formacao"
                                        list="formacoes"
                                        placeholder="Ex.: SATB"
                                        defaultValue={obra?.formacao ?? ''}
                                    />
                                    <datalist id="formacoes">
                                        {formacoes.map((f) => (
                                            <option key={f} value={f} />
                                        ))}
                                    </datalist>
                                    <InputError message={errors.formacao} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="idioma">Idioma</Label>
                                    <Input
                                        id="idioma"
                                        name="idioma"
                                        list="idiomas"
                                        placeholder="Ex.: Latim"
                                        defaultValue={obra?.idioma ?? ''}
                                    />
                                    <datalist id="idiomas">
                                        {idiomas.map((i) => (
                                            <option key={i} value={i} />
                                        ))}
                                    </datalist>
                                    <InputError message={errors.idioma} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="status">Situação</Label>
                                    <NativeSelect
                                        id="status"
                                        name="status"
                                        required
                                        opcoes={status}
                                        defaultValue={
                                            obra?.status ?? 'em_estudo'
                                        }
                                    />
                                    <InputError message={errors.status} />
                                </div>
                            </div>

                            <fieldset className="grid gap-2">
                                <legend className="mb-2 text-sm font-medium">
                                    Ocasiões e tempos litúrgicos
                                </legend>
                                <div className="flex flex-wrap gap-2">
                                    {ocasioes.map((o) => (
                                        <label
                                            key={o.id}
                                            className="cursor-pointer rounded-full border px-3 py-1.5 text-sm transition-colors select-none hover:bg-muted has-[:checked]:border-primary has-[:checked]:bg-primary has-[:checked]:text-primary-foreground"
                                        >
                                            <input
                                                type="checkbox"
                                                name="ocasioes[]"
                                                value={o.id}
                                                defaultChecked={obra?.ocasioes.includes(
                                                    o.id,
                                                )}
                                                className="sr-only"
                                            />
                                            {o.nome}
                                        </label>
                                    ))}
                                </div>
                                <InputError message={errors.ocasioes} />
                            </fieldset>

                            <div className="grid gap-2">
                                <Label htmlFor="observacoes">Observações</Label>
                                <textarea
                                    id="observacoes"
                                    name="observacoes"
                                    rows={3}
                                    placeholder="Ex.: tom original em Ré; cortar a 2ª estrofe"
                                    defaultValue={obra?.observacoes ?? ''}
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                />
                                <InputError message={errors.observacoes} />
                            </div>

                            <div className="flex gap-3">
                                <Button disabled={processing}>Salvar</Button>
                                <Button variant="outline" asChild>
                                    <Link
                                        href={
                                            editando ? show(obra.id) : index()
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
