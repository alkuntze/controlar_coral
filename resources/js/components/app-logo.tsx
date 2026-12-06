import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';

/** Logo com o nome do coral atual e o perfil da pessoa nele. */
export default function AppLogo() {
    const { coral, perfil } = usePage().props.auth;

    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                <AppLogoIcon className="size-5 fill-current text-white dark:text-black" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="truncate leading-tight font-semibold">
                    {coral?.nome ?? 'Gestão de Coral'}
                </span>
                {coral && perfil && (
                    <span className="truncate text-xs leading-tight text-muted-foreground">
                        {perfil}
                    </span>
                )}
            </div>
        </>
    );
}
