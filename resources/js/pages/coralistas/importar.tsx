import { Head, Link } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Download, Upload } from 'lucide-react';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { importar, index } from '@/routes/coralistas';
import { modelo, store } from '@/routes/coralistas/importar';
import type { BreadcrumbItem } from '@/types';

type Resultado = { importados: number; ignorados: string[]; erros: string[] };

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Coralistas', href: index() },
    { title: 'Importar CSV', href: importar() },
];

const descricoes: Record<string, string> = {
    nome: 'obrigatório',
    naipe: 'obrigatório: S, C, T, B ou o nome (Soprano...)',
    subnaipe: 'S1, S2...',
    telefone: 'com DDD',
    email: '',
    data_nascimento: 'dd/mm/aaaa',
    data_entrada: 'dd/mm/aaaa (vazio = hoje)',
};

export default function Importar({
    colunas,
    resultado,
}: {
    colunas: string[];
    resultado: Resultado | null;
}) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Importar coralistas" />

            <div className="max-w-3xl space-y-6 p-4">
                <Heading
                    title="Importar coralistas"
                    description="Cadastre vários coralistas de uma vez a partir de uma planilha salva em CSV"
                />

                {resultado && resultado.erros.length > 0 && (
                    <div className="space-y-2 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                        <p className="flex items-center gap-2 font-medium">
                            <CircleAlert className="size-4" /> Nada foi
                            importado. Corrija as linhas abaixo e envie de novo:
                        </p>
                        <ul className="list-disc space-y-1 pl-6">
                            {resultado.erros.map((erro) => (
                                <li key={erro}>{erro}</li>
                            ))}
                        </ul>
                    </div>
                )}

                {resultado && resultado.erros.length === 0 && (
                    <div className="space-y-2 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
                        <p className="flex items-center gap-2 font-medium">
                            <CircleCheck className="size-4" />{' '}
                            {resultado.importados} coralista(s) importado(s).
                        </p>
                    </div>
                )}

                {resultado && resultado.ignorados.length > 0 && (
                    <div className="space-y-2 rounded-lg border p-4 text-sm">
                        <p className="font-medium">
                            Ignorados por já estarem cadastrados:
                        </p>
                        <ul className="list-disc space-y-1 pl-6 text-muted-foreground">
                            {resultado.ignorados.map((linha) => (
                                <li key={linha}>{linha}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Formato da planilha</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 text-sm">
                        <p>
                            A primeira linha deve ter o nome das colunas. A
                            ordem não importa.
                        </p>
                        <ul className="grid gap-1 sm:grid-cols-2">
                            {colunas.map((coluna) => (
                                <li key={coluna}>
                                    <code className="rounded bg-muted px-1.5 py-0.5">
                                        {coluna}
                                    </code>
                                    {descricoes[coluna] && (
                                        <span className="text-muted-foreground">
                                            {' '}
                                            — {descricoes[coluna]}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                        <Button variant="outline" asChild>
                            <a href={modelo().url}>
                                <Download /> Baixar planilha-modelo
                            </a>
                        </Button>
                    </CardContent>
                </Card>

                <Formulario
                    {...store.form()}
                    encType="multipart/form-data"
                    className="flex flex-wrap items-start gap-3"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid flex-1 gap-2">
                                <Input
                                    name="arquivo"
                                    type="file"
                                    accept=".csv,text/csv"
                                    required
                                />
                                <InputError message={errors.arquivo} />
                            </div>
                            <Button disabled={processing}>
                                <Upload /> Importar
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={index()}>Voltar</Link>
                            </Button>
                        </>
                    )}
                </Formulario>
            </div>
        </AppLayout>
    );
}
