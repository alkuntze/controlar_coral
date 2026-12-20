import { Head } from '@inertiajs/react';
import { coresDaPagina } from '@/components/inscricao/molde';
import type { PaginaInscricao } from '@/components/inscricao/molde';
import { formatarDiaEMes } from '@/lib/formatos';

type Props = {
    corais: {
        nome: string;
        local: string | null;
        ano: number;
        encerra_em: string;
        url: string;
        pagina: PaginaInscricao;
    }[];
};

/** Raiz do domínio de inscrição: os corais com inscrição aberta (com um só, o servidor vai direto a ele). */
export default function InscricaoIndex({ corais }: Props) {
    return (
        <>
            <Head title="Inscrições abertas" />
            <div
                className="inscricao"
                style={coresDaPagina(corais[0]?.pagina.cor ?? '#1f4e5f')}
            >
                <main className="mx-auto max-w-3xl space-y-8 px-6 py-12">
                    <h1>
                        {corais.length
                            ? 'Em qual coral você quer cantar?'
                            : 'Nenhuma inscrição aberta agora'}
                    </h1>
                    {corais.length === 0 && (
                        <p className="text-xl">
                            Fale com a direção do seu coral para saber quando
                            abre a próxima.
                        </p>
                    )}
                    <ul className="space-y-4">
                        {corais.map((c) => (
                            <li key={c.url} style={coresDaPagina(c.pagina.cor)}>
                                <a
                                    href={c.url}
                                    className="flex items-center gap-5 rounded-lg bg-[var(--cor-capa)] p-5 text-white hover:brightness-110"
                                >
                                    {c.pagina.logo && (
                                        <img
                                            src={c.pagina.logo}
                                            alt=""
                                            className="size-16 object-contain"
                                        />
                                    )}
                                    <span>
                                        <span className="block text-2xl font-bold">
                                            {c.nome}
                                        </span>
                                        {c.local && (
                                            <span className="block">
                                                {c.local}
                                            </span>
                                        )}
                                        <span className="block">
                                            Inscrições {c.ano} até{' '}
                                            {formatarDiaEMes(c.encerra_em)}
                                        </span>
                                    </span>
                                </a>
                            </li>
                        ))}
                    </ul>
                </main>
            </div>
        </>
    );
}
