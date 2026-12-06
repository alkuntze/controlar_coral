import { Link } from '@inertiajs/react';
import { KeyRound, Pencil } from 'lucide-react';
import Formulario from '@/components/formulario';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { acesso as rotaAcesso } from '@/routes/coralistas';
import { edit as editarUsuario } from '@/routes/usuarios';

export type Acesso = {
    usuario: {
        id: number;
        email: string;
        perfil: string;
        restrito: boolean;
        ativo: boolean;
    } | null;
};

type Props = {
    acesso: Acesso;
    coralista: { id: number; nome: string; email: string | null };
    /** Nome do naipe que o coralista lidera, se lidera. */
    lidera: string | null;
};

/** Bloco "Acesso ao sistema" da ficha do coralista (só o administrador vê). */
export default function AcessoCoralista({ acesso, coralista, lidera }: Props) {
    const { usuario } = acesso;

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <KeyRound className="size-4 text-muted-foreground" />
                    Acesso ao sistema
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                {usuario ? (
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="space-y-1">
                            <p>
                                Entra como{' '}
                                <span className="font-medium">
                                    {usuario.email}
                                </span>
                            </p>
                            <p className="flex items-center gap-2 text-muted-foreground">
                                {usuario.perfil}
                                {!usuario.ativo && (
                                    <Badge variant="destructive">Inativo</Badge>
                                )}
                            </p>
                            {usuario.restrito && !lidera && (
                                <p className="text-amber-700 dark:text-amber-300">
                                    Não lidera nenhum naipe agora, então não
                                    enxerga dados. Defina o líder na tela
                                    Naipes.
                                </p>
                            )}
                        </div>
                        <Button variant="outline" asChild>
                            <Link href={editarUsuario(usuario.id)}>
                                <Pencil /> Editar acesso
                            </Link>
                        </Button>
                    </div>
                ) : lidera ? (
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <p className="text-muted-foreground">
                            Como líder do naipe {lidera}, pode fazer a chamada e
                            lançar ausências do naipe.
                        </p>
                        <DarAcesso coralista={coralista} lidera={lidera} />
                    </div>
                ) : (
                    <p className="text-muted-foreground">
                        Sem acesso. Líderes de naipe recebem acesso por aqui
                        (defina o líder na tela Naipes). Os demais usuários são
                        cadastrados em Usuários.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

function DarAcesso({
    coralista,
    lidera,
}: {
    coralista: Props['coralista'];
    lidera: string;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button>
                    <KeyRound /> Dar acesso ao sistema
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Dar acesso a {coralista.nome}</DialogTitle>
                <DialogDescription>
                    Entra como chefe de naipe e enxerga só o naipe {lidera}.
                </DialogDescription>
                <Formulario
                    {...rotaAcesso.form(coralista.id)}
                    options={{ preserveScroll: true }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="acesso-email">
                                    E-mail para entrar
                                </Label>
                                <Input
                                    id="acesso-email"
                                    name="email"
                                    type="email"
                                    required
                                    defaultValue={coralista.email ?? ''}
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="acesso-senha">Senha</Label>
                                <PasswordInput
                                    id="acesso-senha"
                                    name="password"
                                    autoComplete="new-password"
                                />
                                <InputError message={errors.password} />
                                <p className="text-xs text-muted-foreground">
                                    Se o e-mail já tem conta (de outro coral), a
                                    senha continua a mesma e pode ficar em
                                    branco.
                                </p>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="acesso-confirmacao">
                                    Confirmar senha
                                </Label>
                                <PasswordInput
                                    id="acesso-confirmacao"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary" type="button">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>
                                    Dar acesso
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Formulario>
            </DialogContent>
        </Dialog>
    );
}
