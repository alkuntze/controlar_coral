import { Head, Link, router } from '@inertiajs/react';
import { Check, Mic, Search } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import MiniaturaCoralista from '@/components/miniatura-coralista';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { cn } from '@/lib/utils';
import { create, index, jaFeito } from '@/routes/testes-voz';
import type { BreadcrumbItem } from '@/types';

type Linha = {
    id: number;
    nome: string;
    miniatura: string | null;
    naipe: string;
    /** Ano da inscrição. */
    ano: number | null;
    testado: boolean;
    /** Null com `testado`: feito antes do sistema. */
    testado_em: string | null;
};

type Aba = 'novos' | 'veteranos';
type Filtros = {
    aba: Aba;
    busca: string;
    ano: string;
    naipe: string;
    feitos: string;
};

type Props = {
    coralistas: Paginado<Linha>;
    filtros: Filtros;
    totais: Record<Aba, { total: number; feitos: number }>;
    anos: number[];
    naipes: { id: number; nome: string }[];
};

const ABAS: { chave: Aba; titulo: string; texto: string }[] = [
    {
        chave: 'novos',
        titulo: 'Novos',
        texto: 'O teste define o naipe de quem entrou pela inscrição. Até lá, a pessoa fica em “A definir”.',
    },
    {
        chave: 'veteranos',
        titulo: 'Veteranos',
        texto: 'Cada um faz o teste uma única vez, para confirmar o naipe. Enquanto isso, continua cantando normalmente.',
    },
];

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Testes de voz', href: index() },
];

