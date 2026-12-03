import { Link } from '@inertiajs/react';
import { History } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { usePermissoes } from '@/hooks/use-permissoes';
import { index } from '@/routes/atividades';

/** Botão "Histórico": abre o log do sistema filtrado neste registro. Só o administrador vê. */
export default function LinkHistorico({
    tipo,
    id,
}: {
    /** Alias do registro no log (ex.: "coralista", "evento"). */
    tipo: string;
    id: number;
}) {
    const { admin } = usePermissoes();

    if (!admin) {
        return null;
    }

    return (
        <Button variant="outline" asChild>
            <Link href={index({ query: { tipo, alvo: String(id) } })}>
                <History /> Histórico
            </Link>
        </Button>
    );
}
