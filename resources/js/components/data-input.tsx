import { CalendarDays } from 'lucide-react';
import { useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

type Props = {
    id: string;
    /** Nome do campo enviado no formulário (valor em aaaa-mm-dd). */
    name: string;
    /** Valor inicial em aaaa-mm-dd. */
    defaultValue?: string | null;
    required?: boolean;
    className?: string;
    /** Avisa a data válida (aaaa-mm-dd) ou null a cada mudança. */
    onDataChange?: (iso: string | null) => void;
};

/** aaaa-mm-dd → dd/mm/aaaa */
function paraTexto(iso: string | null | undefined): string {
    if (!iso) {
        return '';
    }

    const [ano, mes, dia] = iso.slice(0, 10).split('-');

    return `${dia}/${mes}/${ano}`;
}

/** dd/mm/aaaa → aaaa-mm-dd, ou null se a data não existir (ex.: 31/02). */
function paraIso(texto: string): string | null {
    const partes = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(texto);

    if (!partes) {
        return null;
    }

    const [, dia, mes, ano] = partes;
    const data = new Date(Number(ano), Number(mes) - 1, Number(dia));
    const existe =
        data.getFullYear() === Number(ano) &&
        data.getMonth() === Number(mes) - 1 &&
        data.getDate() === Number(dia);

    return existe ? `${ano}-${mes}-${dia}` : null;
}

/** Só dígitos, com as barras inseridas enquanto digita: 20051990 → 20/05/1990. */
function mascarar(valor: string): string {
    const digitos = valor.replace(/\D/g, '').slice(0, 8);

    if (digitos.length <= 2) {
        return digitos;
    }

    if (digitos.length <= 4) {
        return `${digitos.slice(0, 2)}/${digitos.slice(2)}`;
    }

    return `${digitos.slice(0, 2)}/${digitos.slice(2, 4)}/${digitos.slice(4)}`;
}

/**
 * Data digitável (dd/mm/aaaa) com botão de calendário.
 * O formulário recebe aaaa-mm-dd; texto incompleto ou inválido vai como está, para o backend apontar o erro.
 */
export default function DataInput({
    id,
    name,
    defaultValue,
    required,
    className,
    onDataChange,
}: Props) {
    const [texto, setTextoInterno] = useState(paraTexto(defaultValue));

    const setTexto = (novo: string) => {
        setTextoInterno(novo);
        onDataChange?.(paraIso(novo));
    };
    const calendario = useRef<HTMLInputElement>(null);
    const iso = paraIso(texto);

    const abrirCalendario = () => {
        const campo = calendario.current;

        if (!campo) {
            return;
        }

        campo.value = iso ?? '';

        try {
            campo.showPicker();
        } catch {
            // Navegadores antigos sem showPicker: o foco costuma abrir o seletor.
            campo.focus();
            campo.click();
        }
    };

    return (
        <div className={cn('relative', className)}>
            <Input
                id={id}
                data-campo={name}
                inputMode="numeric"
                placeholder="dd/mm/aaaa"
                autoComplete="off"
                maxLength={10}
                value={texto}
                required={required}
                onChange={(e) => setTexto(mascarar(e.target.value))}
                className="pr-10 max-md:pr-11"
            />
            <button
                type="button"
                onClick={abrirCalendario}
                aria-label="Abrir calendário"
                className="absolute top-0 right-0 flex h-9 w-10 cursor-pointer items-center justify-center text-muted-foreground hover:text-foreground max-md:h-11 max-md:w-11"
            >
                <CalendarDays className="size-4" />
            </button>

            {/* Seletor nativo, invisível: só aparece pelo botão. */}
            <input
                ref={calendario}
                type="date"
                tabIndex={-1}
                aria-hidden
                className="pointer-events-none absolute right-0 bottom-0 size-px opacity-0"
                onChange={(e) => setTexto(paraTexto(e.target.value))}
            />

            <input type="hidden" name={name} value={iso ?? texto} />
        </div>
    );
}
