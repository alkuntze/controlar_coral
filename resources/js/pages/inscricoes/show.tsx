import { Head, Link, router } from '@inertiajs/react';
import { Check, MessageCircle, Trash2 } from 'lucide-react';
import Formulario from '@/components/formulario';
import InputError from '@/components/input-error';
import InscricaoBadge from '@/components/inscricao-badge';
import LinkHistorico from '@/components/link-historico';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { formatarData, formatarTelefone } from '@/lib/formatos';
import { linkConversa, primeiroNome } from '@/lib/whatsapp';
import { show as verCoralista } from '@/routes/coralistas';
import { aprovar, destroy, index, update } from '@/routes/inscricoes';
import type { BreadcrumbItem } from '@/types';

type Props = {
    inscricao: {
        id: number;
        nome: string;
        telefone: string;
        email: string;
        data_nascimento: string;
        idade: string;
        menor: boolean;
        responsavel_nome: string | null;
        responsavel_telefone: string | null;
        contato_nome: string;
        contato_telefone: string;
        experiencia: string | null;
        anotacoes: string | null;
        ano: number;
        situacao: string;
        situacao_label: string;
        em: string;
        consentimento_em: string;
        analisado_por: string | null;
        analisado_em: string | null;
        coralista: { id: number; nome: string } | null;
    };
    existente: { id: number; nome: string } | null;
    coral: string;
    situacoes: Opcao[];
    podeGerenciar: boolean;
    podeAprovar: boolean;
};

function Dado({
    rotulo,
    valor,
    detalhe,
}: {
    rotulo: string;
    valor: string;
    detalhe?: string;
}) {
    return (
        <div className="min-w-0">
            <dt className="text-sm text-muted-foreground">{rotulo}</dt>
            <dd className="font-medium break-words">{valor}</dd>
            {detalhe && (
                <dd className="text-sm text-muted-foreground">{detalhe}</dd>
            )}
        </div>
    );
}

export default function InscricaoShow({
    inscricao: i,
    existente,
    coral,
    situacoes,
    podeGerenciar,
    podeAprovar,
}: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Inscrições', href: index() },
        { title: i.nome, href: '#' },
    ];
    const aprovada = i.situacao === 'aprovada';
    const sobre = i.menor
        ? `sobre a inscrição de ${primeiroNome(i.nome)}`
        : 'sobre a sua inscrição';

    const excluir = async () => {
        const ok = await confirmar({
            titulo: `Excluir a inscrição de ${i.nome}?`,
            texto: aprovada
                ? 'Os dados da inscrição serão apagados. O cadastro de coralista continua.'
                : 'Os dados serão apagados definitivamente. A pessoa poderá se inscrever de novo.',
            botao: 'Excluir inscrição',
            perigo: true,
        });

        if (ok) {
            router.delete(destroy(i.id).url);
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={i.nome} />

            <div className="max-w-4xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1">
                        <h2 className="text-xl font-semibold tracking-tight">
                            {i.nome}
                        </h2>
                        <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            <InscricaoBadge
                                situacao={i.situacao}
                                label={i.situacao_label}
                            />
                            Inscrição para {i.ano}, recebida em {i.em}
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <a
                                href={linkConversa(
                                    i.contato_telefone,
                                    `Olá, ${primeiroNome(i.contato_nome)}! Aqui é do ${coral}, ${sobre} no coral. `,
                                )}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <MessageCircle className="text-green-600" />{' '}
                                {i.menor ? 'Falar com responsável' : 'WhatsApp'}
                            </a>
                        </Button>
                        <LinkHistorico tipo="inscricao" id={i.id} />
                        {podeAprovar && !aprovada && (
                            <Button asChild>
                                <Link href={aprovar(i.id)}>
                                    <Check /> Aprovar
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                {existente && (
                    <p className="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">
                        Já é coralista: este WhatsApp ou e-mail está no cadastro
                        de{' '}
                        <Link
                            href={verCoralista(existente.id)}
                            className="font-medium underline underline-offset-4"
                        >
                            {existente.nome}
                        </Link>
                        .
                    </p>
                )}
                {i.coralista && (
                    <p className="rounded-lg border p-4 text-sm">
                        Cadastro de coralista criado:{' '}
                        <Link
                            href={verCoralista(i.coralista.id)}
                            className="font-medium underline underline-offset-4"
                        >
                            {i.coralista.nome}
                        </Link>
                        .
                    </p>
                )}

                <Card>
                    <CardContent className="space-y-4">
                        <dl className="grid gap-4 sm:grid-cols-3">
                            <Dado
                                rotulo="WhatsApp"
                                valor={formatarTelefone(i.telefone)}
                            />
                            <Dado rotulo="E-mail" valor={i.email} />
                            <Dado
                                rotulo="Nascimento"
                                valor={formatarData(i.data_nascimento)}
                                detalhe={i.idade}
                            />
                            {i.responsavel_nome && (
                                <Dado
                                    rotulo="Responsável"
                                    valor={i.responsavel_nome}
                                    detalhe={formatarTelefone(
                                        i.responsavel_telefone,
                                    )}
                                />
                            )}
                            <Dado
                                rotulo="Consentimento LGPD"
                                valor={`Registrado em ${i.consentimento_em}`}
                            />
                            {i.analisado_em && (
                                <Dado
                                    rotulo="Última análise"
                                    valor={i.analisado_por ?? '—'}
                                    detalhe={i.analisado_em}
                                />
                            )}
                        </dl>
                        {i.experiencia && (
                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Experiência com canto ou música
                                </p>
                                <p className="whitespace-pre-line">
                                    {i.experiencia}
                                </p>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {podeGerenciar && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Análise</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Formulario
                                {...update.form(i.id)}
                                className="space-y-4"
                                legenda={false}
                            >
                                {({ processing, errors }) => (
                                    <>
                                        {!aprovada && (
                                            <div className="grid max-w-xs gap-2">
                                                <Label htmlFor="situacao">
                                                    Situação
                                                </Label>
                                                <NativeSelect
                                                    id="situacao"
                                                    name="situacao"
                                                    required
                                                    opcoes={situacoes}
                                                    defaultValue={i.situacao}
                                                />
                                                <InputError
                                                    message={errors.situacao}
                                                />
                                            </div>
                                        )}
                                        <div className="grid gap-2">
                                            <Label htmlFor="anotacoes">
                                                Anotações internas
                                            </Label>
                                            <textarea
                                                id="anotacoes"
                                                name="anotacoes"
                                                rows={4}
                                                maxLength={3000}
                                                defaultValue={i.anotacoes ?? ''}
                                                className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                            />
                                            <InputError
                                                message={errors.anotacoes}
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

                {podeGerenciar && (
                    <Button variant="outline" onClick={excluir}>
                        <Trash2 className="text-red-600" /> Excluir inscrição
                    </Button>
                )}
            </div>
        </AppLayout>
    );
}
