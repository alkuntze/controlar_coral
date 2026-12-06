import { Head } from '@inertiajs/react';
import { Download, ExternalLink, FileText, Headphones } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import Rodape from '@/components/rodape';
import { Button } from '@/components/ui/button';
import { formatarTamanho } from '@/lib/formatos';

type Props = {
    coral: string;
    obra: { titulo: string; compositor: string | null };
    arquivo: {
        titulo: string;
        tipo: 'partitura' | 'kit_audio';
        destino: string;
        audio: boolean;
        pdf: boolean;
        tamanho: number;
        url: string;
        download: string;
    };
};

/** Página pública do link mandado no WhatsApp (sem login). */
export default function Kit({ coral, obra, arquivo }: Props) {
    const Icone = arquivo.tipo === 'partitura' ? FileText : Headphones;

    return (
        <>
            <Head title={`${obra.titulo} – ${arquivo.titulo}`}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>

            <main className="flex min-h-svh flex-col items-center justify-center gap-6 bg-muted/40 p-4">
                <div className="w-full max-w-md space-y-6 rounded-2xl border bg-background p-6 shadow-sm">
                    <div className="flex items-center gap-2 text-sm text-muted-foreground">
                        <AppLogoIcon className="size-5 fill-current" />
                        {coral}
                    </div>

                    <div className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight">
                            {obra.titulo}
                        </h1>
                        {obra.compositor && (
                            <p className="text-muted-foreground">
                                {obra.compositor}
                            </p>
                        )}
                    </div>

                    <div className="flex items-center gap-3 rounded-lg bg-muted/60 p-3">
                        <Icone className="size-5 shrink-0 text-muted-foreground" />
                        <div className="min-w-0">
                            <p className="font-medium">{arquivo.titulo}</p>
                            <p className="text-xs text-muted-foreground">
                                {arquivo.destino} ·{' '}
                                {formatarTamanho(arquivo.tamanho)}
                            </p>
                        </div>
                    </div>

                    {arquivo.audio && (
                        <audio
                            controls
                            preload="metadata"
                            src={arquivo.url}
                            className="w-full"
                        />
                    )}

                    <div className="grid gap-2">
                        {!arquivo.audio && (
                            <Button asChild size="lg">
                                <a
                                    href={arquivo.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <ExternalLink />
                                    {arquivo.pdf
                                        ? 'Abrir a partitura'
                                        : 'Abrir'}
                                </a>
                            </Button>
                        )}
                        <Button asChild size="lg" variant="outline">
                            <a href={arquivo.download}>
                                <Download /> Baixar
                            </a>
                        </Button>
                    </div>
                </div>
                <Rodape />
            </main>
        </>
    );
}
