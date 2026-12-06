import { Mic } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

/** Selo de solista. */
export default function SolistaBadge({ className }: { className?: string }) {
    return (
        <Badge
            variant="outline"
            className={cn(
                'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200',
                className,
            )}
        >
            <Mic />
            Solista
        </Badge>
    );
}
