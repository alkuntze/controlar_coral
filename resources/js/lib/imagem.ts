/** Lê a imagem escolhida e devolve outra, reduzida no próprio aparelho (foto de celular passa do limite de envio). */
export async function reduzirImagem(
    arquivo: File,
    ladoMaximo: number,
    formato: 'jpeg' | 'png' = 'jpeg',
    qualidade = 0.85,
): Promise<File> {
    const bitmap = await createImageBitmap(arquivo);
    const escala = Math.min(
        1,
        ladoMaximo / Math.max(bitmap.width, bitmap.height),
    );
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * escala));
    canvas.height = Math.max(1, Math.round(bitmap.height * escala));
    canvas
        .getContext('2d')!
        .drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    const tipo = `image/${formato}`;
    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, tipo, qualidade),
    );

    if (!blob) {
        throw new Error('Não foi possível processar a imagem.');
    }

    return new File([blob], `foto.${formato === 'png' ? 'png' : 'jpg'}`, {
        type: tipo,
    });
}

export function carregarImagem(url: string): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = () => reject(new Error('Imagem não carregada'));
        img.src = url;
    });
}

/**
 * Como é o desenho do logo: "claro" ou "escuro" (com fundo transparente), ou "opaco" (já traz o próprio fundo).
 * Serve para escolher o fundo em que ele aparece.
 */
export function tomDoLogo(img: HTMLImageElement): 'claro' | 'escuro' | 'opaco' {
    const lado = 64;
    const canvas = document.createElement('canvas');
    canvas.width = lado;
    canvas.height = lado;
    const ctx = canvas.getContext('2d', { willReadFrequently: true })!;
    ctx.drawImage(img, 0, 0, lado, lado);

    const { data } = ctx.getImageData(0, 0, lado, lado);
    let soma = 0;
    let visivel = 0;

    for (let i = 0; i < data.length; i += 4) {
        const alfa = data[i + 3] / 255;
        soma +=
            alfa *
            (0.2126 * data[i] + 0.7152 * data[i + 1] + 0.0722 * data[i + 2]);
        visivel += alfa;
    }

    if (visivel / (lado * lado) > 0.97) {
        return 'opaco';
    }

    return visivel > 0 && soma / visivel > 170 ? 'claro' : 'escuro';
}
