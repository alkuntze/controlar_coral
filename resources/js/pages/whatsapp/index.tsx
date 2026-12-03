import { Head, Link } from '@inertiajs/react';
import { History, MessageCircle, Plus, Settings2, Users } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { avisarErro } from '@/lib/alertas';
import { cn } from '@/lib/utils';
import { abrirGrupo, copiarTexto } from '@/lib/whatsapp';
import { index } from '@/routes/whatsapp';
import { store as registrarEnvio } from '@/routes/whatsapp/envios';
import { create as novoGrupo, index as grupos } from '@/routes/whatsapp/grupos';
import type { BreadcrumbItem } from '@/types';

type Grupo = {
    id: number;
    nome: string;
    descricao: string | null;
    link_convite: string;
};

type EnvioAnterior = {
    id: number;
    grupo: string | null;
    texto: string;
    por: string | null;
    em: string;
};

type Props = {
    /** Mensagem já montada por outra tela (ex.: links dos kits de uma obra). */
    textoInicial: string;
    /** Aviso ou evento de origem (ex.: "aviso:3"), para o histórico dele. */
    referencia: string | null;
    grupos: Grupo[];
    envios: Paginado<EnvioAnterior>;
};

const LIMITE = 5000;

const breadcrumbs: BreadcrumbItem[] = [{ title: 'WhatsApp', href: index() }];

export default function Whatsapp({
    textoInicial,
    referencia,
    grupos: lista,
    envios,
}: Props) {
    const [texto, setTexto] = useState(textoInicial);
    const [grupoId, setGrupoId] = useState<number | null>(
        lista.length === 1 ? lista[0].id : null,
    );

    // Roda antes do envio do Inertia, ainda dentro do toque: copia e abre o grupo.
    // O Inertia só registra o envio no histórico.
    const copiarEAbrir = (e: FormEvent<HTMLFormElement>) => {
        const grupo = lista.find((g) => g.id === grupoId);

        if (!grupo) {
            return;
        }

        if (!copiarTexto(texto)) {
            e.preventDefault();
            e.stopPropagation();
            avisarErro(
                'Selecione o texto da mensagem, copie e cole no grupo.',
                'Não consegui copiar automaticamente',
            );

            return;
        }

        abrirGrupo(grupo.link_convite);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="WhatsApp" />

            <div className="max-w-3xl space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Enviar mensagem"
                        description="Escreva, escolha o grupo e toque em “Copiar e abrir o grupo”. No WhatsApp, é só colar e enviar."
                    />
                    <Button variant="outline" asChild>
                        <Link href={grupos()}>
                            <Settings2 /> Grupos
                        </Link>
                    </Button>
                </div>

                {lista.length === 0 ? (
                    <Card>
                        <CardContent className="flex flex-col items-center gap-3 py-8 text-center">
                            <Users className="size-8 text-muted-foreground" />
                            <p className="font-medium">
                                Nenhum grupo cadastrado
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                Cadastre os grupos do coral (geral, líderes,
                                naipes...) com o link de convite de cada um.
                            </p>
                            <Button asChild>
                                <Link href={novoGrupo()}>
                                    <Plus /> Cadastrar grupo
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>
                ) : (
                    <Formulario
                        {...registrarEnvio.form()}
                        options={{ preserveScroll: true }}
                        onSubmitCapture={copiarEAbrir}
                        className="space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                {referencia && (
                                    <input
                                        type="hidden"
                                        name="referencia"
                                        value={referencia}
                                    />
                                )}
                                <div className="grid gap-2">
                                    <Label htmlFor="texto">Mensagem</Label>
                                    <textarea
                                        id="texto"
                                        name="texto"
                                        required
                                        rows={8}
                                        maxLength={LIMITE}
                                        value={texto}
                                        onChange={(e) =>
                                            setTexto(e.target.value)
                                        }
                                        placeholder="Ex.: Ensaio extra no sábado, 15h, no salão paroquial. Tragam a pasta de Natal!"
                                        className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30"
                                    />
                                    <div className="flex justify-between gap-4 text-xs text-muted-foreground">
                                        <span>
                                            No WhatsApp: *negrito* _itálico_
                                            ~riscado~
                                        </span>
                                        <span className="tabular-nums">
                                            {texto.length}/{LIMITE}
                                        </span>
                                    </div>
                                    <InputError message={errors.texto} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>Grupo</Label>
                                    <div
                                        role="radiogroup"
                                        className="grid gap-2 sm:grid-cols-2"
                                    >
                                        {lista.map((g) => (
                                            <label
                                                key={g.id}
                                                className={cn(
                                                    'flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors hover:bg-muted/50',
                                                    grupoId === g.id &&
                                                        'border-green-600 bg-green-50 ring-1 ring-green-600 dark:bg-green-950',
                                                )}
                                            >
                                                <input
                                                    type="radio"
                                                    name="grupo_whatsapp_id"
                                                    value={g.id}
                                                    required
                                                    checked={grupoId === g.id}
                                                    onChange={() =>
                                                        setGrupoId(g.id)
                                                    }
                                                    className="mt-1 accent-green-600"
                                                />
                                                <span className="min-w-0">
                                                    <span className="block font-medium">
                                                        {g.nome}
                                                    </span>
                                                    {g.descricao && (
                                                        <span className="block text-sm text-muted-foreground">
                                                            {g.descricao}
                                                        </span>
                                                    )}
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                    <InputError
                                        message={errors.grupo_whatsapp_id}
                                    />
                                </div>

                                <div className="flex flex-wrap gap-3">
                                    <Button
                                        disabled={processing}
                                        className="bg-green-600 text-white hover:bg-green-700"
                                    >
                                        <MessageCircle /> Copiar e abrir o grupo
                                    </Button>
                                    {texto && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            onClick={() => setTexto('')}
                                        >
                                            Limpar
                                        </Button>
                                    )}
                                </div>
                            </>
                        )}
                    </Formulario>
                )}

                {envios.total > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <History className="size-4 text-muted-foreground" />
                                Últimos envios
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y">
                                {envios.data.map((e) => (
                                    <li key={e.id} className="space-y-1 py-3">
                                        <div className="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                                            <span className="font-medium">
                                                {e.grupo ?? 'Grupo removido'}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {e.em}
                                                {e.por && ` · ${e.por}`}
                                            </span>
                                        </div>
                                        <p className="line-clamp-3 text-sm whitespace-pre-line text-muted-foreground">
                                            {e.texto}
                                        </p>
                                        <Button
                                            variant="link"
                                            size="sm"
                                            className="h-auto px-0"
                                            onClick={() => {
                                                setTexto(e.texto);
                                                window.scrollTo({
                                                    top: 0,
                                                    behavior: 'smooth',
                                                });
                                            }}
                                        >
                                            Usar este texto
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                            <Paginacao
                                pagina={envios}
                                apenas={['envios']}
                                className="mt-3 border-t pt-3"
                            />
                        </CardContent>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}
