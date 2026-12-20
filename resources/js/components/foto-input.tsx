import { Camera, ImageUp, LoaderCircle, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { reduzirImagem } from '@/lib/imagem';

/** Lado maior da foto depois de reduzida: suficiente para foto de rosto, ~100 KB. */
const LADO_MAXIMO = 800;

type Props = {
    /** Nome do campo enviado no formulário. */
    name: string;
    /** Foto atual (ao editar). */
    atualUrl?: string | null;
    alt: string;
};

/**
 * Campo de foto pensado para o celular: "Tirar foto" abre a câmera direto e "Galeria" abre as fotos.
 * A imagem é reduzida no aparelho antes do envio (foto de celular passa do limite de upload do servidor).
 */
export default function FotoInput({ name, atualUrl, alt }: Props) {
    const campoEnviado = useRef<HTMLInputElement>(null);
    const [previa, setPrevia] = useState<string | null>(null);
    const [processando, setProcessando] = useState(false);
    const [erro, setErro] = useState<string | null>(null);

    const escolher = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const arquivo = e.target.files?.[0];
        e.target.value = '';

        if (!arquivo || !campoEnviado.current) {
            return;
        }

        setErro(null);
        setProcessando(true);

        try {
            const reduzida = await reduzirImagem(arquivo, LADO_MAXIMO);
            const transferencia = new DataTransfer();
            transferencia.items.add(reduzida);
            campoEnviado.current.files = transferencia.files;
            setPrevia((anterior) => {
                if (anterior) {
                    URL.revokeObjectURL(anterior);
                }

                return URL.createObjectURL(reduzida);
            });
        } catch {
            setErro('Não foi possível usar esta imagem. Tente outra foto.');
        } finally {
            setProcessando(false);
        }
    };

    const descartar = () => {
        if (campoEnviado.current) {
            campoEnviado.current.value = '';
        }

        if (previa) {
            URL.revokeObjectURL(previa);
        }

        setPrevia(null);
    };

    const imagem = previa ?? atualUrl;

    return (
        <div className="space-y-3">
            <div className="flex items-center gap-4">
                <div className="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted">
                    {processando ? (
                        <LoaderCircle className="size-6 animate-spin text-muted-foreground" />
                    ) : imagem ? (
                        <img
                            src={imagem}
                            alt={alt}
                            className="size-full object-cover"
                        />
                    ) : (
                        <Camera className="size-6 text-muted-foreground" />
                    )}
                </div>

                <div className="flex flex-wrap gap-2">
                    {/* capture="environment": abre a câmera traseira direto no celular. */}
                    <Button type="button" variant="outline" asChild>
                        <label className="cursor-pointer">
                            <Camera /> Tirar foto
                            <input
                                type="file"
                                accept="image/*"
                                capture="environment"
                                className="sr-only"
                                onChange={escolher}
                            />
                        </label>
                    </Button>
                    <Button type="button" variant="outline" asChild>
                        <label className="cursor-pointer">
                            <ImageUp /> Galeria
                            <input
                                type="file"
                                accept="image/*"
                                className="sr-only"
                                onChange={escolher}
                            />
                        </label>
                    </Button>
                    {previa && (
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={descartar}
                        >
                            <X /> Descartar
                        </Button>
                    )}
                </div>
            </div>

            {/* Só este campo vai no formulário, já com a foto reduzida. */}
            <input
                ref={campoEnviado}
                type="file"
                name={name}
                className="hidden"
                tabIndex={-1}
                aria-hidden
            />

            {erro && (
                <p className="text-sm text-red-600 dark:text-red-400">{erro}</p>
            )}
        </div>
    );
}
