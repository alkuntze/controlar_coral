/**
 * Termo da inscrição (LGPD). Mudou o texto? Mude também Inscricao::VERSAO_TERMO,
 * que fica gravada junto com cada aceite.
 */
export default function TermoInscricao({ coral }: { coral: string }) {
    return (
        <details className="text-base text-[var(--tinta-suave)]">
            <summary className="w-fit cursor-pointer underline underline-offset-4">
                Como os dados são usados
            </summary>
            <ul className="mt-3 list-disc space-y-2 pl-5">
                <li>
                    O {coral} usa os dados desta página para analisar a
                    inscrição, falar com você e, se ela for aprovada, fazer o
                    seu cadastro no coral.
                </li>
                <li>
                    Quem vê os dados é a direção, a regência e a secretaria do
                    coral. Eles não são vendidos nem usados para propaganda.
                </li>
                <li>
                    Se a inscrição for aprovada, você poderá entrar no grupo do
                    coral no WhatsApp, onde os outros participantes veem o seu
                    número.
                </li>
                <li>
                    Se a inscrição não for aprovada, os dados podem ser apagados
                    depois do fim do período de inscrições.
                </li>
                <li>
                    Você pode pedir para ver, corrigir ou apagar os seus dados a
                    qualquer momento, falando com a direção do coral.
                </li>
                <li>
                    A inscrição de menores de 18 anos precisa da autorização do
                    responsável.
                </li>
            </ul>
        </details>
    );
}
