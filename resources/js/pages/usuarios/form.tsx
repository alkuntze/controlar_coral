import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import AcessosUsuario from '@/components/acessos-usuario';
import type { Acessos } from '@/components/acessos-usuario';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import LinkHistorico from '@/components/link-historico';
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
    perfil_id: number;
    coralista_id: number | null;
    ativo: boolean;
    master: boolean;
    /** Nome, e-mail e senha só se mudam aqui se a conta é só deste coral. */
    editaConta: boolean;
};

type Props = {
    usuario?: Usuario;
    perfis: (Opcao & { so_proprio_naipe: boolean })[];
    coralistas: { id: number; nome: string }[];
    /** Só para o administrador geral, ao editar. */
    acessos?: Acessos | null;
};

export default function UsuarioForm({
    usuario,
    perfis,
    coralistas,
    acessos,
}: Props) {
    const editando = usuario !== undefined;
    const titulo = editando ? `Editar ${usuario.name}` : 'Novo usuário';
    const [perfilId, setPerfilId] = useState(String(usuario?.perfil_id ?? ''));
    const restrito =
        perfis.find((p) => String(p.value) === perfilId)?.so_proprio_naipe ??
        false;
    const editaConta = usuario?.editaConta ?? true;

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
                        editando
                            ? 'Perfil, coralista e situação valem só neste coral.'
                            : 'Se o e-mail já tem conta (de outro coral), a pessoa entra neste coral com a mesma senha: nome e senha podem ficar em branco.'
                    }
                />

                {editando && (
                    <div>
                        <LinkHistorico tipo="user" id={usuario.id} />
                    </div>
                )}

                <Formulario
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
                                    required={editando && editaConta}
                                    disabled={!editaConta}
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
                                    disabled={!editaConta}
                                />
                                <InputError message={errors.email} />
                            </div>

                            {!editaConta && (
                                <p className="-mt-3 text-sm text-muted-foreground">
                                    Esta conta também é usada em outro coral:
                                    nome, e-mail e senha só a própria pessoa
                                    muda, em Configurações.
                                </p>
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="perfil_id">Perfil</Label>
                                <NativeSelect
                                    id="perfil_id"
                                    name="perfil_id"
                                    required
                                    vazio="Escolha o perfil"
                                    opcoes={perfis}
                                    value={perfilId}
                                    onChange={(e) =>
                                        setPerfilId(e.target.value)
                                    }
                                />
                                <InputError message={errors.perfil_id} />
                            </div>

                            {restrito && (
                                <p className="-mt-3 text-sm text-muted-foreground">
                                    Este perfil vale só para o naipe que o
                                    coralista ligado abaixo lidera (tela
                                    Naipes).
                                </p>
                            )}

                            <div className="grid gap-2">
                                <Label
                                    htmlFor="coralista_id"
                                    data-obrigatorio={restrito || undefined}
                                >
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
                                />
                                <Label htmlFor="ativo">
                                    Ativo (pode entrar neste coral)
                                </Label>
                                <InputError message={errors.ativo} />
                            </div>

                            {editaConta && (
                                <>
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
                                            required={false}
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
                                            required={false}
                                        />
                                        <InputError
                                            message={
                                                errors.password_confirmation
                                            }
                                        />
                                    </div>
                                </>
                            )}

                            <div className="flex gap-3">
                                <Button disabled={processing}>Salvar</Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Formulario>

                {editando && acessos && (
                    <AcessosUsuario acessos={acessos} userId={usuario.id} />
                )}
            </div>
        </AppLayout>
    );
}
