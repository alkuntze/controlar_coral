import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { FiltroNaipe } from '@/components/chamada';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import AppLayout from '@/layouts/app-layout';
import { avisarErro, confirmar } from '@/lib/alertas';
import { formatarDataComDia } from '@/lib/formatos';
import { index, show } from '@/routes/eventos';
import { update } from '@/routes/eventos/escala';
import type { BreadcrumbItem } from '@/types';

type Props = {
    evento: { id: number; titulo: string; data: string; hora_inicio: string };
    naipes: { id: number; nome: string; sigla: string }[];
    coralistas: {
        id: number;
        nome: string;
        naipe_id: number;
        subnaipe: string | null;
        ativo: boolean;
    }[];
    escalados: number[];
    /** Coralista → motivo da ausência avisada que cobre a data do evento. */
    ausencias: Record<number, string>;
};

export default function EscalaEvento({
    evento,
    naipes,
    coralistas,
    escalados,
    ausencias,
}: Props) {
    const [marcados, setMarcados] = useState(() => new Set(escalados));
    const [salvando, setSalvando] = useState(false);
    const [naipeFiltro, setNaipeFiltro] = useState<number | null>(null);
    const naipesComCoralistas = naipes.filter((n) =>
        coralistas.some((c) => c.naipe_id === n.id),
    );

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Eventos', href: index() },
        { title: evento.titulo, href: show(evento.id) },
        { title: 'Escala', href: '#' },
    ];

    const alternar = (id: number, marcar: boolean) =>
        setMarcados((atual) => {
            const novo = new Set(atual);

            if (marcar) {
                novo.add(id);
            } else {
                novo.delete(id);
            }

            return novo;
        });

    /** Marca ou desmarca o naipe inteiro (quem tem ausência avisada fica de fora ao marcar). */
    const alternarNaipe = (ids: number[], marcar: boolean) =>
        setMarcados((atual) => {
            const novo = new Set(atual);
            ids.forEach((id) =>
                marcar ? !ausencias[id] && novo.add(id) : novo.delete(id),
            );

            return novo;
        });

    const salvar = async () => {
        const saem = escalados.filter((id) => !marcados.has(id)).length;

        if (saem > 0) {
            const ok = await confirmar({
                titulo: `Tirar ${saem} coralista(s) da escala?`,
                texto: 'Quem sai perde a confirmação lançada e o lugar no mapa do palco.',
                botao: 'Salvar escala',
                botaoVoltar: 'Revisar',
            });

            if (!ok) {
                return;
            }
        }

        router.put(
            update(evento.id).url,
            { coralistas: [...marcados] },
            {
                onStart: () => setSalvando(true),
                onFinish: () => setSalvando(false),
                onError: (erros) =>
                    avisarErro(Object.values(erros)[0] ?? 'Revise a escala.'),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Escala – ${evento.titulo}`} />

            <div className="max-w-3xl space-y-6 p-4 pb-24">
                <Heading
                    title="Quem canta neste evento"
                    description={`${evento.titulo} · ${formatarDataComDia(evento.data)} às ${evento.hora_inicio}. Quem entra fica “a confirmar”.`}
                />

                {naipesComCoralistas.length > 1 && (
                    <div className="flex flex-wrap gap-2">
                        <FiltroNaipe
                            ativo={naipeFiltro === null}
                            onClick={() => setNaipeFiltro(null)}
                        >
                            Todos
                        </FiltroNaipe>
                        {naipesComCoralistas.map((n) => (
                            <FiltroNaipe
                                key={n.id}
                                ativo={naipeFiltro === n.id}
                                onClick={() => setNaipeFiltro(n.id)}
                            >
                                {n.nome}
                            </FiltroNaipe>
                        ))}
                    </div>
                )}

                {naipes.map((n) => {
                    const lista = coralistas.filter((c) => c.naipe_id === n.id);

                    if (
                        lista.length === 0 ||
                        (naipeFiltro !== null && naipeFiltro !== n.id)
                    ) {
                        return null;
                    }

                    const disponiveis = lista.filter(
                        (c) => c.ativo && !ausencias[c.id],
                    );
                    const marcadosNoNaipe = lista.filter((c) =>
                        marcados.has(c.id),
                    ).length;
                    const todos =
                        disponiveis.length > 0 &&
                        disponiveis.every((c) => marcados.has(c.id));

                    return (
                        <section key={n.id} className="rounded-lg border">
                            <div className="flex items-center justify-between gap-3 border-b bg-muted/40 px-3 py-2">
                                <p className="font-medium">
                                    {n.nome}{' '}
                                    <span className="text-sm font-normal text-muted-foreground">
                                        {marcadosNoNaipe} de {lista.length}
                                    </span>
                                </p>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    onClick={() =>
                                        alternarNaipe(
                                            lista
                                                .filter((c) => c.ativo)
                                                .map((c) => c.id),
                                            !todos,
                                        )
                                    }
                                >
                                    {todos ? 'Desmarcar todos' : 'Marcar todos'}
                                </Button>
                            </div>
                            <ul className="grid sm:grid-cols-2">
                                {lista.map((c) => (
                                    <li key={c.id}>
                                        <label
                                            htmlFor={`c-${c.id}`}
                                            className="flex cursor-pointer items-start gap-3 px-3 py-2.5 hover:bg-muted/50"
                                        >
                                            <Checkbox
                                                id={`c-${c.id}`}
                                                checked={marcados.has(c.id)}
                                                disabled={
                                                    !c.ativo &&
                                                    !marcados.has(c.id)
                                                }
                                                onCheckedChange={(v) =>
                                                    alternar(c.id, v === true)
                                                }
                                                className="mt-0.5"
                                            />
                                            <span className="min-w-0 text-sm">
                                                {c.nome}
                                                {c.subnaipe && (
                                                    <span className="ml-1 text-xs text-muted-foreground">
                                                        {c.subnaipe}
                                                    </span>
                                                )}
                                                {ausencias[c.id] && (
                                                    <span className="block text-xs text-amber-700 dark:text-amber-300">
                                                        Ausência avisada:{' '}
                                                        {ausencias[c.id]}
                                                    </span>
                                                )}
                                                {!c.ativo && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        Não está ativo
                                                    </span>
                                                )}
                                            </span>
                                        </label>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    );
                })}

                {coralistas.length === 0 && (
                    <p className="rounded-lg border border-dashed p-8 text-center text-muted-foreground">
                        Nenhum coralista ativo cadastrado.
                    </p>
                )}
            </div>

            {/* Barra fixa: no celular a lista é longa e o botão fica sempre à mão. */}
            <div className="sticky bottom-0 border-t bg-background/95 p-4 backdrop-blur">
                <div className="flex max-w-3xl items-center justify-between gap-3">
                    <p className="text-sm text-muted-foreground">
                        {marcados.size} coralista(s) na escala
                    </p>
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={show(evento.id)}>Cancelar</Link>
                        </Button>
                        <Button onClick={salvar} disabled={salvando}>
                            Salvar escala
                        </Button>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