export default function TestesVozIndex({
    coralistas,
    filtros,
    totais,
    anos,
    naipes,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca);
    const [marcados, setMarcados] = useState<number[]>([]);
    const aba = ABAS.find((a) => a.chave === filtros.aba)!;
    const { total, feitos } = totais[filtros.aba];
    const pendentes = filtros.feitos !== '1';
    // Marcar em lote só serve para veterano: o novo precisa do teste para ter naipe.
    const emLote = filtros.aba === 'veteranos' && pendentes;
    const ids = coralistas.data.map((c) => c.id);
    const selecionados = marcados.filter((id) => ids.includes(id));

    const filtrar = (novos: Partial<Filtros>) => {
        setMarcados([]);
        router.get(
            index().url,
            { ...filtros, busca, ...novos },
            { preserveState: true, replace: true },
        );
    };

    const marcarFeitos = async () => {
        const ok = await confirmar({
            titulo: `${selecionados.length} já ${selecionados.length === 1 ? 'fez' : 'fizeram'} o teste?`,
            texto: 'Cada um continua no naipe em que está hoje.',
            botao: 'Já fez o teste',
        });

        if (ok) {
            router.post(
                jaFeito().url,
                { ids: selecionados },
                { preserveScroll: true, onSuccess: () => setMarcados([]) },
            );
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Testes de voz" />

            <div className="space-y-6 p-4">
                <Heading title="Testes de voz" description={aba.texto} />

                <nav aria-label="Testes de voz" className="flex gap-1 border-b">
                    {ABAS.map((a) => (
                        <Link
                            key={a.chave}
                            href={index({ query: { aba: a.chave } })}
                            aria-current={
                                a.chave === filtros.aba ? 'page' : undefined
                            }
                            className={cn(
                                '-mb-px border-b-2 border-transparent px-3 py-2 text-sm font-medium text-muted-foreground hover:text-foreground',
                                a.chave === filtros.aba &&
                                    'border-primary text-foreground',
                            )}
                        >
                            {a.titulo} (
                            {totais[a.chave].total - totais[a.chave].feitos}{' '}
                            pendentes)
                        </Link>
                    ))}
                </nav>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="text-lg font-medium">
                        {total > 0
                            ? `${feitos} de ${total} com o teste feito`
                            : 'Nenhum coralista neste grupo'}
                    </p>
                    <div className="flex gap-2">
                        <Button
                            size="sm"
                            variant={pendentes ? 'default' : 'outline'}
                            onClick={() => filtrar({ feitos: '' })}
                        >
                            Pendentes
                        </Button>
                        <Button
                            size="sm"
                            variant={pendentes ? 'outline' : 'default'}
                            onClick={() => filtrar({ feitos: '1' })}
                        >
                            Feitos
                        </Button>
                    </div>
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
                            placeholder="Buscar por nome"
                            aria-label="Buscar coralistas"
                            value={busca}
                            onChange={(e) => setBusca(e.target.value)}
                        />
                    </div>
                    {filtros.aba === 'novos' ? (
                        anos.length > 0 && (
                            <NativeSelect
                                className="w-48"
                                aria-label="Ano da inscrição"
                                vazio="Todos os anos"
                                opcoes={anos.map((a) => ({
                                    value: a,
                                    label: `Inscrição de ${a}`,
                                }))}
                                value={filtros.ano}
                                onChange={(e) =>
                                    filtrar({ ano: e.target.value })
                                }
                            />
                        )
                    ) : (
                        <NativeSelect
                            className="w-48"
                            aria-label="Naipe"
                            vazio="Todos os naipes"
                            opcoes={naipes.map((n) => ({
                                value: n.id,
                                label: n.nome,
                            }))}
                            value={filtros.naipe}
                            onChange={(e) => filtrar({ naipe: e.target.value })}
                        />
                    )}
                </form>

                {emLote && ids.length > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3">
                        <p className="text-sm text-muted-foreground">
                            Alguém fez o teste antes de o sistema existir?
                            Marque os nomes e confirme.
                        </p>
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={selecionados.length === 0}
                            onClick={marcarFeitos}
                        >
                            <Check /> Já fez o teste
                            {selecionados.length > 0 &&
                                ` (${selecionados.length})`}
                        </Button>
                    </div>
                )}

                <Table>
                    <TableHeader>
                        <TableRow>
                            {emLote && (
                                <TableHead className="w-10">
                                    <Checkbox
                                        aria-label="Marcar todos desta página"
                                        checked={
                                            ids.length > 0 &&
                                            selecionados.length === ids.length
                                        }
                                        onCheckedChange={(v) =>
                                            setMarcados(v === true ? ids : [])
                                        }
                                    />
                                </TableHead>
                            )}
                            <TableHead>Nome</TableHead>
                            <TableHead>Naipe</TableHead>
                            {filtros.aba === 'novos' && (
                                <TableHead>Inscrição</TableHead>
                            )}
                            <TableHead>Teste de voz</TableHead>
                            <TableHead className="text-right">Ações</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {coralistas.data.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={6}
                                    className="py-8 text-center text-muted-foreground"
                                >
                                    {pendentes
                                        ? 'Ninguém com teste pendente aqui.'
                                        : 'Nenhum teste feito ainda.'}
                                </TableCell>
                            </TableRow>
                        )}
                        {coralistas.data.map((c) => (
                            <TableRow key={c.id}>
                                {emLote && (
                                    <TableCell>
                                        <Checkbox
                                            aria-label={`Marcar ${c.nome}`}
                                            checked={marcados.includes(c.id)}
                                            onCheckedChange={(v) =>
                                                setMarcados((m) =>
                                                    v === true
                                                        ? [...m, c.id]
                                                        : m.filter(
                                                              (id) =>
                                                                  id !== c.id,
                                                          ),
                                                )
                                            }
                                        />
                                    </TableCell>
                                )}
                                <TableCell>
                                    <div className="flex items-center gap-3 font-medium">
                                        <MiniaturaCoralista
                                            nome={c.nome}
                                            src={c.miniatura}
                                        />
                                        {c.nome}
                                    </div>
                                </TableCell>
                                <TableCell>{c.naipe}</TableCell>
                                {filtros.aba === 'novos' && (
                                    <TableCell>{c.ano ?? '—'}</TableCell>
                                )}
                                <TableCell className="whitespace-nowrap">
                                    {c.testado
                                        ? (c.testado_em ??
                                          'Feito antes do sistema')
                                        : 'Pendente'}
                                </TableCell>
                                <TableCell className="text-right">
                                    <Button
                                        size="sm"
                                        variant={
                                            c.testado ? 'outline' : 'default'
                                        }
                                        asChild
                                    >
                                        <Link href={create(c.id)}>
                                            <Mic />{' '}
                                            {c.testado
                                                ? 'Novo teste'
                                                : 'Registrar teste'}
                                        </Link>
                                    </Button>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                <Paginacao pagina={coralistas} />
            </div>
        </AppLayout>
    );
}
