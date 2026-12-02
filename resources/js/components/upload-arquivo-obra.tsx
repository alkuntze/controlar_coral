import { FileText, Headphones, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import Formulario from '@/components/formulario';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { avisarErro } from '@/lib/alertas';
import { formatarTamanho } from '@/lib/formatos';
import { cn } from '@/lib/utils';
import { store } from '@/routes/obras/arquivos';

const LIMITE = 20 * 1024 * 1024;

type Naipe = {
    id: number;
    nome: string;
    subnaipes: { id: number; nome: string }[];
};

const tipos = [
    {
        valor: 'partitura',
        rotulo: 'Partitura',
        icone: FileText,
        aceita: 'application/pdf,image/jpeg,image/png',
        dica: 'PDF ou foto (JPG, PNG)',
    },
    {
        valor: 'kit_audio',
        rotulo: 'Kit de áudio',
        icone: Headphones,
        aceita: 'audio/*,.opus,.ogg,.m4a',
        dica: 'MP3, M4A, áudio do WhatsApp (OPUS/OGG), WAV',
    },
] as const;

/** Adicionar partitura ou kit de áudio a uma obra (até 20 MB, com barra de progresso). */
export default function UploadArquivoObra({
    obraId,
    naipes,
}: {
    obraId: number;
    naipes: Naipe[];
}) {
    const [tipo, setTipo] =
        useState<(typeof tipos)[number]['valor']>('kit_audio');
    const [naipeId, setNaipeId] = useState('');
    const campoArquivo = useRef<HTMLInputElement>(null);
    const atual = tipos.find((t) => t.valor === tipo)!;
    const subnaipes =
        naipes.find((n) => String(n.id) === naipeId)?.subnaipes ?? [];

    // Confere o tamanho antes de enviar: acima do limite o servidor recusaria só depois do upload inteiro.
    const conferirTamanho = (e: React.ChangeEvent<HTMLInputElement>) => {
        const arquivo = e.target.files?.[0];

        if (arquivo && arquivo.size > LIMITE) {
            e.target.value = '';
            avisarErro(
                `O arquivo tem ${formatarTamanho(arquivo.size)}; o limite é 20 MB. Para áudio, exporte em MP3 com qualidade menor.`,
                'Arquivo grande demais',
            );
        }
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <Upload className="size-4 text-muted-foreground" />
                    Adicionar arquivo
                </CardTitle>
            </CardHeader>
            <CardContent>
                <Formulario
                    {...store.form(obraId)}
                    resetOnSuccess={['arquivo', 'titulo']}
                    options={{ preserveScroll: true }}
                    onSuccess={() => {
                        if (campoArquivo.current) {
                            campoArquivo.current.value = '';
                        }
                    }}
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {({ processing, progress, errors }) => (
                        <>
                            <div
                                role="radiogroup"
                                aria-label="Tipo de arquivo"
                                className="grid grid-cols-2 gap-2 sm:col-span-2"
                            >
                                {tipos.map((t) => (
                                    <label
                                        key={t.valor}
                                        className={cn(
                                            'flex cursor-pointer items-center justify-center gap-2 rounded-lg border p-3 text-sm font-medium transition-colors hover:bg-muted/50',
                                            tipo === t.valor &&
                                                'border-primary ring-1 ring-primary',
                                        )}
                                    >
                                        <input
                                            type="radio"
                                            name="tipo"
                                            value={t.valor}
                                            checked={tipo === t.valor}
                                            onChange={() => setTipo(t.valor)}
                                            className="sr-only"
                                        />
                                        <t.icone className="size-4" />
                                        {t.rotulo}
                                    </label>
                                ))}
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="naipe_id">Para</Label>
                                <NativeSelect
                                    id="naipe_id"
                                    name="naipe_id"
                                    vazio={
                                        tipo === 'kit_audio'
                                            ? 'Todos (tutti)'
                                            : 'Todos (partitura geral)'
                                    }
                                    opcoes={naipes.map((n) => ({
                                        value: n.id,
                                        label: n.nome,
                                    }))}
                                    value={naipeId}
                                    onChange={(e) => setNaipeId(e.target.value)}
                                />
                                <InputError message={errors.naipe_id} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="subnaipe_id">Subnaipe</Label>
                                <NativeSelect
                                    key={naipeId}
                                    id="subnaipe_id"
                                    name="subnaipe_id"
                                    vazio={
                                        subnaipes.length
                                            ? 'Naipe inteiro'
                                            : 'Sem subnaipes'
                                    }
                                    disabled={subnaipes.length === 0}
                                    opcoes={subnaipes.map((s) => ({
                                        value: s.id,
                                        label: s.nome,
                                    }))}
                                />
                                <InputError message={errors.subnaipe_id} />
                            </div>

                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="arquivo">Arquivo</Label>
                                <Input
                                    ref={campoArquivo}
                                    key={tipo}
                                    id="arquivo"
                                    name="arquivo"
                                    type="file"
                                    required
                                    accept={atual.aceita}
                                    onChange={conferirTamanho}
                                    className="h-auto py-2"
                                />
                                <p className="text-xs text-muted-foreground">
                                    {atual.dica} · até 20 MB
                                </p>
                                <InputError message={errors.arquivo} />
                            </div>

                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="titulo">Nome no link</Label>
                                <Input
                                    id="titulo"
                                    name="titulo"
                                    maxLength={120}
                                    placeholder={
                                        tipo === 'kit_audio'
                                            ? 'Automático: “Kit – Tenor”'
                                            : 'Automático: “Partitura”'
                                    }
                                />
                                <InputError message={errors.titulo} />
                            </div>

                            <div className="space-y-2 sm:col-span-2">
                                {progress && (
                                    <div className="h-2 overflow-hidden rounded-full bg-muted">
                                        <div
                                            className="h-full bg-primary transition-[width]"
                                            style={{
                                                width: `${progress.percentage ?? 0}%`,
                                            }}
                                        />
                                    </div>
                                )}
                                <Button disabled={processing}>
                                    <Upload />
                                    {processing
                                        ? `Enviando… ${progress?.percentage ?? 0}%`
                                        : 'Enviar arquivo'}
                                </Button>
                            </div>
                        </>
                    )}
                </Formulario>
            </CardContent>
        </Card>
    );
}
