import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';

/** Miniatura da foto do coralista; sem foto, mostra as iniciais. */
export default function MiniaturaCoralista({
    nome,
    src,
    className,
}: {
    nome: string;
    src: string | null;
    className?: string;
}) {
    const iniciais = useInitials();

    return (
        <Avatar className={cn('pointer-events-none size-9', className)}>
            {src && (
                <AvatarImage
                    src={src}
                    alt=""
                    loading="lazy"
                    draggable={false}
                    className="object-cover"
                />
            )}
            <AvatarFallback className="text-xs font-medium text-muted-foreground">
                {iniciais(nome)}
            </AvatarFallback>
        </Avatar>
    );
}
