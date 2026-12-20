import { Head, Link, router } from '@inertiajs/react';
import { Download, Mic, Pencil, ShieldX } from 'lucide-react';
import AcessoCoralista from '@/components/acesso-coralista';
import type { Acesso } from '@/components/acesso-coralista';
import AcessosUsuario from '@/components/acessos-usuario';
import type { Acessos } from '@/components/acessos-usuario';
import DataInput from '@/components/data-input';
import Formulario from '@/components/formulario';
import InputError from '@/components/input-error';
import LiderBadge from '@/components/lider-badge';
import LinkHistorico from '@/components/link-historico';
import Percentual from '@/components/percentual';
import SituacaoBadge from '@/components/situacao-badge';
import SolistaBadge from '@/components/solista-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
import WhatsappIndividual from '@/components/whatsapp-individual';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { formatarData, formatarTelefone } from '@/lib/formatos';
import { primeiroNome } from '@/lib/whatsapp';
import { frequencia as rotaFrequencia } from '@/routes';
import {
    anonimizar,
    dados as rotaDados,
    edit,
    index,
    situacao as rotaSituacao,
} from '@/routes/coralistas';
import { show as verObra } from '@/routes/obras';
import { create as registrarTeste } from '@/routes/testes-voz';
import type { BreadcrumbItem } from '@/types';

type Coralista = {
    id: number;
    nome: string;
    email: string | null;
    telefone: string | null;
    data_nascimento: string | null;
    idade: string;
    data_entrada: string;
    naipe: string;
    subnaipe: string | null;
    situacao: string;
    situacao_label: string;
    observacoes: string | null;
    foto_url: string | null;
    consentimento_em: string | null;
    anonimizado: boolean;
    /** Nome do naipe que lidera, se for líder. */
    lidera: string | null;
    solista: boolean;
    /** Telefone, se pode receber mensagem individual (tem consentimento). */
    whatsapp: string | null;
};

type HistoricoNaipe = {
    id: number;
    naipe: string;
    subnaipe: string | null;
    inicio: string;
    fim: string | null;
    por: string | null;
};

type HistoricoSituacao = {
    id: number;
    situacao: string;
    inicio: string;
    motivo: string | null;
    por: string | null;
};

type TesteVoz = {
    id: number;
    /** Null: feito antes do sistema. */
    data: string | null;
    naipe: string;
    observacoes: string | null;
    por: string | null;
};

type Props = {
    coralista: Coralista;
    testesVoz: TesteVoz[];
    /** Ativo e ainda no naipe "A definir". */
    testePendente: boolean;
    podeTestarVoz: boolean;
    historicoNaipes: HistoricoNaipe[];
    historicoSituacoes: HistoricoSituacao[];
    /** Obras em que sola. */
    solos: { obra_id: number; titulo: string; observacao: string | null }[];
    situacoes: Opcao[];
    podeGerenciar: boolean;
    /** Só para o administrador. */
    acesso: Acesso | null;
    /** Dispositivos da conta ligada: só para o administrador geral. */
    acessos: Acessos | null;
    /** Últimos 3 meses; null sem permissão de ver a frequência. */
    frequencia: {
        de: string;
        ate: string;
        ensaios: TotaisFrequencia | null;
        eventos: TotaisFrequencia | null;
    } | null;
};

type TotaisFrequencia = {
    total: number;
    presentes: number;
    atrasos: number;
    faltas: number;
    justificadas: number;
    percentual: number;
};

function ResumoFrequencia({
    rotulo,
    totais,
}: {
    rotulo: string;
    totais: TotaisFrequencia | null;
}) {
    return (
        <div className="space-y-1">
            <p className="text-sm text-muted-foreground">{rotulo}</p>
            {totais ? (
                <>
                    <Percentual valor={totais.percentual} />
                    <p className="text-xs text-muted-foreground">
                        {totais.presentes} P · {totais.atrasos} A ·{' '}
                        {totais.faltas} F · {totais.justificadas} FJ (
                        {totais.total} chamada{totais.total === 1 ? '' : 's'})
                    </p>
                </>
            ) : (
                <p className="text-sm">Sem chamada no período.</p>
            )}
        </div>
    );
}

const hoje = () => new Date().toISOString().slice(0, 10);

function Dado({
    rotulo,
    valor,
    detalhe,
}: {
    rotulo: string;
    valor: string | null;
    detalhe?: string;
}) {
    return (
        <div>
            <dt className="text-sm text-muted-foreground">{rotulo}</dt>
            <dd className="font-medium">{valor || '—'}</dd>
            {detalhe && (
                <dd className="text-sm text-muted-foreground">{detalhe}</dd>
            )}
        </div>
    );
}

