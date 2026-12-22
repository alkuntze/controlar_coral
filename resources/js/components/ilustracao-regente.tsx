import regenteEscuro from '@/assets/regente-completo-escuro.svg';
import regenteClaro from '@/assets/regente-completo.svg';
import { cn } from '@/lib/utils';

/**
 * Ilustração completa do Regente (arco, coro e regente), com versão para o tema claro e outra para o escuro.
 * É decorativa: o texto da tela já diz o que importa. Fonte: design/marca/regente-completo*.svg.
 */
export default function IlustracaoRegente({
    className,
}: {
    className?: string;
}) {
    return (
        <>
            <img
                src={regenteClaro}
                alt=""
                width={380}
                height={380}
                loading="lazy"
                decoding="async"
                className={cn('block dark:hidden', className)}
            />
            <img
                src={regenteEscuro}
                alt=""
                width={380}
                height={380}
                loading="lazy"
                decoding="async"
                className={cn('hidden dark:block', className)}
            />
        </>
    );
}
