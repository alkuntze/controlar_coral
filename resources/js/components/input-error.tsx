import { CircleAlert } from 'lucide-react';
import type { HTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/**
 * Mensagem de erro logo abaixo do campo. O [data-erro] faz o bloco do campo
 * ficar destacado em vermelho (ver resources/css/app.css).
 */
export default function InputError({
    message,
    className = '',
    ...props
}: HTMLAttributes<HTMLParagraphElement> & { message?: string }) {
    return message ? (
        <p
            {...props}
            data-erro
            role="alert"
            className={cn(
                'flex items-start gap-1.5 text-sm text-red-600 dark:text-red-400',
                className,
            )}
        >
            <CircleAlert className="mt-0.5 size-3.5 shrink-0" />
            {message}
        </p>
    ) : null;
}
