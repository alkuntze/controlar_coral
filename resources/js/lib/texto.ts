/** Minúsculas e sem acento, para buscas no navegador ("Glória" → "gloria"). */
export function normalizar(texto: string): string {
    return texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}
