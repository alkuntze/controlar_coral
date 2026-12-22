import { Head, Link, router } from '@inertiajs/react';
import { Check, ContactRound, Copy, Undo2 } from 'lucide-react';
import { useState } from 'react';
import Exportar from '@/components/exportar';
import Heading from '@/components/heading';
import InscricoesAbas from '@/components/inscricoes-abas';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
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
import { usePermissoes } from '@/hooks/use-permissoes';
import AppLayout from '@/layouts/app-layout';
import { avisarErro, avisarSucesso, confirmar } from '@/lib/alertas';
import { formatarTelefone } from '@/lib/formatos';
import { copiarTexto, primeiroNome } from '@/lib/whatsapp';
import { show as verCoralista } from '@/routes/coralistas';
import { index as inscricoesIndex } from '@/routes/inscricoes';
import {
    contatos,
    exportar,
    imprimir,
    index,
    marcar,
} from '@/routes/inscricoes/novos';
import { index as whatsappIndex } from '@/routes/whatsapp';
import type { BreadcrumbItem } from '@/types';

type Novo = {
    id: number;
    coralista_id: number;
    nome: string;
    telefone: string;
    idade: number | null;
    /** Nome do responsável, se for menor de idade. */
    responsavel: string | null;
    /** Para onde vai o convite: a pessoa ou o responsável. */
    contato: string;
    aprovada_em: string | null;
    no_grupo_em: string | null;
};

type Props = {
    novos: Novo[];
    ano: number;
    anos: number[];
    grupos: { id: number; nome: string; link_convite: string | null }[];
    coral: string;
    podeVerCoralista: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Inscrições', href: inscricoesIndex() },
    { title: 'Novos coralistas', href: index() },
];

