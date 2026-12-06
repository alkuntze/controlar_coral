import { Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Mic, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { show as verCoralista } from '@/routes/coralistas';
import { solistas as rotaSolistas } from '@/routes/obras';

export type Solista = {
    coralista_id: number;
    nome: string;
    voz: string;
    observacao: string | null;
    ainda_solista: boolean;
};

export type Candidato = { coralista_id: number; nome: string; voz: string };

/** Solistas da obra. Quem edita monta a lista aqui mesmo; cada mudança é salva na hora (como o setlist). */
export default function SolistasObra({
    obraId,
    solistas: iniciais,
    candidatos,
    podeEditar,
}: {
    obraId: number;
    solistas: Solista[];
    candidatos: Candidato[];
    podeEditar: boolean;
}) {
    const [itens, setItens] = useState(iniciais);

    if (!podeEditar && itens.length === 0) {
        return null;
    }

    const salvar = (novos: Solista[]) => {
        setItens(novos);
        router.put(
            rotaSolistas(obraId).url,
            {
                itens: novos.map((s) => ({
                    coralista_id: s.coralista_id,
                    observacao: s.observacao,
                })),
            },
            {
                preserveScroll: true,
                preserveState: true,
                onError: () => setItens(iniciais),
            },
        );
    };

    const mover = (de: number, para: number) => {
        const novos = [...itens];
        const [item] = novos.splice(de, 1);
        novos.splice(para, 0, item);
        salvar(novos);
    };

    const mudarObservacao = (i: number, valor: string) => {
        const observacao = valor.trim() || null;

        if (observacao !== itens[i].observacao) {
            salvar(itens.map((s, j) => (j === i ? { ...s, observacao } : s)));
        }
    };

    const disponiveis = candidatos.filter(
        (c) => !itens.some((s) => s.coralista_id === c.coralista_id),
    );

    return (
        <section className="space-y-3">
            <h3 className="flex items-center gap-2 font-medium">
                <Mic className="size-4 text-muted-foreground" />
                Solistas
            </h3>

            {itens.length === 0 ? (
                <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                    Nenhum solista nesta obra.
                </p>
            ) : (
                <ol className="divide-y rounded-lg border">
                    {itens.map((s, i) => (
                        <li
                            key={s.coralista_id}
                            className="flex items-start gap-3 p-3"
                        >
                            <div className="min-w-0 flex-1 space-y-1">
                                <p>
                                    <Link
                                        href={verCoralista(s.coralista_id)}
                                        className="font-medium hover:underline"
                                    >
                                        {s.nome}
                                    </Link>
                                    <span className="ml-2 text-xs text-muted-foreground">
                                        {s.voz}
                                    </span>
                                    {!s.ainda_solista && (
                                        <span className="ml-2 text-xs text-amber-700 dark:text-amber-300">
                                            (não é mais solista)
                                        </span>
                                    )}
                                </p>
                                {podeEditar ? (
                                    <Input
                                        key={s.observacao ?? ''}
                                        aria-label={`Observação de ${s.nome}`}
                                        placeholder="Observação (ex.: estrofe 2, 1º solo)"
                                        defaultValue={s.observacao ?? ''}
                                        maxLength={120}
                                        onBlur={(e) =>
                                            mudarObservacao(i, e.target.value)
                                        }
                                        className="h-8 text-sm"
                                    />
                                ) : (
                                    s.observacao && (
                                        <p className="text-sm text-muted-foreground italic">
                                            {s.observacao}
                                        </p>
                                    )
                                )}
                            </div>
                            {podeEditar && (
                                <div className="flex shrink-0 items-center">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Subir"
                                        disabled={i === 0}
                                        onClick={() => mover(i, i - 1)}
                                    >
                                        <ArrowUp />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Descer"
                                        disabled={i === itens.length - 1}
                                        onClick={() => mover(i, i + 1)}
                                    >
                                        <ArrowDown />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Tirar ${s.nome} dos solistas`}
                                        onClick={() =>
                                            salvar(
                                                itens.filter((_, j) => j !== i),
                                            )
                                        }
                                    >
                                        <X />
                                    </Button>
                                </div>
                            )}
                        </li>
                    ))}
                </ol>
            )}

            {podeEditar &&
                (candidatos.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Nenhum coralista marcado como solista. Marque “Solista”
                        no cadastro do coralista.
                    </p>
                ) : (
                    disponiveis.length > 0 && (
                        <NativeSelect
                            aria-label="Incluir solista"
                            vazio="Incluir solista…"
                            value=""
                            opcoes={disponiveis.map((c) => ({
                                value: c.coralista_id,
                                label: `${c.nome} (${c.voz})`,
                            }))}
                            onChange={(e) => {
                                const c = disponiveis.find(
                                    (d) =>
                                        d.coralista_id ===
                                        Number(e.target.value),
                                );

                                if (c) {
                                    salvar([
                                        ...itens,
                                        {
                                            ...c,
                                            observacao: null,
                                            ainda_solista: true,
                                        },
                                    ]);
                                }
                            }}
                        />
                    )
                ))}
        </section>
    );
}
