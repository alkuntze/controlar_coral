import * as React from 'react';
import { cn } from '@/lib/utils';

export type Opcao = { value: string | number; label: string };

type Props = Omit<React.ComponentProps<'select'>, 'children'> & {
    opcoes: Opcao[];
    /** Texto da opção vazia; sem ele, não há opção vazia. */
    vazio?: string;
};

/** <select> nativo com o visual dos inputs. Aceita valor vazio, ao contrário do Select do Radix. */
function NativeSelect({ className, opcoes, vazio, ...props }: Props) {
    return (
        <select
            className={cn(
                'flex h-9 max-md:h-11 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive dark:bg-input/30',
                className,
            )}
            {...props}
        >
            {vazio !== undefined && <option value="">{vazio}</option>}
            {opcoes.map((o) => (
                <option key={o.value} value={o.value}>
                    {o.label}
                </option>
            ))}
        </select>
    );
}

export { NativeSelect };