export default function NovosCoralistas({
    novos,
    ano,
    anos,
    grupos,
    coral,
    podeVerCoralista,
}: Props) {
    const { enviaWhatsapp } = usePermissoes();
    const comLink = grupos.filter((g) => g.link_convite);
    const [grupoId, setGrupoId] = useState(String(comLink[0]?.id ?? ''));
    const [soFaltam, setSoFaltam] = useState(false);

    const grupo = comLink.find((g) => String(g.id) === grupoId);
    const faltam = novos.filter((n) => !n.no_grupo_em);
    const lista = soFaltam ? faltam : novos;
    const query = { ano };

    const convite = (n: Novo) =>
        n.responsavel
            ? `Olá, ${primeiroNome(n.responsavel)}! A inscrição de ${primeiroNome(n.nome)} no ${coral} foi aprovada. Que alegria! Este é o convite para o nosso grupo do WhatsApp: ${grupo?.link_convite}`
            : `Olá, ${primeiroNome(n.nome)}! Sua inscrição no ${coral} foi aprovada. Que alegria ter você com a gente! Este é o convite para o nosso grupo do WhatsApp: ${grupo?.link_convite}`;

    const marcarNoGrupo = (ids: number[], noGrupo: boolean) =>
        router.post(
            marcar().url,
            { ids, no_grupo: noGrupo },
            { preserveScroll: true },
        );

    const marcarTodos = async () => {
        const ok = await confirmar({
            titulo: `Marcar ${faltam.length} como no grupo?`,
            texto: 'Faça isso depois de adicionar todos no WhatsApp. Dá para desfazer um por um.',
            botao: 'Marcar todos',
        });

        if (ok) {
            marcarNoGrupo(
                faltam.map((n) => n.id),
                true,
            );
        }
    };

    const copiarNumeros = () =>
        copiarTexto(faltam.map((n) => formatarTelefone(n.telefone)).join('\n'))
            ? avisarSucesso('Números copiados.')
            : avisarErro('Use a planilha para copiar os números.');

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Novos coralistas" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Novos coralistas"
                    description="Aprovados na inscrição, para adicionar ao grupo do WhatsApp"
                />
                <InscricoesAbas atual="novos" />

                <div className="flex flex-wrap items-end justify-between gap-4">
                    <p className="text-lg font-medium">
                        {novos.length - faltam.length} de {novos.length} no
                        grupo
                    </p>
                    <div className="flex flex-wrap items-center gap-3">
                        <label className="flex h-9 items-center gap-2 rounded-md border px-3 text-sm max-md:h-11">
                            <Checkbox
                                checked={soFaltam}
                                onCheckedChange={(v) => setSoFaltam(v === true)}
                            />
                            Falta adicionar
                        </label>
                        {anos.length > 1 && (
                            <NativeSelect
                                className="w-28"
                                aria-label="Ano"
                                opcoes={anos.map((a) => ({
                                    value: a,
                                    label: String(a),
                                }))}
                                value={String(ano)}
                                onChange={(e) =>
                                    router.get(index().url, {
                                        ano: e.target.value,
                                    })
                                }
                            />
                        )}
                        <Exportar
                            csv={exportar({ query }).url}
                            imprimir={imprimir({ query }).url}
                        />
                    </div>
                </div>

                {faltam.length > 0 && (
                    <div className="grid gap-4 lg:grid-cols-2">
                        <section className="space-y-3 rounded-lg border p-4">
                            <h3 className="font-medium">
                                Adicionar todos de uma vez
                            </h3>
                            <p className="text-sm text-muted-foreground">
                                Baixe os contatos no celular e abra o arquivo
                                para salvar na agenda. Depois, no grupo, toque
                                em “Adicionar participantes” e busque por “Coral{' '}
                                {ano}”.
                            </p>
                            <div className="flex flex-wrap gap-2">
                                <Button asChild>
                                    <a href={contatos({ query }).url} download>
                                        <ContactRound /> Baixar{' '}
                                        {faltam.length === 1
                                            ? '1 contato'
                                            : `${faltam.length} contatos`}
                                    </a>
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={copiarNumeros}
                                >
                                    <Copy /> Copiar números
                                </Button>
                                <Button variant="outline" onClick={marcarTodos}>
                                    <Check /> Marcar todos no grupo
                                </Button>
                            </div>
                        </section>

                        {enviaWhatsapp && (
                            <section className="space-y-3 rounded-lg border p-4">
                                <h3 className="font-medium">
                                    Mandar o convite
                                </h3>
                                <p className="text-sm text-muted-foreground">
                                    Para quem não permite ser adicionado por
                                    outros. O convite do menor de idade vai para
                                    o responsável.
                                </p>
                                {comLink.length > 0 ? (
                                    <div className="grid max-w-xs gap-2">
                                        <Label htmlFor="grupo">Grupo</Label>
                                        <NativeSelect
                                            id="grupo"
                                            opcoes={comLink.map((g) => ({
                                                value: g.id,
                                                label: g.nome,
                                            }))}
                                            value={grupoId}
                                            onChange={(e) =>
                                                setGrupoId(e.target.value)
                                            }
                                        />
                                    </div>
                                ) : (
                                    <p className="text-sm">
                                        Nenhum grupo com link de convite.{' '}
                                        <Link
                                            href={whatsappIndex()}
                                            className="underline underline-offset-4"
                                        >
                                            Cadastrar grupo
                                        </Link>
                                    </p>
                                )}
                            </section>
                        )}
                    </div>
                )}

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nome</TableHead>
                            <TableHead>WhatsApp</TableHead>
                            <TableHead>Aprovação</TableHead>
                            <TableHead>No grupo</TableHead>
                            <TableHead className="text-right">Ações</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {lista.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={5}
                                    className="py-8 text-center text-muted-foreground"
                                >
                                    {novos.length === 0
                                        ? 'Quem for aprovado na inscrição aparece aqui.'
                                        : 'Todos já estão no grupo.'}
                                </TableCell>
                            </TableRow>
                        )}
                        {lista.map((n) => (
                            <TableRow key={n.id}>
                                <TableCell>
                                    {podeVerCoralista ? (
                                        <Link
                                            href={verCoralista(n.coralista_id)}
                                            className="font-medium hover:underline"
                                        >
                                            {n.nome}
                                        </Link>
                                    ) : (
                                        <span className="font-medium">
                                            {n.nome}
                                        </span>
                                    )}
                                    <p className="text-sm text-muted-foreground">
                                        {n.idade !== null && `${n.idade} anos`}
                                        {n.responsavel &&
                                            `. Responsável: ${n.responsavel}`}
                                    </p>
                                </TableCell>
                                <TableCell className="whitespace-nowrap">
                                    {formatarTelefone(n.telefone)}
                                </TableCell>
                                <TableCell>{n.aprovada_em}</TableCell>
                                <TableCell className="whitespace-nowrap">
                                    {n.no_grupo_em
                                        ? `Desde ${n.no_grupo_em}`
                                        : 'Falta adicionar'}
                                </TableCell>
                                <TableCell>
                                    <div className="flex justify-end gap-2">
                                        {n.no_grupo_em ? (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    marcarNoGrupo([n.id], false)
                                                }
                                            >
                                                <Undo2 /> Desfazer
                                            </Button>
                                        ) : (
                                            <>
                                                {enviaWhatsapp && grupo && (
                                                    <WhatsappIndividual
                                                        coralistaId={
                                                            n.coralista_id
                                                        }
                                                        telefone={n.contato}
                                                        texto={convite(n)}
                                                    >
                                                        Convite
                                                    </WhatsappIndividual>
                                                )}
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        marcarNoGrupo(
                                                            [n.id],
                                                            true,
                                                        )
                                                    }
                                                >
                                                    <Check /> No grupo
                                                </Button>
                                            </>
                                        )}
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </AppLayout>
    );
}
