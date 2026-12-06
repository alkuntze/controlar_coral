import { Link, router, usePage } from '@inertiajs/react';
import { Building2, Check, ChevronsUpDown, List } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useIsMobile } from '@/hooks/use-mobile';
import { dashboard } from '@/routes';
import { entrar, escolher, index as coraisIndex } from '@/routes/corais';

/**
 * Topo do menu: o coral atual. Quem está em mais de um coral (ou o administrador geral)
 * troca de coral por aqui.
 */
export function SeletorCoral() {
    const { coral, corais, administradorGeral } = usePage().props.auth;
    const { state } = useSidebar();
    const isMobile = useIsMobile();

    if (corais.length <= 1 && !administradorGeral) {
        return (
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" asChild>
                        <Link href={dashboard()} prefetch>
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        );
    }

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            className="data-[state=open]:bg-sidebar-accent"
                            aria-label="Trocar de coral"
                        >
                            <AppLogo />
                            <ChevronsUpDown className="ml-auto size-4" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                        align="start"
                        side={
                            isMobile || state !== 'collapsed'
                                ? 'bottom'
                                : 'right'
                        }
                    >
                        <DropdownMenuLabel className="text-xs text-muted-foreground">
                            Corais
                        </DropdownMenuLabel>
                        {corais.map((c) => (
                            <DropdownMenuItem
                                key={c.id}
                                onSelect={() =>
                                    c.id !== coral?.id &&
                                    router.post(entrar(c.id).url)
                                }
                            >
                                <span className="truncate">{c.nome}</span>
                                {c.id === coral?.id && (
                                    <Check className="ml-auto size-4" />
                                )}
                            </DropdownMenuItem>
                        ))}
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link href={escolher()}>
                                <List /> Ver todos
                            </Link>
                        </DropdownMenuItem>
                        {administradorGeral && (
                            <DropdownMenuItem asChild>
                                <Link href={coraisIndex()}>
                                    <Building2 /> Gerenciar corais
                                </Link>
                            </DropdownMenuItem>
                        )}
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
