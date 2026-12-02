import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const cores: Record<string, string> = {
    em_estudo:
        'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200',
    pronta: 'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200',
    arquivada:
        'border-neutral-200 bg-neutral-100 text-neutral-600 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400',
};

export default function StatusObraBadge({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    return (
        <Badge variant="outline" className={cn(cores[status])}>
            {label}
        </Badge>
    );
}
