import { Head, Link, router } from '@inertiajs/react';
import { Copy, Mail, MessageCircle, Pencil, Trash2 } from 'lucide-react';
import LinkHistorico from '@/components/link-historico';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { avisarErro, avisarSucesso, confirmar } from '@/lib/alertas';
import { copiarTexto } from '@/lib/whatsapp';
import { destroy, edit, email, index } from '@/routes/avisos';
import { index as whatsapp } from '@/routes/whatsapp';
import type { BreadcrumbItem } from '@/types';

type Props = {
    aviso: {
        id: number;
        titulo: string;
        corpo: string;
        publico: string;
        por: string | null;
        em: string;
        email_enviado_em: string | null;
    };
    /** Quantos recebem o e-mail e quantos são o público todo (ativos). */
    email: { destinatarios: number; publico: number };
    envios: {
        id: number;
        canal: 'email' | 'whatsapp';
        grupo: string | null;
        por: string | null;
        em: string;
    }[];
    podeEditar: boolean;
    podeEnviarEmail: boolean;
    podeEnviarWhatsapp: boolean;
};

export default function AvisoShow({
    aviso,
    email: alcance,
    envios,
    podeEditar,
    podeEnviarEmail,
    podeEnviarWhatsapp,
}: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Avisos', href: index() },
        { title: aviso.titulo, href: '#' },
    ];

    const texto = `📢 *${aviso.titulo}*\n\n${aviso.corpo}`;
    const semEmail = alcance.publico - alcance.destinatarios;

    const enviarEmail = async () => {
        const ok = await confirmar({
            titulo: aviso.email_enviado_em
                ? 'Enviar o e-mail de novo?'
                : `Enviar para ${alcance.destinatarios} coralista(s)?`,
            texto: [
                aviso.email_enviado_em
                    ? `Já foi enviado em ${aviso.email_enviado_em}. Todos recebem outra vez.`
                    : null,
                semEmail > 0
                    ? `${semEmail} coralista(s) do público não têm e-mail ou consentimento e não vão receber: mande também pelo WhatsApp.`
                    : null,
            ]
                .filter(Boolean)
                .join(' '),
            botao: 'Enviar e-mail',
        });

        if (ok) {
            router.post(email(aviso.id).url, {}, { preserveScroll: true });
        }
    };

    const excluir = async () => {
        const ok = await confirmar({
            titulo: `Excluir o aviso “${aviso.titulo}”?`,
            texto: 'Ele sai do histórico de avisos. O que já foi enviado não volta.',
            botao: 'Excluir aviso',
            perigo: true,
        });

        if (ok) {
            router.delete(destroy(aviso.id).url);
        }
    };

    const copiar = () => {
        if (copiarTexto(texto)) {
            avisarSucesso('Texto copiado.');
        } else {
            avisarErro(texto, 'Copie o texto manualmente');
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={aviso.titulo} />

            <div className="max-w-3xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1">
                        <h2 className="text-xl font-semibold tracking-tight">
                            {aviso.titulo}
                        </h2>
                        <p className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            <Badge variant="secondary">
                                Para: {aviso.publico}
                            </Badge>
                            {aviso.em}
                            {aviso.por && ` · ${aviso.por}`}
                        </p>
                    </div>
                    {podeEditar && (
                        <div className="flex gap-2">
                            <LinkHistorico tipo="aviso" id={aviso.id} />
                            <Button variant="outline" asChild>
                                <Link href={edit(aviso.id)}>
                                    <Pencil /> Editar
                                </Link>
                            </Button>
                            <Button variant="ghost" onClick={excluir}>
                                <Trash2 /> Excluir
                            </Button>
                        </div>
                    )}
                </div>

                <div className="rounded-lg border p-4 whitespace-pre-line">
                    {aviso.corpo}
                </div>

                <section className="space-y-3">
                    <h3 className="font-medium">Enviar</h3>
                    <div className="grid gap-3 sm:grid-cols-2">
                        {podeEnviarEmail && (
                            <div className="space-y-2 rounded-lg border p-4">
                                <p className="flex items-center gap-2 font-medium">
                                    <Mail className="size-4" /> Por e-mail
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {alcance.destinatarios} de {alcance.publico}{' '}
                                    coralista(s) ativo(s) têm e-mail e
                                    consentimento.
                                    {aviso.email_enviado_em &&
                                        ` Enviado em ${aviso.email_enviado_em}.`}
                                </p>
                                <Button
                                    variant="outline"
                                    onClick={enviarEmail}
                                    disabled={alcance.destinatarios === 0}
                                >
                                    <Mail />{' '}
                                    {aviso.email_enviado_em
                                        ? 'Enviar de novo'
                                        : 'Enviar e-mail'}
                                </Button>
                            </div>
                        )}
                        <div className="space-y-2 rounded-lg border p-4">
                            <p className="flex items-center gap-2 font-medium">
                                <MessageCircle className="size-4" /> Pelo
                                WhatsApp
                            </p>
                            <p className="text-sm text-muted-foreground">
                                Chega a todos, inclusive a quem não tem e-mail.
                            </p>
                            {podeEnviarWhatsapp ? (
                                <Button
                                    asChild
                                    className="bg-green-600 text-white hover:bg-green-700"
                                >
                                    <Link
                                        href={whatsapp({
                                            query: {
                                                texto,
                                                ref: `aviso:${aviso.id}`,
                                            },
                                        })}
                                    >
                                        <MessageCircle /> Enviar no WhatsApp
                                    </Link>
                                </Button>
                            ) : (
                                <Button variant="outline" onClick={copiar}>
                                    <Copy /> Copiar o texto
                                </Button>
                            )}
                        </div>
                    </div>
                </section>

                {envios.length > 0 && (
                    <section className="space-y-3">
                        <h3 className="font-medium">Histórico de envios</h3>
                        <ul className="divide-y rounded-lg border text-sm">
                            {envios.map((e) => (
                                <li
                                    key={e.id}
                                    className="flex items-center gap-2 p-3"
                                >
                                    {e.canal === 'email' ? (
                                        <Mail className="size-4 text-muted-foreground" />
                                    ) : (
                                        <MessageCircle className="size-4 text-muted-foreground" />
                                    )}
                                    <span>
                                        {e.canal === 'email'
                                            ? 'E-mail'
                                            : `WhatsApp${e.grupo ? ` · ${e.grupo}` : ''}`}
                                    </span>
                                    <span className="ml-auto text-muted-foreground">
                                        {e.em}
                                        {e.por && ` · ${e.por}`}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
