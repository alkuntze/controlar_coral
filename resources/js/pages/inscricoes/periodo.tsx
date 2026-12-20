import { Head, Link, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import DataInput from '@/components/data-input';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { index } from '@/routes/inscricoes';
import { limpar, store, update } from '@/routes/inscricoes/periodos';
import type { BreadcrumbItem } from '@/types';

type Props = {
    periodo?: {
        id: number;
        ano: number;
        abre_em: string;
        encerra_em: string;
        mensagem: string | null;
        encerrado: boolean;
        nao_aprovadas: number;
    };
    anoSugerido?: number;
    hoje?: string;
    podeApagar?: boolean;
};

function ApagarNaoAprovadas({ id, quantas }: { id: number; quantas: number }) {
    const apagar = async () => {
        const ok = await confirmar({
            titulo: `Apagar ${quantas} inscrição(ões) não aprovada(s)?`,
            texto: 'Os dados dessas pessoas serão apagados definitivamente. As aprovadas continuam.',
            botao: 'Apagar',
            perigo: true,
        });

        if (ok) {
            router.post(limpar(id).url);
        }
    };

    return (
        <div className="space-y-3 rounded-lg border p-4">
            <p className="font-medium">
                Dados de quem não entrou no coral (LGPD)
            </p>
            <p className="text-sm text-muted-foreground">
                O período encerrou. Se as inscrições não aprovadas ({quantas})
                não têm mais uso, apague os dados.
            </p>
            <Button variant="outline" onClick={apagar}>
                <Trash2 className="text-red-600" /> Apagar inscrições não
                aprovadas
            </Button>
        </div>
    );
}

export default function PeriodoInscricao({
    periodo,
    anoSugerido,
    hoje,
    podeApagar,
}: Props) {
    const titulo = periodo
        ? `Período de ${periodo.ano}`
        : 'Novo período de inscrição';
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Inscrições', href: index() },
        { title: titulo, href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={titulo} />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title={titulo}
                    description="A página pública aceita inscrições entre as duas datas, com o último dia inteiro incluído."
                />

                <Formulario
                    {...(periodo ? update.form(periodo.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid max-w-32 gap-2">
                                <Label htmlFor="ano">Ano do coral</Label>
                                <Input
                                    id="ano"
                                    name="ano"
                                    type="number"
                                    min={2020}
                                    max={2100}
                                    required
                                    defaultValue={periodo?.ano ?? anoSugerido}
                                />
                                <InputError message={errors.ano} />
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="abre_em">Abertura</Label>
                                    <DataInput
                                        id="abre_em"
                                        name="abre_em"
                                        required
                                        defaultValue={periodo?.abre_em ?? hoje}
                                    />
                                    <InputError message={errors.abre_em} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="encerra_em">
                                        Encerramento
                                    </Label>
                                    <DataInput
                                        id="encerra_em"
                                        name="encerra_em"
                                        required
                                        defaultValue={periodo?.encerra_em}
                                    />
                                    <InputError message={errors.encerra_em} />
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="mensagem">
                                    Mensagem acima do formulário
                                </Label>
                                <textarea
                                    id="mensagem"
                                    name="mensagem"
                                    rows={3}
                                    maxLength={500}
                                    defaultValue={periodo?.mensagem ?? ''}
                                    placeholder="Opcional. Ex.: Os encontros começam em 6 de fevereiro."
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                />
                                <InputError message={errors.mensagem} />
                            </div>
                            <div className="flex gap-3">
                                <Button disabled={processing}>Salvar</Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Formulario>

                {periodo?.encerrado &&
                    podeApagar &&
                    periodo.nao_aprovadas > 0 && (
                        <ApagarNaoAprovadas
                            id={periodo.id}
                            quantas={periodo.nao_aprovadas}
                        />
                    )}
            </div>
        </AppLayout>
    );
}
