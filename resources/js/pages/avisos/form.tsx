import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { index, show, store, update } from '@/routes/avisos';
import type { BreadcrumbItem } from '@/types';

type Props = {
    aviso?: {
        id: number;
        titulo: string;
        corpo: string;
        para_todos: boolean;
        naipes: number[];
        email_enviado: boolean;
    };
    naipes: { id: number; nome: string; sigla: string }[];
    /** Líder de naipe: o aviso vai só para o naipe dele. */
    naipeFixo: number | null;
};

const LIMITE = 5000;

export default function AvisoForm({ aviso, naipes, naipeFixo }: Props) {
    const editando = aviso !== undefined;
    const titulo = editando ? 'Editar aviso' : 'Novo aviso';
    const [paraTodos, setParaTodos] = useState(aviso?.para_todos ?? true);
    const [corpo, setCorpo] = useState(aviso?.corpo ?? '');
    const naipeDoLider = naipes.find((n) => n.id === naipeFixo);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Avisos', href: index() },
        ...(editando ? [{ title: aviso.titulo, href: show(aviso.id) }] : []),
        { title: editando ? 'Editar' : 'Novo', href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={titulo} />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title={titulo}
                    description={
                        editando && aviso.email_enviado
                            ? 'Este aviso já foi enviado por e-mail: a mudança vale só para os próximos envios.'
                            : 'Depois de salvar, você escolhe se envia por e-mail, pelo WhatsApp ou pelos dois.'
                    }
                />

                <Formulario
                    {...(editando ? update.form(aviso.id) : store.form())}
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
                                    maxLength={255}
                                    placeholder="Ex.: Ensaio extra no sábado"
                                    defaultValue={aviso?.titulo}
                                />
                                <InputError message={errors.titulo} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center justify-between">
                                    <Label htmlFor="corpo" data-obrigatorio>
                                        Mensagem
                                    </Label>
                                    <span className="text-xs text-muted-foreground tabular-nums">
                                        {corpo.length}/{LIMITE}
                                    </span>
                                </div>
                                <textarea
                                    id="corpo"
                                    name="corpo"
                                    required
                                    rows={8}
                                    maxLength={LIMITE}
                                    value={corpo}
                                    onChange={(e) => setCorpo(e.target.value)}
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                />
                                <InputError message={errors.corpo} />
                            </div>

                            {naipeFixo !== null ? (
                                <p className="rounded-lg border bg-muted/40 p-3 text-sm">
                                    Para: <strong>{naipeDoLider?.nome}</strong>{' '}
                                    (o naipe que você lidera).
                                </p>
                            ) : (
                                <fieldset className="grid gap-3">
                                    <legend className="mb-2 text-sm font-medium">
                                        Para quem
                                    </legend>
                                    <div
                                        role="radiogroup"
                                        className="grid gap-2 sm:grid-cols-2"
                                    >
                                        {[
                                            {
                                                valor: true,
                                                rotulo: 'Todo o coral',
                                            },
                                            {
                                                valor: false,
                                                rotulo: 'Alguns naipes',
                                            },
                                        ].map((op) => (
                                            <label
                                                key={op.rotulo}
                                                className={cn(
                                                    'flex cursor-pointer items-center gap-2 rounded-lg border p-3 text-sm',
                                                    paraTodos === op.valor &&
                                                        'border-primary bg-primary/5',
                                                )}
                                            >
                                                <input
                                                    type="radio"
                                                    name="para_todos"
                                                    value={op.valor ? '1' : '0'}
                                                    checked={
                                                        paraTodos === op.valor
                                                    }
                                                    onChange={() =>
                                                        setParaTodos(op.valor)
                                                    }
                                                    className="accent-primary"
                                                />
                                                {op.rotulo}
                                            </label>
                                        ))}
                                    </div>

                                    {!paraTodos && (
                                        <div
                                            className="grid gap-2 sm:grid-cols-2"
                                            data-campo="naipes"
                                        >
                                            {naipes.map((n) => (
                                                <label
                                                    key={n.id}
                                                    htmlFor={`naipe-${n.id}`}
                                                    className="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm"
                                                >
                                                    <Checkbox
                                                        id={`naipe-${n.id}`}
                                                        name="naipes[]"
                                                        value={String(n.id)}
                                                        defaultChecked={aviso?.naipes.includes(
                                                            n.id,
                                                        )}
                                                    />
                                                    {n.nome}
                                                </label>
                                            ))}
                                        </div>
                                    )}
                                    <InputError message={errors.naipes} />
                                </fieldset>
                            )}

                            <div className="flex gap-3">
                                <Button disabled={processing}>Salvar</Button>
                                <Button variant="outline" asChild>
                                    <Link
                                        href={
                                            editando ? show(aviso.id) : index()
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
