import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search, Upload } from 'lucide-react';
import { useState } from 'react';
import Exportar from '@/components/exportar';
import Heading from '@/components/heading';
import IlustracaoRegente from '@/components/ilustracao-regente';
import LiderBadge from '@/components/lider-badge';
import MiniaturaCoralista from '@/components/miniatura-coralista';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import SituacaoBadge from '@/components/situacao-badge';
import SolistaBadge from '@/components/solista-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { formatarTelefone } from '@/lib/formatos';
import {
    create,
    exportar,
    imprimir,
    importar,
    index,
    show,
} from '@/routes/coralistas';
import type { BreadcrumbItem } from '@/types';

type Linha = {
    id: number;
    nome: string;
    miniatura: string | null;
    naipe: string;
    subnaipe: string | null;
    telefone: string | null;
    email: string | null;
    idade: string;
    situacao: string;
    situacao_label: string;
    lider: boolean;
    solista: boolean;
    /** Ainda no naipe "A definir". */
    teste_pendente: boolean;
};

type Filtros = {
    busca: string;
    naipe: string;
    situacao: string;
    solista: string;
};

type Props = {
    coralistas: Paginado<Linha>;
    filtros: Filtros;
    naipes: { id: number; nome: string }[];
    situacoes: Opcao[];
    podeGerenciar: boolean;
    semCadastro: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Coralistas', href: index() }];

export default function CoralistasIndex({
    coralistas,
    filtros,
    naipes,
    situacoes,
    podeGerenciar,
    semCadastro,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca);

    const filtrar = (novos: Partial<Filtros>) => {
        router.get(
            index().url,
            { ...filtros, busca, ...novos },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Coralistas" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Coralistas"
                        description="Cadastro, naipe e situação de quem canta no coral"
                    />
                    {podeGerenciar && !semCadastro && (
                        <div className="flex gap-2">
                            <Button variant="outline" asChild>
                                <Link href={importar()}>
                                    <Upload /> Importar CSV
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus /> Novo coralista
                                </Link>
                            </Button>
                        </div>
                    )}
                </div>

                {semCadastro ? (
                    <div className="flex flex-col items-center gap-6 rounded-xl border border-dashed px-6 py-10 text-center">
                        <IlustracaoRegente className="w-64 max-w-full" />
                        <div className="max-w-md space-y-2">
                            <h2 className="text-lg font-semibold">
                                Nenhum coralista cadastrado ainda
                            </h2>
                            <p className="text-sm text-balance text-muted-foreground">
                                {podeGerenciar
                                    ? 'Cadastre quem canta no coral, um por um, ou traga a lista toda de uma planilha CSV.'
                                    : 'Quando a diretoria cadastrar os coralistas, eles aparecem aqui.'}
                            </p>
                        </div>
                        {podeGerenciar && (
                            <div className="flex flex-wrap justify-center gap-2">
                                <Button asChild>
                                    <Link href={create()}>
                                        <Plus /> Novo coralista
                                    </Link>
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={importar()}>
                                        <Upload /> Importar CSV
                                    </Link>
                                </Button>
                            </div>
                        )}
                    </div>
                ) : (
                    <>
                        <Exportar
                            csv={exportar({ query: filtros }).url}
                            imprimir={imprimir({ query: filtros }).url}
                        />

                        <form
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
                                    placeholder="Buscar por nome"
                                    value={busca}
                                    onChange={(e) => setBusca(e.target.value)}
                                />
                            </div>
                            <NativeSelect
                                className="w-44"
                                aria-label="Naipe"
                                vazio="Todos os naipes"
                                opcoes={naipes.map((n) => ({
                                    value: n.id,
                                    label: n.nome,
                                }))}
                                value={filtros.naipe}
                                onChange={(e) =>
                                    filtrar({ naipe: e.target.value })
                                }
                            />
                            <NativeSelect
                                className="w-44"
                                aria-label="Situação"
                                vazio="Todas as situações"
                                opcoes={situacoes}
                                value={filtros.situacao}
                                onChange={(e) =>
                                    filtrar({ situacao: e.target.value })
                                }
                            />
                            <label className="flex h-9 items-center gap-2 rounded-md border px-3 text-sm max-md:h-11">
                                <Checkbox
                                    checked={filtros.solista === '1'}
                                    onCheckedChange={(v) =>
                                        filtrar({
                                            solista: v === true ? '1' : '',
                                        })
                                    }
                                />
                                Só solistas
                            </label>
                        </form>

                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Nome</TableHead>
                                    <TableHead>Naipe</TableHead>
                                    <TableHead>Idade</TableHead>
                                    <TableHead>Telefone</TableHead>
                                    <TableHead>E-mail</TableHead>
                                    <TableHead>Situação</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {coralistas.data.length === 0 && (
                                    <TableRow>
                                        <TableCell
                                            colSpan={6}
                                            className="py-8 text-center text-muted-foreground"
                                        >
                                            Nenhum coralista encontrado.
                                        </TableCell>
                                    </TableRow>
                                )}
                                {coralistas.data.map((c) => (
                                    <TableRow key={c.id}>
                                        <TableCell className="font-medium">
                                            <div className="flex items-center gap-3">
                                                <MiniaturaCoralista
                                                    nome={c.nome}
                                                    src={c.miniatura}
                                                />
                                                <div>
                                                    <Link
                                                        href={show(c.id)}
                                                        className="hover:underline"
                                                    >
                                                        {c.nome}
                                                    </Link>
                                                    {c.lider && (
                                                        <LiderBadge className="ml-2" />
                                                    )}
                                                    {c.solista && (
                                                        <SolistaBadge className="ml-2" />
                                                    )}
                                                    {c.teste_pendente && (
                                                        <Badge
                                                            variant="outline"
                                                            className="ml-2"
                                                        >
                                                            Teste de voz
                                                            pendente
                                                        </Badge>
                                                    )}
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {c.subnaipe ?? c.naipe}
                                        </TableCell>
                                        <TableCell className="text-sm whitespace-nowrap">
                                            {c.idade}
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            {formatarTelefone(c.telefone)}
                                        </TableCell>
                                        <TableCell>{c.email}</TableCell>
                                        <TableCell>
                                            <SituacaoBadge
                                                situacao={c.situacao}
                                                label={c.situacao_label}
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>

                        <Paginacao pagina={coralistas} />
                    </>
                )}
            </div>
        </AppLayout>
    );
}
