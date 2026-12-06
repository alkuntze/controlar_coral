import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import LinkHistorico from '@/components/link-historico';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/perfis';
import type { BreadcrumbItem } from '@/types';

type Modulo = {
    modulo: string;
    rotulo: string;
    acoes: { chave: string; rotulo: string }[];
};

type Perfil = {
    id: number;
    nome: string;
    descricao: string | null;
    permissoes: string[];
    so_proprio_naipe: boolean;
    usuarios: number;
};

export default function PerfilForm({
    perfil,
    modulos,
}: {
    perfil?: Perfil;
    modulos: Modulo[];
}) {
    const editando = perfil !== undefined;
    const titulo = editando ? `Editar ${perfil.nome}` : 'Novo perfil';
    const [marcadas, setMarcadas] = useState(
        () => new Set(perfil?.permissoes ?? []),
    );

    const alternar = (chaves: string[], ligar: boolean) =>
        setMarcadas((atual) => {
            const novo = new Set(atual);
            chaves.forEach((c) => (ligar ? novo.add(c) : novo.delete(c)));

            return novo;
        });

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Perfis de acesso', href: index() },
        { title: titulo, href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={titulo} />

            <div className="max-w-4xl space-y-6 p-4">
                <Heading
                    title={titulo}
                    description={
                        editando && perfil.usuarios > 0
                            ? `${perfil.usuarios} usuário(s) com este perfil. A mudança vale para todos na hora.`
                            : 'Marque o que quem tiver este perfil pode ver e fazer neste coral.'
                    }
                />

                {editando && (
                    <div>
                        <LinkHistorico tipo="perfil" id={perfil.id} />
                    </div>
                )}

                <Formulario
                    {...(editando ? update.form(perfil.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid max-w-xl gap-2">
                                <Label htmlFor="nome">Nome</Label>
                                <Input
                                    id="nome"
                                    name="nome"
                                    required
                                    maxLength={60}
                                    placeholder="Ex.: Pastor, Diretor, Tesoureiro"
                                    defaultValue={perfil?.nome}
                                />
                                <InputError message={errors.nome} />
                            </div>

                            <div className="grid max-w-xl gap-2">
                                <Label htmlFor="descricao">Descrição</Label>
                                <Input
                                    id="descricao"
                                    name="descricao"
                                    maxLength={255}
                                    defaultValue={perfil?.descricao ?? ''}
                                />
                                <InputError message={errors.descricao} />
                            </div>

                            <div className="flex items-start gap-3">
                                <Checkbox
                                    id="so_proprio_naipe"
                                    name="so_proprio_naipe"
                                    value="1"
                                    defaultChecked={
                                        perfil?.so_proprio_naipe ?? false
                                    }
                                />
                                <div className="grid gap-1">
                                    <Label htmlFor="so_proprio_naipe">
                                        Só o próprio naipe
                                    </Label>
                                    <p className="text-sm text-muted-foreground">
                                        A pessoa vê e age só no naipe que o
                                        coralista ligado a ela lidera (como o
                                        chefe de naipe). Sem liderar um naipe,
                                        não vê nada.
                                    </p>
                                </div>
                            </div>

                            <div data-campo="permissoes" className="space-y-3">
                                <Label data-obrigatorio>Permissões</Label>
                                <InputError message={errors.permissoes} />
                                <div className="grid gap-4 sm:grid-cols-2">
                                    {modulos.map((m) => {
                                        const chaves = m.acoes.map(
                                            (a) => a.chave,
                                        );
                                        const todas = chaves.every((c) =>
                                            marcadas.has(c),
                                        );
                                        const algumas =
                                            !todas &&
                                            chaves.some((c) => marcadas.has(c));

                                        return (
                                            <fieldset
                                                key={m.modulo}
                                                className="space-y-2 rounded-lg border p-3"
                                            >
                                                <legend className="sr-only">
                                                    {m.rotulo}
                                                </legend>
                                                <div className="flex items-center gap-2 border-b pb-2">
                                                    <Checkbox
                                                        id={`modulo-${m.modulo}`}
                                                        checked={
                                                            todas
                                                                ? true
                                                                : algumas
                                                                  ? 'indeterminate'
                                                                  : false
                                                        }
                                                        onCheckedChange={(v) =>
                                                            alternar(
                                                                chaves,
                                                                v === true,
                                                            )
                                                        }
                                                    />
                                                    <Label
                                                        htmlFor={`modulo-${m.modulo}`}
                                                        className="font-semibold"
                                                    >
                                                        {m.rotulo}
                                                    </Label>
                                                </div>
                                                {m.acoes.map((a) => (
                                                    <div
                                                        key={a.chave}
                                                        className="flex items-center gap-2 pl-1"
                                                    >
                                                        <Checkbox
                                                            id={a.chave}
                                                            name="permissoes[]"
                                                            value={a.chave}
                                                            checked={marcadas.has(
                                                                a.chave,
                                                            )}
                                                            onCheckedChange={(
                                                                v,
                                                            ) =>
                                                                alternar(
                                                                    [a.chave],
                                                                    v === true,
                                                                )
                                                            }
                                                        />
                                                        <Label
                                                            htmlFor={a.chave}
                                                            className="font-normal"
                                                        >
                                                            {a.rotulo}
                                                        </Label>
                                                    </div>
                                                ))}
                                            </fieldset>
                                        );
                                    })}
                                </div>
                            </div>

                            <div className="flex gap-3">
                                <Button disabled={processing}>Salvar</Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Formulario>
            </div>
        </AppLayout>
    );
}
