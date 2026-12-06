import { router } from '@inertiajs/react';
import { entrar } from '@/routes/corais';

/**
 * Entra em outro coral. Limpa as páginas que o menu já tinha baixado (prefetch):
 * elas são do coral anterior e mostrariam os dados e o perfil de lá.
 */
export function trocarCoral(coralId: number) {
    router.flushAll();
    router.post(entrar(coralId).url, {}, { onFinish: () => router.flushAll() });
}
