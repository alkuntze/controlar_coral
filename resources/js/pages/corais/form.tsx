import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import LinkHistorico from '@/components/link-historico';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/corais';
import type { BreadcrumbItem } from '@/types';

type Coral = {
    id: number;
    nome: string;
    /** Final do endereço público de inscrição. */
    slug: string;
    igreja: string | null;
    cidade: string | null;
    ativo: boolean;
};

export default function CoralForm({
    coral,
    inicioDoLink,
}: {
    coral?: Coral;
    inicioDoLink?: string;
}) {
    const editando = coral !== undefined;
    const [slug, setSlug] = useState(coral?.slug ?? '');
    const titulo = editando ? `Editar ${coral.nome}` : 'Novo coral';

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Corais', href: index() },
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
                            ? undefined
                            : 'O coral nasce com os naipes S, C, T e B (com subnaipes), as ocasiões litúrgicas e os perfis Administrador, Regente, Diretor, Secretária, Chefe de naipe e Pastor.'
                    }
                />

                {editando && (
                    <div>
                        <LinkHistorico tipo="coral" id={coral.id} />
                    </div>
                )}

                <Formulario
                    {...(editando ? update.form(coral.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="nome">Nome do coral</Label>
                                <Input
                                    id="nome"
                                    name="nome"
                                    required
                                    maxLength={255}
                                    defaultValue={coral?.nome}
                                />
                                <InputError message={errors.nome} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="igreja">Igreja</Label>
                                <Input
                                    id="igreja"
                                    name="igreja"
                                    maxLength={255}
                                    defaultValue={coral?.igreja ?? ''}
                                />
                                <InputError message={errors.igreja} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="cidade">Cidade</Label>
                                <Input
                                    id="cidade"
                                    name="cidade"
                                    maxLength={255}
                                    defaultValue={coral?.cidade ?? ''}
                                />
                                <InputError message={errors.cidade} />
                            </div>

                            {editando && (
                                <div className="grid gap-2">
                                    <Label htmlFor="slug">
                                        Endereço da inscrição
                                    </Label>
                                    <Input
                                        id="slug"
                                        name="slug"
                                        required
                                        maxLength={60}
                                        autoCapitalize="none"
                                        spellCheck={false}
                                        value={slug}
                                        onChange={(e) =>
                                            setSlug(
                                                e.target.value.toLowerCase(),
                                            )
                                        }
                                    />
                                    <p className="text-sm break-all text-muted-foreground">
                                        {inicioDoLink}
                                        {slug}
                                    </p>
                                    {slug !== coral.slug && (
                                        <p className="text-sm text-amber-700 dark:text-amber-400">
                                            Ao trocar, o endereço antigo para de
                                            funcionar. Links e QR Codes já
                                            divulgados ou impressos deixam de
                                            abrir.
                                        </p>
                                    )}
                                    <InputError message={errors.slug} />
                                </div>
                            )}

                            {editando ? (
                                <div className="flex items-start gap-3">
                                    <Checkbox
                                        id="ativo"
                                        name="ativo"
                                        value="1"
                                        defaultChecked={coral.ativo}
                                    />
                                    <div className="grid gap-1">
                                        <Label htmlFor="ativo">Ativo</Label>
                                        <p className="text-sm text-muted-foreground">
                                            Coral desativado: ninguém entra, só
                                            o administrador geral. Os dados
                                            continuam guardados.
                                        </p>
                                    </div>
                                </div>
                            ) : (
                                <fieldset className="space-y-4 rounded-lg border p-4">
                                    <legend className="px-1 text-sm font-medium">
                                        Primeiro administrador do coral
                                    </legend>
                                    <p className="text-sm text-muted-foreground">
                                        Se o e-mail já tem conta, a pessoa só
                                        ganha acesso a este coral, com a mesma
                                        senha. Se não tem, informe nome e senha.
                                    </p>

                                    <div className="grid gap-2">
                                        <Label htmlFor="admin_email">
                                            E-mail
                                        </Label>
                                        <Input
                                            id="admin_email"
                                            name="admin_email"
                                            type="email"
                                            required
                                        />
                                        <InputError
                                            message={errors.admin_email}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="admin_nome">Nome</Label>
                                        <Input
                                            id="admin_nome"
                                            name="admin_nome"
                                        />
                                        <InputError
                                            message={errors.admin_nome}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="admin_password">
                                            Senha
                                        </Label>
                                        <PasswordInput
                                            id="admin_password"
                                            name="admin_password"
                                            autoComplete="new-password"
                                        />
                                        <InputError
                                            message={errors.admin_password}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="admin_password_confirmation">
                                            Confirmar senha
                                        </Label>
                                        <PasswordInput
                                            id="admin_password_confirmation"
                                            name="admin_password_confirmation"
                                            autoComplete="new-password"
                                        />
                                    </div>
                                </fieldset>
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
            </div>
        </AppLayout>
    );
}
