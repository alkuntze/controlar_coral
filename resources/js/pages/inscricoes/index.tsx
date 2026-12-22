import { Head, Link, router } from '@inertiajs/react';
import { CalendarPlus, Copy, ExternalLink, Pencil, Search } from 'lucide-react';
import { useState } from 'react';
import Exportar from '@/components/exportar';
import Heading from '@/components/heading';
import InscricaoBadge from '@/components/inscricao-badge';
import InscricoesAbas from '@/components/inscricoes-abas';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { avisarErro, avisarSucesso } from '@/lib/alertas';
import { formatarData, formatarTelefone } from '@/lib/formatos';
import { copiarTexto } from '@/lib/whatsapp';
import { exportar, index, show } from '@/routes/inscricoes';
import { create, edit } from '@/routes/inscricoes/periodos';
import type { BreadcrumbItem } from '@/types';

type Linha = {
    id: number;
    nome: string;
    telefone: string;
    idade: number | null;
    menor: boolean;
    ano: number;
    situacao: string;
    situacao_label: string;
    em: string;
};

type Filtros = { ano: string; situacao: string; busca: string };

type Props = {
    inscricoes: Paginado<Linha>;
    filtros: Filtros;
    totais: Record<string, number>;
    situacoes: Opcao[];
    periodos: {
        id: number;
        ano: number;
        abre_em: string;
        encerra_em: string;
        estado: 'aberto' | 'encerrado' | 'agendado';
    }[];
    link: string;
    podeConfigurar: boolean;
};

const ESTADOS = {
    aberto: 'Inscrições abertas',
    encerrado: 'Inscrições encerradas',
    agendado: 'Ainda não abriu',
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Inscrições', href: index() }];

export default function InscricoesIndex({
    inscricoes,
    filtros,
    totais,
    situacoes,
    periodos,
    link,
    podeConfigurar,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca);
    const periodo =
        periodos.find((p) => String(p.ano) === filtros.ano) ?? periodos[0];

    const filtrar = (novos: Partial<Filtros>) =>
        router.get(
            index().url,
            { ...filtros, busca, ...novos },
            { preserveState: true, replace: true },
        );

    const copiar = () =>
        copiarTexto(link)
            ? avisarSucesso('Link copiado.')
            : avisarErro('Copie o link pela barra de endereço.');

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Inscrições" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Inscrições"
                    description="Interessados que se inscreveram pela página pública"
                />
                <InscricoesAbas atual="lista" />

                <section className="flex flex-wrap items-center justify-between gap-4 rounded-lg border p-4">
                    {periodo ? (
                        <div>
                            <p className="font-medium">
                                {periodo.ano}: {ESTADOS[periodo.estado]}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                De {formatarData(periodo.abre_em)} a{' '}
                                {formatarData(periodo.encerra_em)}
                            </p>
                        </div>
                    ) : (
                        <p className="text-sm">
                            Crie um período para abrir as inscrições.
                        </p>
                    )}
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" onClick={copiar}>
                            <Copy /> Copiar link
                        </Button>
                        <Button variant="outline" asChild>
                            <a href={link} target="_blank" rel="noopener">
                                <ExternalLink /> Abrir página
                            </a>
                        </Button>
                        {podeConfigurar && periodo && (
                            <Button variant="outline" asChild>
                                <Link href={edit(periodo.id)}>
                                    <Pencil /> Editar período
                                </Link>
                            </Button>
                        )}
                        {podeConfigurar && (
                            <Button asChild>
                                <Link href={create()}>
                                    <CalendarPlus /> Novo período
                                </Link>
                            </Button>
                        )}
                    </div>
                </section>

                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        size="sm"
                        variant={
                            filtros.situacao === '' ? 'default' : 'outline'
                        }
                        onClick={() => filtrar({ situacao: '' })}
                    >
                        Todas (
                        {Object.values(totais).reduce(
                            (a, b) => a + Number(b),
                            0,
                        )}
                        )
                    </Button>
                    {situacoes.map((s) => (
                        <Button
                            key={s.value}
                            size="sm"
                            variant={
                                filtros.situacao === s.value
                                    ? 'default'
                                    : 'outline'
                            }
                            onClick={() =>
                                filtrar({ situacao: String(s.value) })
                            }
                        >
                            {s.label} ({totais[s.value] ?? 0})
                        </Button>
                    ))}
                </div>

                <form
                    role="search"
                    className="flex flex-wrap gap-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        filtrar({});
                    }}
                >
                    <div className="relative min-w-60 flex-1">
                        <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            className="pl-9"
                            placeholder="Buscar por nome ou e-mail"
                            aria-label="Buscar inscrições"
                            value={busca}
                            onChange={(e) => setBusca(e.target.value)}
                        />
                    </div>
                    {periodos.length > 1 && (
                        <NativeSelect
                            className="w-32"
                            aria-label="Ano"
                            opcoes={periodos.map((p) => ({
                                value: p.ano,
                                label: String(p.ano),
                            }))}
                            value={filtros.ano}
                            onChange={(e) => filtrar({ ano: e.target.value })}
                        />
                    )}
                    <Exportar csv={exportar({ query: filtros }).url} />
                </form>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nome</TableHead>
                            <TableHead>Idade</TableHead>
                            <TableHead>WhatsApp</TableHead>
                            <TableHead>Recebida em</TableHead>
                            <TableHead>Situação</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {inscricoes.data.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={5}
                                    className="py-8 text-center text-muted-foreground"
                                >
                                    Nenhuma inscrição encontrada.
                                </TableCell>
                            </TableRow>
                        )}
                        {inscricoes.data.map((i) => (
                            <TableRow key={i.id}>
                                <TableCell className="font-medium">
                                    <Link
                                        href={show(i.id)}
                                        className="hover:underline"
                                    >
                                        {i.nome}
                                    </Link>
                                </TableCell>
                                <TableCell className="whitespace-nowrap">
                                    {i.idade} anos
                                    {i.menor && ' (menor)'}
                                </TableCell>
                                <TableCell className="whitespace-nowrap">
                                    {formatarTelefone(i.telefone)}
                                </TableCell>
                                <TableCell className="whitespace-nowrap">
                                    {i.em}
                                </TableCell>
                                <TableCell>
                                    <InscricaoBadge
                                        situacao={i.situacao}
                                        label={i.situacao_label}
                                    />
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                <Paginacao pagina={inscricoes} />
            </div>
        </AppLayout>
    );
}
