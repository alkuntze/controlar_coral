import { FileSpreadsheet, Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';

/**
 * Planilha (CSV para o Excel) e versão para imprimir, que o navegador salva em PDF
 * ("Imprimir" → "Salvar como PDF"). Abre em nova aba para não perder a tela atual.
 */
export default function Exportar({
    csv,
    imprimir,
}: {
    csv?: string;
    imprimir?: string;
}) {
    return (
        <div className="flex flex-wrap gap-2">
            {csv && (
                <Button variant="outline" size="sm" asChild>
                    <a href={csv} download>
                        <FileSpreadsheet /> Planilha (CSV)
                    </a>
                </Button>
            )}
            {imprimir && (
                <Button variant="outline" size="sm" asChild>
                    <a href={imprimir} target="_blank" rel="noopener">
                        <Printer /> PDF / imprimir
                    </a>
                </Button>
            )}
        </div>
    );
}
