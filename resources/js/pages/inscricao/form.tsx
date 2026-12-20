import { Head } from '@inertiajs/react';
import FlashMessages from '@/components/flash-messages';
import Formulario from '@/components/formulario';
import CamposInscricao from '@/components/inscricao/campos';
import MoldeInscricao from '@/components/inscricao/molde';
import type {
    CoralPublico,
    PaginaInscricao,
} from '@/components/inscricao/molde';
import { formatarDiaEMes } from '@/lib/formatos';

type Props = {
    coral: CoralPublico;
    pagina: PaginaInscricao;
    periodo: { ano: number; encerra_em: string; mensagem: string | null };
    /** Endereço vindo do servidor: o domínio público só é conhecido em produção. */
    enviarPara: string;
    marca: string;
    maioridade: number;
};

/** Formulário público de inscrição (sem login). */
export default function InscricaoForm({
    coral,
    pagina,
    periodo,
    enviarPara,
    marca,
    maioridade,
}: Props) {
    return (
        <>
            <Head title={`Inscrições ${periodo.ano} – ${coral.nome}`} />
            <FlashMessages />

            <MoldeInscricao
                coral={coral}
                pagina={pagina}
                prazo={`Inscrições até ${formatarDiaEMes(periodo.encerra_em)}`}
            >
                <h2>Inscrição para {periodo.ano}</h2>
                {periodo.mensagem && (
                    <p className="mt-4 whitespace-pre-line">
                        {periodo.mensagem}
                    </p>
                )}

                <Formulario
                    action={enviarPara}
                    method="post"
                    className="mt-8 space-y-6"
                    legenda={false}
                >
                    {({ processing, errors }) => (
                        <>
                            <CamposInscricao
                                coral={coral.nome}
                                maioridade={maioridade}
                                errors={errors}
                                processing={processing}
                            />
                            <input
                                type="hidden"
                                name="formulario"
                                value={marca}
                            />
                            {/* Só robô preenche (App\Support\Inscricao\AntiRobo). */}
                            <div
                                aria-hidden
                                className="absolute -left-[9999px] size-px overflow-hidden"
                            >
                                <label>
                                    Deixe em branco
                                    <input
                                        type="text"
                                        name="assunto_do_contato"
                                        tabIndex={-1}
                                        autoComplete="off"
                                    />
                                </label>
                            </div>
                        </>
                    )}
                </Formulario>
            </MoldeInscricao>
        </>
    );
}
