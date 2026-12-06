import { Head, Link } from '@inertiajs/react';
import { AlarmClock, CalendarDays, Church, UserX, Users } from 'lucide-react';
import Percentual from '@/components/percentual';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { formatarDataComDia } from '@/lib/formatos';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { show as coralistaShow } from '@/routes/coralistas';
import { index as ensaiosIndex, show as ensaioShow } from '@/routes/ensaios';
import { index as eventosIndex, show as eventoShow } from '@/routes/eventos';
import type { BreadcrumbItem } from '@/types';

type Props =
    | { vazio: true; mensagem: string }
    | {
          vazio: false;
          ensaiosRecentes: number;
          destaqueAtrasos: number;
          proximosEnsaios: {
              id: number;
              data: string;
              hora_inicio: string;
              local: string | null;
          }[];
          proximosEventos: {
              id: number;
              titulo: string;
              data: string;
              hora_inicio: string;
              pendentes: number;
          }[];
          /** Null quando o perfil não vê ausências. */
          ausenciasProximo:
              | {
                    id: number;
                    nome: string;
                    naipe: string;
                    motivo: string | null;
                }[]
              | null;
          presencaNaipes: {
              naipe_id: number;
              naipe: string;
              percentual: number;
              total: number;
          }[];
          atrasos: {
              coralista_id: number;
              nome: string;
              naipe: string | null;
              atrasos: number;
          }[];
      };

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Painel', href: dashboard() }];

function Vazio({ children }: { children: React.ReactNode }) {
    return <p className="text-sm text-muted-foreground">{children}</p>;
}

function Bloco({
    titulo,
    icone: Icone,
    children,
}: {
    titulo: string;
    icone: typeof Users;
    children: React.ReactNode;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <Icone className="size-4 text-muted-foreground" />
                    {titulo}
                </CardTitle>
            </CardHeader>
            <CardContent>{children}</CardContent>
        </Card>
    );
}

export default function Dashboard(props: Props) {
    if (props.vazio) {
        return (
            <AppLayout breadcrumbs={breadcrumbs}>
                <Head title="Painel" />
                <div className="p-4">
                    <Vazio>{props.mensagem}</Vazio>
                </div>
            </AppLayout>
        );
    }

    const {
        ensaiosRecentes,
        destaqueAtrasos,
        proximosEnsaios,
        proximosEventos,
        ausenciasProximo,
        presencaNaipes,
        atrasos,
    } = props;
    const ultimos =
        ensaiosRecentes === 1
            ? 'no último ensaio'
            : `nos últimos ${ensaiosRecentes} ensaios`;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Painel" />

            <div className="grid gap-4 p-4 md:grid-cols-2">
                <Bloco titulo="Próximos ensaios" icone={CalendarDays}>
                    {proximosEnsaios.length === 0 ? (
                        <Vazio>
                            Nenhum ensaio marcado.{' '}
                            <Link
                                href={ensaiosIndex()}
                                className="underline underline-offset-4"
                            >
                                Ver agenda
                            </Link>
                        </Vazio>
                    ) : (
                        <ul className="space-y-2">
                            {proximosEnsaios.map((e) => (
                                <li key={e.id}>
                                    <Link
                                        href={ensaioShow(e.id)}
                                        className="-mx-2 flex justify-between gap-4 rounded-md p-2 hover:bg-muted/50"
                                    >
                                        <span className="font-medium capitalize">
                                            {formatarDataComDia(e.data)}
                                        </span>
                                        <span className="truncate text-sm text-muted-foreground">
                                            {e.hora_inicio}
                                            {e.local && ` · ${e.local}`}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Bloco>

                <Bloco titulo="Próximos eventos" icone={Church}>
                    {proximosEventos.length === 0 ? (
                        <Vazio>
                            Nenhum evento marcado.{' '}
                            <Link
                                href={eventosIndex()}
                                className="underline underline-offset-4"
                            >
                                Ver eventos
                            </Link>
                        </Vazio>
                    ) : (
                        <ul className="space-y-2">
                            {proximosEventos.map((e) => (
                                <li key={e.id}>
                                    <Link
                                        href={eventoShow(e.id)}
                                        className="-mx-2 flex items-center justify-between gap-4 rounded-md p-2 hover:bg-muted/50"
                                    >
                                        <span className="min-w-0">
                                            <span className="block truncate font-medium">
                                                {e.titulo}
                                            </span>
                                            <span className="text-sm text-muted-foreground">
                                                <span className="capitalize">
                                                    {formatarDataComDia(e.data)}
                                                </span>{' '}
                                                · {e.hora_inicio}
                                            </span>
                                        </span>
                                        {e.pendentes > 0 && (
                                            <span className="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-200">
                                                {e.pendentes} a confirmar
                                            </span>
                                        )}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Bloco>

                {ausenciasProximo !== null && (
                    <Bloco
                        titulo="Ausências avisadas no próximo ensaio"
                        icone={UserX}
                    >
                        {ausenciasProximo.length === 0 ? (
                            <Vazio>Ninguém avisou que vai faltar.</Vazio>
                        ) : (
                            <ul className="space-y-1 text-sm">
                                {ausenciasProximo.map((a) => (
                                    <li key={a.id}>
                                        <span className="font-medium">
                                            {a.nome}
                                        </span>{' '}
                                        <span className="text-muted-foreground">
                                            {a.naipe}
                                            {a.motivo && ` · ${a.motivo}`}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Bloco>
                )}

                <Bloco titulo={`Presença ${ultimos}`} icone={Users}>
                    {presencaNaipes.length === 0 ? (
                        <Vazio>Ainda não há chamada registrada.</Vazio>
                    ) : (
                        <ul className="space-y-2">
                            {presencaNaipes.map((n) => (
                                <li
                                    key={n.naipe_id}
                                    className="flex items-center justify-between gap-4"
                                >
                                    <span className="font-medium">
                                        {n.naipe}
                                    </span>
                                    <Percentual valor={n.percentual} />
                                </li>
                            ))}
                        </ul>
                    )}
                </Bloco>

                <Bloco titulo={`Atrasos ${ultimos}`} icone={AlarmClock}>
                    {atrasos.length === 0 ? (
                        <Vazio>
                            {ensaiosRecentes === 0
                                ? 'Ainda não há chamada registrada.'
                                : 'Ninguém chegou atrasado.'}
                        </Vazio>
                    ) : (
                        <ul className="space-y-1">
                            {atrasos.map((a) => {
                                const destaque = a.atrasos >= destaqueAtrasos;

                                return (
                                    <li
                                        key={a.coralista_id}
                                        className={cn(
                                            '-mx-2 flex items-center justify-between gap-4 rounded-md px-2 py-1 text-sm',
                                            destaque &&
                                                'bg-amber-50 text-amber-900 dark:bg-amber-950 dark:text-amber-100',
                                        )}
                                    >
                                        <Link
                                            href={coralistaShow(a.coralista_id)}
                                            className="hover:underline"
                                        >
                                            <span className="font-medium">
                                                {a.nome}
                                            </span>{' '}
                                            <span className="text-muted-foreground">
                                                {a.naipe}
                                            </span>
                                        </Link>
                                        <span
                                            className={cn(
                                                'tabular-nums',
                                                destaque && 'font-semibold',
                                            )}
                                        >
                                            {a.atrasos}{' '}
                                            {a.atrasos === 1
                                                ? 'atraso'
                                                : 'atrasos'}
                                        </span>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </Bloco>
            </div>
        </AppLayout>
    );
}
