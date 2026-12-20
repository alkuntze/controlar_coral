import { Head } from '@inertiajs/react';
import { ExternalLink, Monitor, Smartphone } from 'lucide-react';
import { useLayoutEffect, useRef, useState } from 'react';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import ImagemInput from '@/components/imagem-input';
import InputError from '@/components/input-error';
import CamposInscricao from '@/components/inscricao/campos';
import MoldeInscricao from '@/components/inscricao/molde';
import type {
    CoralPublico,
    PaginaInscricao,
} from '@/components/inscricao/molde';
import InscricoesAbas from '@/components/inscricoes-abas';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { formatarDiaEMes } from '@/lib/formatos';
import { index } from '@/routes/inscricoes';
import { update } from '@/routes/inscricoes/pagina';
import type { BreadcrumbItem } from '@/types';

type Props = {
    pagina: PaginaInscricao;
    /** Textos como foram escritos (a página usa um padrão quando a chamada está vazia). */
    textos: {
        chamada: string | null;
        apoio: string | null;
        informacoes: string | null;
    };
    coral: CoralPublico;
    ano: number;
    encerra_em: string | null;
    link: string;
};

const CHAMADA_PADRAO = 'Venha cantar com a gente';
const TELAS = { celular: [390, 780], computador: [1280, 800] } as const;

const areaDeTexto =
    'w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Inscrições', href: index() },
    { title: 'Página de inscrição', href: '#' },
];

/** A página pública em tamanho real, reduzida para caber ao lado do formulário. */
function Previa({
    tela,
    children,
}: {
    tela: keyof typeof TELAS;
    children: React.ReactNode;
}) {
    const [largura, altura] = TELAS[tela];
    const caixa = useRef<HTMLDivElement>(null);
    const [espaco, setEspaco] = useState(0);

    useLayoutEffect(() => {
        const el = caixa.current!;
        const medir = () => setEspaco(el.clientWidth);
        const observador = new ResizeObserver(medir);
        medir();
        observador.observe(el);

        return () => observador.disconnect();
    }, []);

    const escala = Math.min(1, espaco / largura);

    return (
        <div ref={caixa}>
            <div
                className="mx-auto overflow-hidden rounded-lg border shadow-sm"
                style={{ width: largura * escala, height: altura * escala }}
            >
                <div
                    className="overflow-y-auto"
                    style={{
                        width: largura,
                        height: altura,
                        transform: `scale(${escala})`,
                        transformOrigin: 'top left',
                    }}
                >
                    <div inert>{children}</div>
                </div>
            </div>
        </div>
    );
}

