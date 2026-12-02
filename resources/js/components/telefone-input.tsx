import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { formatarTelefone, mascararTelefone } from '@/lib/formatos';

type Props = {
    id: string;
    name: string;
    /** Valor salvo (5549999042632). */
    defaultValue?: string | null;
    required?: boolean;
};

/** Telefone com máscara (49) 99904-2632. O backend guarda só os dígitos, com o DDI 55. */
export default function TelefoneInput({
    id,
    name,
    defaultValue,
    required,
}: Props) {
    const [texto, setTexto] = useState(formatarTelefone(defaultValue ?? null));

    return (
        <Input
            id={id}
            name={name}
            type="tel"
            inputMode="tel"
            autoComplete="tel-national"
            placeholder="(49) 99999-8888"
            maxLength={15}
            required={required}
            value={texto}
            onChange={(e) => setTexto(mascararTelefone(e.target.value))}
        />
    );
}
