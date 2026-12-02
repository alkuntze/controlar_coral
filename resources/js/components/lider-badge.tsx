import { Star } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

/** Selo de líder de naipe. Com `naipe`, diz qual naipe lidera. */
export default function LiderBadge({
    naipe,
    className,
}: {
    naipe?: string | null;
    className?: string;
}) {
    return (
        <Badge
            variant="outline"
            className={cn(
                'border-violet-200 bg-violet-50 text-violet-800 dark:border-violet-900 dark:bg-violet-950 dark:text-violet-200',
                className,
            )}
        >
            <Star className="fill-current" />
            {naipe ? `Líder do naipe ${naipe}` : 'Líder'}
        </Badge>
    );
}
