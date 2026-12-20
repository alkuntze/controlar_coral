import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import DataInput from '@/components/data-input';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { index, store } from '@/routes/testes-voz';
import type { BreadcrumbItem } from '@/types';

type Props = {
    coralista: {
        id: number;
        nome: string;
        idade: string | null;
        naipe: string;
        /** Ainda em "A definir": o teste escolhe o naipe. */
        novo: boolean;
        naipe_id: number | null;
        subnaipe_id: number | null;
        lidera: string | null;
        testes: number;
        experiencia: string | null;
    };
    naipes: {
        id: number;
        nome: string;
        subnaipes: { id: number; nome: string }[];
    }[];
    hoje: string;
};

export default function TesteVozForm({ coralista: c, naipes, hoje }: Props) {
    const [naipeId, setNaipeId] = useState(String(c.naipe_id ?? ''));
    const naipe = naipes.find((n) => String(n.id) === naipeId);
    const mudou = c.naipe_id !== null && naipeId !== String(c.naipe_id);
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Testes de voz', href: index() },
        { title: c.nome, href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Teste de voz: ${c.nome}`} />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title={`Teste de voz de ${c.nome}`}
                    description={
                        c.novo
                            ? 'Escolha o naipe em que a pessoa vai cantar.'
                            : `Hoje canta no naipe ${c.naipe}. Confirme ou troque.`
                    }
                />

                {(c.idade || c.experiencia) && (
                    <dl className="space-y-3 rounded-lg border p-4 text-sm">
                        {c.idade && (
                            <div>
                                <dt className="text-muted-foreground">Idade</dt>
                                <dd>{c.idade}</dd>
                            </div>
                        )}
                        {c.experiencia && (
                            <div>
                                <dt className="text-muted-foreground">
                                    Experiência informada na inscrição
                                </dt>
                                <dd className="whitespace-pre-line">
                                    {c.experiencia}
                                </dd>
                            </div>
                        )}
                    </dl>
                )}

                {c.testes > 0 && (
                    <p className="rounded-lg border p-4 text-sm">
                        Já há um teste registrado. Só é preciso outro se a voz
                        mudou; o anterior fica no histórico.
                    </p>
                )}

                <Formulario {...store.form(c.id)} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid max-w-xs gap-2">
                                <Label htmlFor="data">Data do teste</Label>
                                <DataInput
                                    id="data"
                                    name="data"
                                    defaultValue={hoje}
                                    required
                                />
                                <InputError message={errors.data} />
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="naipe_id">Naipe</Label>
                                    <NativeSelect
                                        id="naipe_id"
                                        name="naipe_id"
                                        required
                                        vazio="Selecione"
                                        opcoes={naipes.map((n) => ({
                                            value: n.id,
                                            label: n.nome,
                                        }))}
                                        value={naipeId}
                                        onChange={(e) =>
                                            setNaipeId(e.target.value)
                                        }
                                    />
                                    <InputError message={errors.naipe_id} />
                                </div>
                                {naipe && naipe.subnaipes.length > 0 && (
                                    <div className="grid content-start gap-2">
                                        <Label htmlFor="subnaipe_id">
                                            Subnaipe
                                        </Label>
                                        <NativeSelect
                                            key={naipe.id}
                                            id="subnaipe_id"
                                            name="subnaipe_id"
                                            vazio="Nenhum"
                                            opcoes={naipe.subnaipes.map(
                                                (s) => ({
                                                    value: s.id,
                                                    label: s.nome,
                                                }),
                                            )}
                                            defaultValue={
                                                mudou
                                                    ? ''
                                                    : (c.subnaipe_id ?? '')
                                            }
                                        />
                                        <InputError
                                            message={errors.subnaipe_id}
                                        />
                                    </div>
                                )}
                            </div>
                            {mudou && c.lidera && (
                                <p className="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">
                                    {c.nome} lidera o naipe {c.lidera}. Se mudar
                                    de naipe, deixa de ser líder.
                                </p>
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="observacoes">Observações</Label>
                                <textarea
                                    id="observacoes"
                                    name="observacoes"
                                    rows={4}
                                    maxLength={2000}
                                    placeholder="Extensão, timbre, afinação"
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                />
                                <p className="text-sm text-muted-foreground">
                                    Só quem registra testes de voz vê este
                                    texto.
                                </p>
                                <InputError message={errors.observacoes} />
                            </div>
                            <div className="flex gap-3">
                                <Button disabled={processing}>
                                    Salvar teste
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Formulario>
            </div>
        </AppLayout>
    );
}
