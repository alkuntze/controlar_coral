import { cn } from '@/lib/utils';

/** Barra de % de presença. Abaixo de 75% fica âmbar; abaixo de 50%, vermelha. */
export default function Percentual({
    valor,
    compacto = false,
}: {
    valor: number;
    /** Barra menor, para duas colunas lado a lado. */
    compacto?: boolean;
}) {
    const cor =
        valor < 50
            ? 'bg-red-500'
            : valor < 75
              ? 'bg-amber-500'
              : 'bg-green-600';

    return (
        <div className="flex items-center gap-2">
            <div
                className={cn(
                    'h-2 overflow-hidden rounded-full bg-muted',
                    compacto ? 'w-10' : 'w-20',
                )}
            >
                <div
                    className={cn('h-full rounded-full', cor)}
                    style={{ width: `${Math.min(100, valor)}%` }}
                />
            </div>
            <span className="w-12 text-right text-sm font-medium tabular-nums">
                {valor.toLocaleString('pt-BR', { maximumFractionDigits: 1 })}%
            </span>
        </div>
    );
}
