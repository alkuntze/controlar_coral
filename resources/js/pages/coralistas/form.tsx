import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import DataInput from '@/components/data-input';
import Formulario from '@/components/formulario';
import FotoInput from '@/components/foto-input';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import TelefoneInput from '@/components/telefone-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { formatarIdade } from '@/lib/idade';
import { index, show, store, update } from '@/routes/coralistas';
import type { BreadcrumbItem } from '@/types';

type Naipe = {
    id: number;
    nome: string;
    sigla: string;
    subnaipes: { id: number; nome: string }[];
};

type Coralista = {
    id: number;
    nome: string;
    email: string | null;
    telefone: string | null;
    data_nascimento: string | null;
    data_entrada: string;
    naipe_id: number;
    subnaipe_id: number | null;
    situacao: string;
    observacoes: string | null;
    consentimento: boolean;
    solista: boolean;
    foto_url: string | null;
};

type Props = {
    coralista?: Coralista;
    naipes: Naipe[];
    situacoes: Opcao[];
};

const hoje = () => new Date().toISOString().slice(0, 10);

export default function CoralistaForm({ coralista, naipes, situacoes }: Props) {
    const editando = coralista !== undefined;
    const titulo = editando ? `Editar ${coralista.nome}` : 'Novo coralista';
    const [naipeId, setNaipeId] = useState<string>(
        String(coralista?.naipe_id ?? naipes[0]?.id ?? ''),
    );
    const [nascimento, setNascimento] = useState<string | null>(
        coralista?.data_nascimento ?? null,
    );
    const idade = formatarIdade(nascimento);
    const subnaipes =
        naipes.find((n) => String(n.id) === naipeId)?.subnaipes ?? [];

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Coralistas', href: index() },
        ...(editando
            ? [{ title: coralista.nome, href: show(coralista.id) }]
            : []),
        { title: editando ? 'Editar' : 'Novo', href: '#' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={titulo} />

            <div className="max-w-2xl space-y-6 p-4">
                <Heading title={titulo} />

                <Formulario
                    {...(editando ? update.form(coralista.id) : store.form())}
                    encType="multipart/form-data"
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="nome">Nome</Label>
                                <Input
                                    id="nome"
                                    name="nome"
                                    defaultValue={coralista?.nome}
                                    required
                                />
                                <InputError message={errors.nome} />
                            </div>

                            <div className="grid gap-6 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="telefone">WhatsApp</Label>
                                    <TelefoneInput
                                        id="telefone"
                                        name="telefone"
                                        defaultValue={coralista?.telefone}
                                    />
                                    <InputError message={errors.telefone} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="email">E-mail</Label>
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        defaultValue={coralista?.email ?? ''}
                                    />
                                    <InputError message={errors.email} />
                                </div>
                            </div>

                            <div className="grid gap-6 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="data_nascimento">
                                        Data de nascimento
                                    </Label>
                                    <DataInput
                                        id="data_nascimento"
                                        name="data_nascimento"
                                        defaultValue={
                                            coralista?.data_nascimento
                                        }
                                        onDataChange={setNascimento}
                                    />
                                    {idade && (
                                        <p className="text-sm text-muted-foreground">
                                            {idade}
                                        </p>
                                    )}
                                    <InputError
                                        message={errors.data_nascimento}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="data_entrada">
                                        Entrada no coral
                                    </Label>
                                    <DataInput
                                        id="data_entrada"
                                        name="data_entrada"
                                        required
                                        defaultValue={
                                            coralista?.data_entrada ?? hoje()
                                        }
                                    />
                                    <InputError message={errors.data_entrada} />
                                </div>
                            </div>

                            <div className="grid gap-6 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="naipe_id">Naipe</Label>
                                    <NativeSelect
                                        id="naipe_id"
                                        name="naipe_id"
                                        required
                                        opcoes={naipes.map((n) => ({
                                            value: n.id,
                                            label: n.nome,
                                        }))}
                                        value={naipeId}
                                        onChange={(e) =>
                                            setNaipeId(e.target.value)
                                        }
                                    />
                                    <InputError message={errors.naipe_id} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="subnaipe_id">
                                        Subnaipe
                                    </Label>
                                    <NativeSelect
                                        key={naipeId}
                                        id="subnaipe_id"
                                        name="subnaipe_id"
                                        vazio="Nenhum"
                                        opcoes={subnaipes.map((s) => ({
                                            value: s.id,
                                            label: s.nome,
                                        }))}
                                        defaultValue={
                                            String(coralista?.naipe_id) ===
                                            naipeId
                                                ? (coralista?.subnaipe_id ?? '')
                                                : ''
                                        }
                                    />
                                    <InputError message={errors.subnaipe_id} />
                                </div>
                            </div>
                            {editando && (
                                <p className="-mt-4 text-sm text-muted-foreground">
                                    Trocar o naipe ou o subnaipe registra a
                                    mudança no histórico com a data de hoje.
                                </p>
                            )}

                            {!editando && (
                                <div className="grid gap-2">
                                    <Label htmlFor="situacao">Situação</Label>
                                    <NativeSelect
                                        id="situacao"
                                        name="situacao"
                                        required
                                        opcoes={situacoes}
                                        defaultValue="ativo"
                                    />
                                    <InputError message={errors.situacao} />
                                </div>
                            )}

                            <div className="grid gap-2">
                                <Label>Foto</Label>
                                <FotoInput
                                    name="foto"
                                    atualUrl={coralista?.foto_url}
                                    alt={coralista?.nome ?? 'Foto do coralista'}
                                />
                                {coralista?.foto_url && (
                                    <div className="flex items-center gap-2">
                                        <Checkbox
                                            id="remover_foto"
                                            name="remover_foto"
                                            value="1"
                                        />
                                        <Label htmlFor="remover_foto">
                                            Remover a foto atual
                                        </Label>
                                    </div>
                                )}
                                <InputError message={errors.foto} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="observacoes">Observações</Label>
                                <textarea
                                    id="observacoes"
                                    name="observacoes"
                                    rows={3}
                                    defaultValue={coralista?.observacoes ?? ''}
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                />
                                <InputError message={errors.observacoes} />
                            </div>

                            <div className="flex items-start gap-3 rounded-lg border p-4">
                                <Checkbox
                                    id="solista"
                                    name="solista"
                                    value="1"
                                    defaultChecked={coralista?.solista ?? false}
                                />
                                <div className="grid gap-1">
                                    <Label htmlFor="solista">Solista</Label>
                                    <p className="text-sm text-muted-foreground">
                                        Pode ser escolhido como solista nas
                                        obras do repertório.
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-start gap-3 rounded-lg border p-4">
                                <Checkbox
                                    id="consentimento"
                                    name="consentimento"
                                    value="1"
                                    defaultChecked={
                                        coralista?.consentimento ?? false
                                    }
                                />
                                <div className="grid gap-1">
                                    <Label htmlFor="consentimento">
                                        Consentimento LGPD
                                    </Label>
                                    <p className="text-sm text-muted-foreground">
                                        O coralista autorizou o uso dos dados
                                        pessoais (contato, nascimento e foto)
                                        para a organização do coral.
                                    </p>
                                </div>
                            </div>

                            <div className="flex gap-3">
                                <Button disabled={processing}>Salvar</Button>
                                <Button variant="outline" asChild>
                                    <Link
                                        href={
                                            editando
                                                ? show(coralista.id)
                                                : index()
                                        }
                                    >
                                        Cancelar
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Formulario>
            </div>
        </AppLayout>
    );
}
