import { Head } from '@inertiajs/react';
import MoldeInscricao from '@/components/inscricao/molde';
import type {
    CoralPublico,
    PaginaInscricao,
} from '@/components/inscricao/molde';
import { formatarDiaEMes } from '@/lib/formatos';

type Props = {
    coral: CoralPublico;
    pagina: PaginaInscricao;
    ano: number | null;
    /** Próxima abertura, se já estiver marcada. */
    abre_em: string | null;
};

/** Fora do período: ainda não abriu ou já encerrou. */
export default function InscricaoFechada({
    coral,
    pagina,
    ano,
    abre_em,
}: Props) {
    return (
        <>
            <Head title={`Inscrições – ${coral.nome}`} />
            <MoldeInscricao coral={coral} pagina={pagina}>
                <div className="space-y-5">
                    <h2>
                        {abre_em
                            ? `As inscrições abrem em ${formatarDiaEMes(abre_em)}`
                            : 'As inscrições estão encerradas'}
                    </h2>
                    <p className="text-xl leading-snug">
                        {abre_em
                            ? `Volte a este mesmo endereço para se inscrever no coral${ano ? ` para ${ano}` : ''}.`
                            : 'Guarde este endereço: é aqui que a próxima inscrição vai abrir. Se quiser participar antes, fale com a direção do coral.'}
                    </p>
                </div>
            </MoldeInscricao>
        </>
    );
}
