import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';

export type Paginado<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export default function Paginacao({ pagina }: { pagina: Paginado<unknown> }) {
    if (pagina.total === 0) {
        return null;
    }

    return (
        <div className="flex items-center justify-between gap-4 text-sm text-muted-foreground">
            <span>
                {pagina.from}–{pagina.to} de {pagina.total}
            </span>
            {pagina.last_page > 1 && (
                <div className="flex items-center gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        asChild
                        disabled={!pagina.prev_page_url}
                    >
                        {pagina.prev_page_url ? (
                            <Link href={pagina.prev_page_url} preserveScroll>
                                <ChevronLeft /> Anterior
                            </Link>
                        ) : (
                            <span>
                                <ChevronLeft /> Anterior
                            </span>
                        )}
                    </Button>
                    <span>
                        Página {pagina.current_page} de {pagina.last_page}
                    </span>
                    <Button
                        variant="outline"
                        size="sm"
                        asChild
                        disabled={!pagina.next_page_url}
                    >
                        {pagina.next_page_url ? (
                            <Link href={pagina.next_page_url} preserveScroll>
                                Próxima <ChevronRight />
                            </Link>
                        ) : (
                            <span>
                                Próxima <ChevronRight />
                            </span>
                        )}
                    </Button>
                </div>
            )}
        </div>
    );
}
