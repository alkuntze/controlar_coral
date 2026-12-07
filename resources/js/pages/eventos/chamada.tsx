import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useChamada } from '@/components/chamada';
import type { CoralistaChamada, StatusPresenca } from '@/components/chamada';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatarDataComDia } from '@/lib/formatos';
import { index, show } from '@/routes/eventos';
import { update } from '@/routes/eventos/chamada';
import type { BreadcrumbItem } from '@/types';

type Props = {
    evento: {
        id: number;
        titulo: string;
        tipo_label: string;
        data: string;
        hora_inicio: string;
        aceita_chamada: boolean;
        tem_escala: boolean;
    };
    naipes: { id: number; nome: string; sigla: string }[];
    coralistas: CoralistaChamada[];
    chamada: Record<number, StatusPresenca>;
    /** coralista_id → ausência avisada ou "não vai" na confirmação. */
    avisos: Record<number, string>;
    podeFazerChamada: boolean;
};

/** Chamada depois do evento: só quem estava na escala conta na frequência dos eventos. */
export default function EventoChamada({
    evento,
    naipes,
    coralistas,
    chamada,
    avisos,
    podeFazerChamada,
}: Props) {
    const { secao, rodape } = useChamada({
        naipes,
        coralistas,
        chamada,
        avisos,
        editavel: podeFazerChamada && evento.aceita_chamada,
        avisoFechada: evento.aceita_chamada
            ? null
            : 'A chamada abre no dia do evento. Ausências avisadas e quem não vai já aparecem marcados abaixo.',
        url: update(evento.id).url,
        metodo: 'put',
        vazio: evento.tem_escala
            ? 'Ninguém da escala neste naipe.'
            : 'Nenhum coralista ativo.',
    });

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Eventos', href: index() },
        { title: evento.titulo, href: show(evento.id) },
        { title: 'Chamada', href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Chamada · ${evento.titulo}`} />

            <div className="max-w-3xl space-y-6 p-4 pb-28">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={`Chamada · ${evento.titulo}`}
                        description={`${evento.tipo_label} · ${formatarDataComDia(evento.data)} às ${evento.hora_inicio}`}
                    />
                    <Button variant="outline" asChild>
                        <Link href={show(evento.id)}>
                            <ArrowLeft /> Voltar ao evento
                        </Link>
                    </Button>
                </div>

                <p className="text-sm text-muted-foreground">
                    {evento.tem_escala
                        ? 'Aparece quem está na escala. Só eles contam na frequência dos eventos.'
                        : 'Este evento não tem escala: aparecem todos os coralistas ativos.'}{' '}
                    Atraso conta como presença.
                </p>

                {secao}
            </div>

            {rodape}
        </AppLayout>
    );
}