export default function PaginaDeInscricao({
    pagina,
    textos,
    coral,
    ano,
    encerra_em,
    link,
}: Props) {
    const [previa, setPrevia] = useState<PaginaInscricao>({
        ...pagina,
        chamada: textos.chamada ?? '',
    });
    const [tela, setTela] = useState<keyof typeof TELAS>('celular');
    const mudar = (novos: Partial<PaginaInscricao>) =>
        setPrevia((p) => ({ ...p, ...novos }));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Página de inscrição" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Página de inscrição"
                        description="Logo, foto, cor e textos que os interessados veem"
                    />
                    <Button variant="outline" asChild>
                        <a href={link} target="_blank" rel="noopener">
                            <ExternalLink /> Abrir página
                        </a>
                    </Button>
                </div>
                <InscricoesAbas atual="pagina" />

                <div className="grid gap-8 xl:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]">
                    <Formulario
                        {...update.form()}
                        className="space-y-6"
                        legenda={false}
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label>Logo</Label>
                                    <ImagemInput
                                        name="logo"
                                        rotulo="logo"
                                        formato="png"
                                        ladoMaximo={600}
                                        url={previa.logo}
                                        onMudar={(logo) => mudar({ logo })}
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        De preferência em PNG com fundo
                                        transparente.
                                    </p>
                                    <InputError message={errors.logo} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>Foto de fundo</Label>
                                    <ImagemInput
                                        name="fundo"
                                        rotulo="foto"
                                        formato="jpeg"
                                        ladoMaximo={1920}
                                        url={previa.fundo}
                                        onMudar={(fundo) => mudar({ fundo })}
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        A foto fica pública. Use só com a
                                        autorização de quem aparece nela,
                                        principalmente crianças e adolescentes.
                                    </p>
                                    <InputError message={errors.fundo} />
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="foco">
                                            Parte da foto em destaque
                                        </Label>
                                        <NativeSelect
                                            id="foco"
                                            name="foco"
                                            value={previa.foco}
                                            onChange={(e) =>
                                                mudar({ foco: e.target.value })
                                            }
                                            opcoes={[
                                                {
                                                    value: 'esquerda',
                                                    label: 'Esquerda',
                                                },
                                                {
                                                    value: 'centro',
                                                    label: 'Centro',
                                                },
                                                {
                                                    value: 'direita',
                                                    label: 'Direita',
                                                },
                                            ]}
                                        />
                                        <InputError message={errors.foco} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="cor">
                                            Cor do coral
                                        </Label>
                                        <div className="flex gap-2">
                                            <input
                                                id="cor"
                                                type="color"
                                                name="cor"
                                                value={previa.cor}
                                                onChange={(e) =>
                                                    mudar({
                                                        cor: e.target.value,
                                                    })
                                                }
                                                className="h-9 w-14 cursor-pointer rounded-md border border-input bg-transparent p-1"
                                            />
                                            <Input
                                                aria-label="Código da cor"
                                                key={previa.cor}
                                                defaultValue={previa.cor}
                                                maxLength={7}
                                                onBlur={(e) => {
                                                    const cor = e.target.value
                                                        .trim()
                                                        .toLowerCase();

                                                    if (
                                                        /^#[0-9a-f]{6}$/.test(
                                                            cor,
                                                        )
                                                    ) {
                                                        mudar({ cor });
                                                    } else {
                                                        e.target.value =
                                                            previa.cor;
                                                    }
                                                }}
                                            />
                                        </div>
                                        <InputError message={errors.cor} />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="chamada">Chamada</Label>
                                    <Input
                                        id="chamada"
                                        name="chamada"
                                        maxLength={80}
                                        placeholder={CHAMADA_PADRAO}
                                        defaultValue={textos.chamada ?? ''}
                                        onChange={(e) =>
                                            mudar({ chamada: e.target.value })
                                        }
                                    />
                                    <InputError message={errors.chamada} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="apoio">
                                        Texto de apoio
                                    </Label>
                                    <textarea
                                        id="apoio"
                                        name="apoio"
                                        rows={3}
                                        maxLength={300}
                                        defaultValue={textos.apoio ?? ''}
                                        placeholder="Ex.: Você não precisa saber ler partitura, só gostar de cantar."
                                        className={areaDeTexto}
                                        onChange={(e) =>
                                            mudar({ apoio: e.target.value })
                                        }
                                    />
                                    <InputError message={errors.apoio} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="informacoes">
                                        Informações dos ensaios
                                    </Label>
                                    <textarea
                                        id="informacoes"
                                        name="informacoes"
                                        rows={3}
                                        maxLength={500}
                                        defaultValue={textos.informacoes ?? ''}
                                        placeholder="Ex.: Ensaios aos sábados, às 16h, na igreja."
                                        className={areaDeTexto}
                                        onChange={(e) =>
                                            mudar({
                                                informacoes: e.target.value,
                                            })
                                        }
                                    />
                                    <InputError message={errors.informacoes} />
                                </div>

                                <Button disabled={processing}>
                                    Salvar página
                                </Button>
                            </>
                        )}
                    </Formulario>

                    <section className="space-y-3" aria-label="Prévia">
                        <div className="flex items-center justify-between gap-2">
                            <h3 className="font-medium">Prévia</h3>
                            <div className="flex gap-1">
                                <Button
                                    size="sm"
                                    variant={
                                        tela === 'celular'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => setTela('celular')}
                                >
                                    <Smartphone /> Celular
                                </Button>
                                <Button
                                    size="sm"
                                    variant={
                                        tela === 'computador'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => setTela('computador')}
                                >
                                    <Monitor /> Computador
                                </Button>
                            </div>
                        </div>
                        <Previa tela={tela}>
                            <MoldeInscricao
                                coral={coral}
                                pagina={{
                                    ...previa,
                                    chamada:
                                        previa.chamada.trim() || CHAMADA_PADRAO,
                                }}
                                prazo={
                                    encerra_em
                                        ? `Inscrições até ${formatarDiaEMes(encerra_em)}`
                                        : null
                                }
                                altura={`${TELAS[tela][1]}px`}
                            >
                                <h2>Inscrição para {ano}</h2>
                                <div className="mt-8 space-y-6">
                                    <CamposInscricao
                                        coral={coral.nome}
                                        maioridade={18}
                                        errors={{}}
                                        processing={false}
                                    />
                                </div>
                            </MoldeInscricao>
                        </Previa>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
