import { usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

/** Rodapé de todas as telas: direitos reservados à ALLKByte e versão do sistema (arquivo VERSION). */
export default function Rodape({ className }: { className?: string }) {
    const { versao } = usePage().props;

    return (
        <footer
            className={cn(
                'flex flex-col items-center justify-center gap-x-2 gap-y-1 px-4 py-4 text-center text-xs text-muted-foreground sm:flex-row',
                className,
            )}
        >
            <span>
                © {new Date().getFullYear()}{' '}
                <a
                    href="https://allkbyte.com.br"
                    target="_blank"
                    rel="noopener noreferrer"
                    className="font-medium underline-offset-4 hover:text-foreground hover:underline"
                >
                    ALLKByte Digital Solution
                </a>
                . Todos os direitos reservados.
            </span>
            <span aria-hidden="true" className="hidden sm:inline">
                ·
            </span>
            <span>Versão {versao}</span>
        </footer>
    );
}
