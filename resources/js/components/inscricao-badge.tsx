import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const CORES: Record<string, string> = {
    nova: 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-200',
    em_contato:
        'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
    aprovada:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    recusada: 'bg-muted text-muted-foreground',
};

export default function InscricaoBadge({
    situacao,
    label,
}: {
    situacao: string;
    label: string;
}) {
    return (
        <Badge variant="secondary" className={cn(CORES[situacao])}>
            {label}
        </Badge>
    );
}
