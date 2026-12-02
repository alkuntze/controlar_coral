import { Head, Link, router } from '@inertiajs/react';
import { Cake } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import WhatsappIndividual from '@/components/whatsapp-individual';
import AppLayout from '@/layouts/app-layout';
import { primeiroNome } from '@/lib/whatsapp';
import { aniversariantes as rota, index, show } from '@/routes/coralistas';
import type { BreadcrumbItem } from '@/types';

type Aniversariante = {
    id: number;
    nome: string;
    dia: number;
    idade: number;
    naipe: string;
    /** Só com consentimento (LGPD). */
    whatsapp: string | null;
    hoje: boolean;
};

const meses = [
    'Janeiro',
    'Fevereiro',
    'Março',
    'Abril',
    'Maio',
    'Junho',
    'Julho',
    'Agosto',
    'Setembro',
    'Outubro',
    'Novembro',
    'Dezembro',
];

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Coralistas', href: index() },
    { title: 'Aniversariantes', href: rota() },
];

function parabens(a: Aniversariante): string {
    return `Feliz aniversário, ${primeiroNome(a.nome)}! 🎂 Que Deus abençoe sua vida. Um abraço de todo o coral!`;
}

export default function Aniversariantes({
    mes,
    aniversariantes,
}: {
    mes: number;
    aniversariantes: Aniversariante[];
}) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Aniversariantes" />

            <div className="max-w-3xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Aniversariantes"
                        description="Coralistas ativos e afastados que fazem aniversário no mês"
                    />
                    <NativeSelect
                        className="w-44"
                        aria-label="Mês"
                        opcoes={meses.map((nome, i) => ({
                            value: i + 1,
                            label: nome,
                        }))}
                        value={mes}
                        onChange={(e) =>
                            router.get(
                                rota().url,
                                { mes: e.target.value },
                                { preserveState: true },
                            )
                        }
                    />
                </div>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead className="w-16">Dia</TableHead>
                            <TableHead>Nome</TableHead>
                            <TableHead>Naipe</TableHead>
                            <TableHead>Faz</TableHead>
                            <TableHead className="w-36" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {aniversariantes.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={5}
                                    className="py-8 text-center text-muted-foreground"
                                >
                                    Ninguém faz aniversário em{' '}
                                    {meses[mes - 1].toLowerCase()}.
                                </TableCell>
                            </TableRow>
                        )}
                        {aniversariantes.map((a) => (
                            <TableRow key={a.id}>
                                <TableCell className="font-medium">
                                    {String(a.dia).padStart(2, '0')}
                                </TableCell>
                                <TableCell>
                                    <Link
                                        href={show(a.id)}
                                        className="hover:underline"
                                    >
                                        {a.nome}
                                    </Link>
                                    {a.hoje && (
                                        <Badge className="ml-2">
                                            <Cake /> Hoje
                                        </Badge>
                                    )}
                                </TableCell>
                                <TableCell>{a.naipe}</TableCell>
                                <TableCell>{a.idade} anos</TableCell>
                                <TableCell className="text-right">
                                    {a.whatsapp && (
                                        <WhatsappIndividual
                                            coralistaId={a.id}
                                            telefone={a.whatsapp}
                                            texto={parabens(a)}
                                        >
                                            Parabenizar
                                        </WhatsappIndividual>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </AppLayout>
    );
}
