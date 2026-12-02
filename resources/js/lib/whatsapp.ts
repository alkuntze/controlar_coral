/**
 * Copia o texto para a área de transferência. Precisa rodar dentro do toque/clique (gesto do usuário).
 * Fora de HTTPS (ex.: acesso pelo IP da rede local) o navigator.clipboard não existe; usa o execCommand.
 */
export function copiarTexto(texto: string): boolean {
    if (navigator.clipboard && window.isSecureContext) {
        void navigator.clipboard.writeText(texto);

        return true;
    }

    const area = document.createElement('textarea');
    area.value = texto;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    area.setSelectionRange(0, texto.length);

    let copiou = false;

    try {
        copiou = document.execCommand('copy');
    } catch {
        copiou = false;
    }

    area.remove();

    return copiou;
}

/** Abre o grupo pelo link de convite: no celular, abre a conversa no app do WhatsApp. */
export function abrirGrupo(linkConvite: string): void {
    window.open(linkConvite, '_blank', 'noopener');
}

/** Conversa individual com o texto pronto (wa.me). Telefone salvo como 5551999998888. */
export function linkConversa(telefone: string, texto: string): string {
    return `https://wa.me/${telefone.replace(/\D/g, '')}?text=${encodeURIComponent(texto)}`;
}

/** "Maria da Silva" → "Maria". */
export function primeiroNome(nome: string): string {
    return nome.trim().split(/\s+/)[0] ?? nome;
}
