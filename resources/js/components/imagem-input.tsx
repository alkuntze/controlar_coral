import { ImageUp, LoaderCircle, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { reduzirImagem } from '@/lib/imagem';

type Props = {
    name: string;
    /** Imagem em uso (salva ou recém-escolhida). */
    url: string | null;
    ladoMaximo: number;
    formato: 'jpeg' | 'png';
    rotulo: string;
    /** Nova prévia, ou null quando a imagem é tirada. */
    onMudar: (url: string | null) => void;
};

/** Escolha de uma imagem (logo, foto de fundo), reduzida no aparelho antes do envio. */
export default function ImagemInput({
    name,
    url,
    ladoMaximo,
    formato,
    rotulo,
    onMudar,
}: Props) {
    const enviado = useRef<HTMLInputElement>(null);
    const [processando, setProcessando] = useState(false);
    const [remover, setRemover] = useState(false);
    const [erro, setErro] = useState(false);

    const escolher = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const arquivo = e.target.files?.[0];
        e.target.value = '';

        if (!arquivo || !enviado.current) {
            return;
        }

        setErro(false);
        setProcessando(true);

        try {
            const reduzida = await reduzirImagem(arquivo, ladoMaximo, formato);
            const transferencia = new DataTransfer();
            transferencia.items.add(reduzida);
            enviado.current.files = transferencia.files;
            setRemover(false);
            onMudar(URL.createObjectURL(reduzida));
        } catch {
            setErro(true);
        } finally {
            setProcessando(false);
        }
    };

    const tirar = () => {
        if (enviado.current) {
            enviado.current.value = '';
        }

        setRemover(true);
        onMudar(null);
    };

    return (
        <div className="space-y-2">
            <div className="flex flex-wrap gap-2">
                <Button type="button" variant="outline" asChild>
                    <label className="cursor-pointer">
                        {processando ? (
                            <LoaderCircle className="animate-spin" />
                        ) : (
                            <ImageUp />
                        )}
                        {url ? `Trocar ${rotulo}` : `Escolher ${rotulo}`}
                        <input
                            type="file"
                            accept="image/png,image/jpeg"
                            className="sr-only"
                            onChange={escolher}
                        />
                    </label>
                </Button>
                {url && (
                    <Button type="button" variant="ghost" onClick={tirar}>
                        <X /> Tirar
                    </Button>
                )}
            </div>
            <input
                ref={enviado}
                type="file"
                name={name}
                className="hidden"
                tabIndex={-1}
                aria-hidden
            />
            <input
                type="hidden"
                name={`remover_${name}`}
                value={remover ? '1' : '0'}
            />
            {erro && (
                <p className="text-sm text-red-600 dark:text-red-400">
                    Não foi possível usar esta imagem. Tente outra, em JPG ou
                    PNG.
                </p>
            )}
        </div>
    );
}
