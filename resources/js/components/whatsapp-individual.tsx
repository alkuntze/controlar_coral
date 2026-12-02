import { router } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { linkConversa } from '@/lib/whatsapp';
import { store } from '@/routes/whatsapp/conversas';

type Props = {
    coralistaId: number;
    /** Telefone com consentimento; o backend só manda quando a pessoa pode ser chamada. */
    telefone: string;
    texto: string;
    /** Aviso, evento ou ensaio de origem (ex.: "evento:5"), para o histórico. */
    referencia?: string;
    children?: ReactNode;
} & Pick<ComponentProps<typeof Button>, 'variant' | 'size' | 'className'>;

/**
 * Abre a conversa do coralista no WhatsApp com a mensagem pronta (link wa.me, sem API)
 * e registra o envio no histórico. O link abre em nova aba, então funciona mesmo com bloqueador de pop-up.
 */
export default function WhatsappIndividual({
    coralistaId,
    telefone,
    texto,
    referencia,
    children,
    variant = 'outline',
    size = 'sm',
    className,
}: Props) {
    const registrar = () =>
        router.post(
            store().url,
            {
                coralista_id: coralistaId,
                texto,
                referencia: referencia ?? null,
            },
            { preserveScroll: true, preserveState: true },
        );

    return (
        <Button variant={variant} size={size} className={className} asChild>
            <a
                href={linkConversa(telefone, texto)}
                target="_blank"
                rel="noopener noreferrer"
                onClick={registrar}
            >
                <MessageCircle className="text-green-600" />
                {children}
            </a>
        </Button>
    );
}