export default function CoralistaShow({
    coralista,
    testesVoz,
    testePendente,
    podeTestarVoz,
    historicoNaipes,
    historicoSituacoes,
    solos,
    situacoes,
    podeGerenciar,
    acesso,
    acessos,
    frequencia: freq,
}: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Coralistas', href: index() },
        { title: coralista.nome, href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={coralista.nome} />

            <div className="max-w-4xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-center gap-4">
                        {coralista.foto_url && (
                            <img
                                src={coralista.foto_url}
                                alt={coralista.nome}
                                className="size-16 rounded-full object-cover"
                            />
                        )}
                        <div className="space-y-1">
                            <h2 className="text-xl font-semibold tracking-tight">
                                {coralista.nome}
                            </h2>
                            <div className="flex flex-wrap gap-2">
                                <SituacaoBadge
                                    situacao={coralista.situacao}
                                    label={coralista.situacao_label}
                                />
                                {coralista.lidera && (
                                    <LiderBadge naipe={coralista.lidera} />
                                )}
                                {coralista.solista && <SolistaBadge />}
                                {testePendente && (
                                    <Badge variant="outline">
                                        Teste de voz pendente
                                    </Badge>
                                )}
                            </div>
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {coralista.whatsapp && (
                            <WhatsappIndividual
                                coralistaId={coralista.id}
                                telefone={coralista.whatsapp}
                                texto={`Olá, ${primeiroNome(coralista.nome)}! `}
                                size="default"
                            >
                                WhatsApp
                            </WhatsappIndividual>
                        )}
                        <LinkHistorico tipo="coralista" id={coralista.id} />
                        {podeGerenciar && (
                            <Button asChild>
                                <Link href={edit(coralista.id)}>
                                    <Pencil /> Editar
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                <Card>
                    <CardContent>
                        <dl className="grid gap-4 sm:grid-cols-3">
                            <Dado
                                rotulo="Naipe"
                                valor={
                                    coralista.subnaipe
                                        ? `${coralista.naipe} (${coralista.subnaipe})`
                                        : coralista.naipe
                                }
                            />
                            <Dado
                                rotulo="WhatsApp"
                                valor={formatarTelefone(coralista.telefone)}
                            />
                            <Dado rotulo="E-mail" valor={coralista.email} />
                            <Dado
                                rotulo="Nascimento"
                                valor={formatarData(coralista.data_nascimento)}
                                detalhe={coralista.idade}
                            />
                            <Dado
                                rotulo="Entrada no coral"
                                valor={formatarData(coralista.data_entrada)}
                            />
                            <Dado
                                rotulo="Consentimento LGPD"
                                valor={
                                    coralista.consentimento_em
                                        ? `Registrado em ${coralista.consentimento_em}`
                                        : 'Não registrado'
                                }
                            />
                        </dl>
                        {coralista.observacoes && (
                            <p className="mt-4 text-sm whitespace-pre-line">
                                {coralista.observacoes}
                            </p>
                        )}
                    </CardContent>
                </Card>

                {freq && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between gap-2">
                            <CardTitle>
                                Frequência nos últimos 3 meses
                            </CardTitle>
                            <Link
                                href={rotaFrequencia({
                                    query: { de: freq.de, ate: freq.ate },
                                })}
                                className="text-sm text-primary hover:underline"
                            >
                                Ver todos
                            </Link>
                        </CardHeader>
                        <CardContent className="grid gap-6 sm:grid-cols-2">
                            <ResumoFrequencia
                                rotulo="Ensaios"
                                totais={freq.ensaios}
                            />
                            <ResumoFrequencia
                                rotulo="Eventos (quando escalado)"
                                totais={freq.eventos}
                            />
                        </CardContent>
                    </Card>
                )}

                {acesso && !coralista.anonimizado && (
                    <AcessoCoralista
                        acesso={acesso}
                        coralista={coralista}
                        lidera={coralista.lidera}
                    />
                )}

                {acessos && acesso?.usuario && (
                    <AcessosUsuario
                        acessos={acessos}
                        userId={acesso.usuario.id}
                    />
                )}

                {podeGerenciar && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Mudar situação</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Formulario
                                {...rotaSituacao.form(coralista.id)}
                                resetOnSuccess
                                className="grid gap-4 sm:grid-cols-4 sm:items-end"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="situacao">
                                                Nova situação
                                            </Label>
                                            <NativeSelect
                                                id="situacao"
                                                name="situacao"
                                                required
                                                opcoes={situacoes.filter(
                                                    (s) =>
                                                        s.value !==
                                                        coralista.situacao,
                                                )}
                                            />
                                            <InputError
                                                message={errors.situacao}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="data">
                                                A partir de
                                            </Label>
                                            <DataInput
                                                id="data"
                                                name="data"
                                                defaultValue={hoje()}
                                                required
                                            />
                                            <InputError message={errors.data} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="motivo">
                                                Motivo
                                            </Label>
                                            <Input
                                                id="motivo"
                                                name="motivo"
                                                placeholder="Opcional"
                                            />
                                            <InputError
                                                message={errors.motivo}
                                            />
                                        </div>
                                        <Button disabled={processing}>
                                            Salvar
                                        </Button>
                                    </>
                                )}
                            </Formulario>
                        </CardContent>
                    </Card>
                )}

                {(coralista.solista || solos.length > 0) && (
                    <section className="space-y-3">
                        <h3 className="font-medium">Solista em</h3>
                        {solos.length === 0 ? (
                            <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                                Ainda não está como solista em nenhuma obra. A
                                escolha é feita na página da obra.
                            </p>
                        ) : (
                            <ul className="divide-y rounded-lg border">
                                {solos.map((s) => (
                                    <li key={s.obra_id} className="p-3">
                                        <Link
                                            href={verObra(s.obra_id)}
                                            className="font-medium hover:underline"
                                        >
                                            {s.titulo}
                                        </Link>
                                        {s.observacao && (
                                            <span className="ml-2 text-sm text-muted-foreground italic">
                                                {s.observacao}
                                            </span>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                )}

                {(testesVoz.length > 0 || podeTestarVoz) && (
                    <section className="space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h3 className="font-medium">Teste de voz</h3>
                            {podeTestarVoz && (
                                <Button
                                    size="sm"
                                    variant={
                                        testePendente ? 'default' : 'outline'
                                    }
                                    asChild
                                >
                                    <Link href={registrarTeste(coralista.id)}>
                                        <Mic />{' '}
                                        {testesVoz.length > 0
                                            ? 'Novo teste'
                                            : 'Registrar teste'}
                                    </Link>
                                </Button>
                            )}
                        </div>
                        {testesVoz.length === 0 ? (
                            <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                                Ainda não fez o teste de voz.
                            </p>
                        ) : (
                            <ul className="divide-y rounded-lg border">
                                {testesVoz.map((t) => (
                                    <li key={t.id} className="space-y-1 p-3">
                                        <p className="font-medium">{t.naipe}</p>
                                        <p className="text-sm text-muted-foreground">
                                            {t.data
                                                ? `Feito em ${t.data}`
                                                : 'Feito antes do sistema'}
                                            {t.por &&
                                                `, registrado por ${t.por}`}
                                        </p>
                                        {t.observacoes && (
                                            <p className="text-sm whitespace-pre-line">
                                                {t.observacoes}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="space-y-3">
                        <h3 className="font-medium">Histórico de naipe</h3>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Naipe</TableHead>
                                    <TableHead>Período</TableHead>
                                    <TableHead>Por</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {historicoNaipes.map((h) => (
                                    <TableRow key={h.id}>
                                        <TableCell>
                                            {h.subnaipe
                                                ? `${h.naipe} (${h.subnaipe})`
                                                : h.naipe}
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            {h.inicio} – {h.fim ?? 'atual'}
                                        </TableCell>
                                        <TableCell>{h.por ?? '—'}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </section>

                    <section className="space-y-3">
                        <h3 className="font-medium">Histórico de situação</h3>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Situação</TableHead>
                                    <TableHead>Desde</TableHead>
                                    <TableHead>Motivo</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {historicoSituacoes.map((h) => (
                                    <TableRow key={h.id}>
                                        <TableCell>{h.situacao}</TableCell>
                                        <TableCell>{h.inicio}</TableCell>
                                        <TableCell>{h.motivo ?? '—'}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </section>
                </div>

                {podeGerenciar && !coralista.anonimizado && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-4">
                        <div>
                            <p className="font-medium">
                                Dados do coralista (LGPD)
                            </p>
                            <p className="text-sm text-muted-foreground">
                                Arquivo com tudo o que o coral guarda sobre a
                                pessoa, para entregar quando ela pedir.
                            </p>
                        </div>
                        <Button variant="outline" asChild>
                            <a href={rotaDados(coralista.id).url} download>
                                <Download /> Baixar dados
                            </a>
                        </Button>
                    </div>
                )}

                {podeGerenciar && !coralista.anonimizado && (
                    <div className="space-y-3 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
                        <div className="text-red-700 dark:text-red-100">
                            <p className="font-medium">
                                Excluir dados pessoais (LGPD)
                            </p>
                            <p className="text-sm">
                                Apaga nome, contato, nascimento, foto e
                                observações. O histórico de presença continua,
                                sem identificar a pessoa. Não pode ser desfeito.
                            </p>
                        </div>
                        <Button
                            variant="destructive"
                            onClick={async () => {
                                const ok = await confirmar({
                                    titulo: `Excluir os dados de ${coralista.nome}?`,
                                    texto: 'Os dados pessoais serão apagados definitivamente e a situação passa para Desligado. Não pode ser desfeito.',
                                    botao: 'Excluir dados',
                                    perigo: true,
                                });

                                if (ok) {
                                    router.post(anonimizar(coralista.id).url);
                                }
                            }}
                        >
                            <ShieldX /> Excluir dados
                        </Button>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
