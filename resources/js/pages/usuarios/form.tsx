import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/usuarios';
import type { BreadcrumbItem } from '@/types';

type Usuario = {
    id: number;
    name: string;
    email: string;
    perfil: string;
    naipe_id: number | null;
    coralista_id: number | null;
    ativo: boolean;
    master: boolean;
};

type Props = {
    usuario?: Usuario;
    perfis: Opcao[];
    naipes: { id: number; nome: string }[];
    coralistas: { id: number; nome: string }[];
};

export default function UsuarioForm({
    usuario,
    perfis,
    naipes,
    coralistas,
}: Props) {
    const editando = usuario !== undefined;
    const titulo = editando ? `Editar ${usuario.name}` : 'Novo usuário';
    const [perfil, setPerfil] = useState(usuario?.perfil ?? 'regente');
    const master = usuario?.master ?? false;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Usuários', href: index() },
        { title: titulo, href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={titulo} />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title={titulo}
                    description={
                        master
                            ? 'Administrador master: o perfil e a situação não podem ser alterados.'
                            : undefined
                    }
                />

                <Form
                    {...(editando ? update.form(usuario.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Nome</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={usuario?.name}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">E-mail</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={usuario?.email}
                                    required
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="perfil">Perfil</Label>
                                <NativeSelect
                                    id="perfil"
                                    name="perfil"
                                    opcoes={perfis}
                                    value={perfil}
                                    onChange={(e) => setPerfil(e.target.value)}
                                    disabled={master}
                                />
                                {master && (
                                    <input
                                        type="hidden"
                                        name="perfil"
                                        value="admin"
                                    />
                                )}
                                <InputError message={errors.perfil} />
                            </div>

                            {perfil === 'chefe_naipe' && (
                                <div className="grid gap-2">
                                    <Label htmlFor="naipe_id">Naipe</Label>
                                    <NativeSelect
                                        id="naipe_id"
                                        name="naipe_id"
                                        vazio="Selecione"
                                        opcoes={naipes.map((n) => ({
                                            value: n.id,
                                            label: n.nome,
                                        }))}
                                        defaultValue={usuario?.naipe_id ?? ''}
                                    />
                                    <InputError message={errors.naipe_id} />
                                </div>
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="coralista_id">
                                    Também é coralista?
                                </Label>
                                <NativeSelect
                                    id="coralista_id"
                                    name="coralista_id"
                                    vazio="Não"
                                    opcoes={coralistas.map((c) => ({
                                        value: c.id,
                                        label: c.nome,
                                    }))}
                                    defaultValue={usuario?.coralista_id ?? ''}
                                />
                                <InputError message={errors.coralista_id} />
                            </div>

                            <div className="flex items-center gap-3">
                                <Checkbox
                                    id="ativo"
                                    name="ativo"
                                    value="1"
                                    defaultChecked={usuario?.ativo ?? true}
                                    disabled={master}
                                />
                                {master && (
                                    <input
                                        type="hidden"
                                        name="ativo"
                                        value="1"
                                    />
                                )}
                                <Label htmlFor="ativo">
                                    Ativo (pode entrar no sistema)
                                </Label>
                                <InputError message={errors.ativo} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    {editando
                                        ? 'Nova senha (deixe em branco para manter)'
                                        : 'Senha'}
                                </Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    autoComplete="new-password"
                                    required={!editando}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirmar senha
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required={!editando}
                                />
                            </div>

                            <div className="flex gap-3">
                                <Button disabled={processing}>Salvar</Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </AppLayout>
    );
}
