import { Head } from '@inertiajs/react';
import MoldeInscricao from '@/components/inscricao/molde';
import type {
    CoralPublico,
    PaginaInscricao,
} from '@/components/inscricao/molde';

type Props = {
    coral: CoralPublico;
    pagina: PaginaInscricao;
    ano: number | null;
};

/** Confirmação. O texto é o mesmo para contato repetido: não revela quem já se inscreveu. */
export default function InscricaoEnviada({ coral, pagina, ano }: Props) {
    return (
        <>
            <Head title={`Inscrição recebida – ${coral.nome}`}>
                <meta name="robots" content="noindex" />
            </Head>
            <MoldeInscricao coral={coral} pagina={pagina}>
                <div className="space-y-5">
                    <h2>Recebemos a sua inscrição</h2>
                    <p className="text-xl leading-snug">
                        Obrigado pelo interesse em cantar com a gente
                        {ano ? ` em ${ano}` : ''}. A direção do {coral.nome} vai
                        falar com você pelo WhatsApp.
                    </p>
                    <p>
                        Nos primeiros encontros, o regente faz um teste de voz
                        simples para descobrir em qual naipe você canta melhor.
                        Não precisa se preparar.
                    </p>
                    <p className="border-t border-[var(--traco)] pt-5 text-[var(--tinta-suave)]">
                        Se já havia uma inscrição com este WhatsApp ou e-mail,
                        vale a primeira. Para corrigir algum dado, fale com a
                        direção do coral.
                    </p>
                </div>
            </MoldeInscricao>
        </>
    );
}
