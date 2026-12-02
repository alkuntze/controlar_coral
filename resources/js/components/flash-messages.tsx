import { usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { avisarErro, avisarSucesso } from '@/lib/alertas';

/**
 * Mostra, com SweetAlert2, as mensagens enviadas pelo backend com ->with('sucesso'|'erro', ...).
 * Cada visita traz um objeto `flash` novo, então a mesma mensagem duas vezes seguidas aparece duas vezes.
 */
export default function FlashMessages() {
    const { flash } = usePage().props;
    const exibido = useRef<unknown>(null);

    useEffect(() => {
        if (!flash || exibido.current === flash) {
            return;
        }

        exibido.current = flash;

        if (flash.erro) {
            avisarErro(flash.erro);
        } else if (flash.sucesso) {
            avisarSucesso(flash.sucesso);
        }
    }, [flash]);

    return null;
}
