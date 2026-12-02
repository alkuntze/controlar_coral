import { Head, Link } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { useState } from 'react';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index as whatsapp } from '@/routes/whatsapp';
import { index, store, update } from '@/routes/whatsapp/grupos';
import type { BreadcrumbItem } from '@/types';

type Grupo = {
    id: number;
    nome: string;
    descricao: string | null;
    link_convite: string;
    ativo: boolean;
};

const LINK_VALIDO = /^https:\/\/chat\.whatsapp\.com\/[A-Za-z0-9]{10,}/;

export default function GrupoForm({ grupo }: { grupo?: Grupo }) {
    const editando = grupo !== undefined;
    const titulo = editando ? `Editar ${grupo.nome}` : 'Novo grupo';
    const [link, setLink] = useState(grupo?.link_convite ?? '');

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'WhatsApp', href: whatsapp() },
        { title: 'Grupos', href: index() },
        { title: editando ? 'Editar' : 'Novo', href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={titulo} />

            <div className="max-w-xl space-y-6 p-4">
                <Heading title={titulo} />

                <Formulario
                    {...(editando ? update.form(grupo.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="nome">Nome</Label>
                                <Input
                                    id="nome"
                                    name="nome"
                                    required
                                    maxLength={80}
                                    placeholder="Ex.: Coral – Geral"
                                    defaultValue={grupo?.nome}
                                />
                                <InputError message={errors.nome} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="descricao">Para quem é</Label>
                                <Input
                                    id="descricao"
                                    name="descricao"
                                    maxLength={255}
                                    placeholder="Ex.: todos os coralistas; só os líderes de naipe"
                                    defaultValue={grupo?.descricao ?? ''}
                                />
                                <InputError message={errors.descricao} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="link_convite">
                                    Link do grupo
                                </Label>
                                <div className="flex gap-2">
                                    <Input
                                        id="link_convite"
                                        name="link_convite"
                                        type="url"
                                        inputMode="url"
                                        required
                                        placeholder="https://chat.whatsapp.com/…"
                                        value={link}
                                        onChange={(e) =>
                                            setLink(e.target.value)
                                        }
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={
                                            !LINK_VALIDO.test(link.trim())
                                        }
                                        onClick={() =>
                                            window.open(
                                                link.trim(),
                                                '_blank',
                                                'noopener',
                                            )
                                        }
                                    >
                                        <ExternalLink /> Testar
                                    </Button>
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    No WhatsApp: abra o grupo › toque no nome do
                                    grupo › <em>Convidar via link</em> ›{' '}
                                    <em>Copiar link</em>.
                                </p>
                                <InputError message={errors.link_convite} />
                            </div>

                            <div className="flex items-center gap-3">
                                <Checkbox
                                    id="ativo"
                                    name="ativo"
                                    value="1"
                                    defaultChecked={grupo?.ativo ?? true}
                                />
                                <Label htmlFor="ativo">
                                    Ativo (aparece na hora de enviar)
                                </Label>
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
