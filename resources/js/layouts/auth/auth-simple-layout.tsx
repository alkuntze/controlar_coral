import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import IlustracaoRegente from '@/components/ilustracao-regente';
import Rodape from '@/components/rodape';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Telas de acesso (entrar, esqueci a senha, redefinir...).
 * No computador: ilustração do Regente de um lado e o formulário do outro.
 * No celular: só o formulário, com o símbolo em cima.
 */
export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-2">
            <div className="hidden flex-col items-center justify-center gap-7 bg-muted p-12 lg:flex dark:border-r">
                <IlustracaoRegente className="w-full max-w-sm" />
                <div className="max-w-sm text-center">
                    <p className="text-2xl font-semibold tracking-tight">
                        Gestão de Coral
                    </p>
                    <p className="mt-2 text-balance text-muted-foreground">
                        Coralistas, ensaios, repertório e escalas num lugar só.
                    </p>
                </div>
            </div>

            <div className="flex min-h-svh flex-col">
                <div className="flex flex-1 flex-col items-center justify-center p-6 md:p-10">
                    <div className="w-full max-w-sm">
                        <div className="flex flex-col gap-8">
                            <div className="flex flex-col items-center gap-4">
                                <Link
                                    href={home()}
                                    className="flex flex-col items-center gap-2 font-medium lg:hidden"
                                >
                                    <AppLogoIcon className="size-16" />
                                    <span className="text-xl font-semibold tracking-tight">
                                        Gestão de Coral
                                    </span>
                                </Link>

                                <div className="space-y-2 text-center">
                                    <h1 className="text-xl font-medium">
                                        {title}
                                    </h1>
                                    <p className="text-center text-sm text-muted-foreground">
                                        {description}
                                    </p>
                                </div>
                            </div>
                            {children}
                        </div>
                    </div>
                </div>
                <Rodape />
            </div>
        </div>
    );
}
