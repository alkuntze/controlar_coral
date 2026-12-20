/** Salva no aparelho um arquivo criado no navegador. */
export function baixarArquivo(arquivo: File): void {
    const url = URL.createObjectURL(arquivo);
    const link = document.createElement('a');
    link.href = url;
    link.download = arquivo.name;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

/** O aparelho consegue compartilhar arquivos (WhatsApp, Instagram)? */
export function podeCompartilhar(arquivo: File): boolean {
    return navigator.canShare?.({ files: [arquivo] }) ?? false;
}

/** Abre o compartilhar do aparelho. Desistir não é erro. */
export async function compartilharArquivo(
    arquivo: File,
    texto: string,
): Promise<void> {
    try {
        await navigator.share({ files: [arquivo], text: texto });
    } catch (erro) {
        if ((erro as Error).name !== 'AbortError') {
            throw erro;
        }
    }
}
