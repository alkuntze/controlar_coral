import { Link } from '@inertiajs/react';
import { usePermissoes } from '@/hooks/use-permissoes';
import { cn } from '@/lib/utils';
import { divulgacao, index } from '@/routes/inscricoes';
import { index as novosIndex } from '@/routes/inscricoes/novos';
import { edit as paginaEdit } from '@/routes/inscricoes/pagina';

/** Navegação entre as telas de inscrição. */
export default function InscricoesAbas({
    atual,
}: {
    atual: 'lista' | 'novos' | 'pagina' | 'divulgacao';
}) {
    const { pode } = usePermissoes();
    const abas = [
        { chave: 'lista', titulo: 'Inscrições', href: index(), ver: true },
        {
            chave: 'novos',
            titulo: 'Novos coralistas',
            href: novosIndex(),
            ver: pode('inscricoes.gerenciar'),
        },
        {
            chave: 'pagina',
            titulo: 'Página de inscrição',
            href: paginaEdit(),
            ver: pode('inscricoes.configurar'),
        },
        {
            chave: 'divulgacao',
            titulo: 'Divulgação e QR Code',
            href: divulgacao(),
            ver: true,
        },
    ];

    return (
        <nav
            aria-label="Inscrições"
            className="flex gap-1 overflow-x-auto border-b"
        >
            {abas
                .filter((a) => a.ver)
                .map((a) => (
                    <Link
                        key={a.chave}
                        href={a.href}
                        aria-current={a.chave === atual ? 'page' : undefined}
                        className={cn(
                            '-mb-px border-b-2 border-transparent px-3 py-2 text-sm font-medium whitespace-nowrap text-muted-foreground hover:text-foreground',
                            a.chave === atual &&
                                'border-primary text-foreground',
                        )}
                    >
                        {a.titulo}
                    </Link>
                ))}
        </nav>
    );
}
