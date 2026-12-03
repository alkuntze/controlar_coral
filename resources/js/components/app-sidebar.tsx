import { Link } from '@inertiajs/react';
import {
    CalendarDays,
    ChartBar,
    Cake,
    Church,
    LayoutGrid,
    Library,
    Megaphone,
    MessageCircle,
    Music,
    ScrollText,
    UserCog,
    UserX,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissoes } from '@/hooks/use-permissoes';
import { dashboard, frequencia } from '@/routes';
import { index as atividadesIndex } from '@/routes/atividades';
import { index as ausenciasIndex } from '@/routes/ausencias';
import { index as avisosIndex } from '@/routes/avisos';
import { aniversariantes, index as coralistasIndex } from '@/routes/coralistas';
import { index as ensaiosIndex } from '@/routes/ensaios';
import { index as eventosIndex } from '@/routes/eventos';
import { index as naipesIndex } from '@/routes/naipes';
import { index as obrasIndex } from '@/routes/obras';
import { index as usuariosIndex } from '@/routes/usuarios';
import { index as whatsappIndex } from '@/routes/whatsapp';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const permissoes = usePermissoes();

    const mainNavItems: NavItem[] = [
        { title: 'Painel', href: dashboard(), icon: LayoutGrid },
        ...(permissoes.veEnsaios
            ? [
                  {
                      title: 'Ensaios',
                      href: ensaiosIndex(),
                      icon: CalendarDays,
                  },
                  { title: 'Ausências', href: ausenciasIndex(), icon: UserX },
                  { title: 'Frequência', href: frequencia(), icon: ChartBar },
              ]
            : []),
        ...(permissoes.veEventos
            ? [{ title: 'Eventos', href: eventosIndex(), icon: Church }]
            : []),
        ...(permissoes.veCoralistas
            ? [
                  { title: 'Coralistas', href: coralistasIndex(), icon: Users },
                  {
                      title: 'Aniversariantes',
                      href: aniversariantes(),
                      icon: Cake,
                  },
                  { title: 'Naipes', href: naipesIndex(), icon: Music },
              ]
            : []),
        ...(permissoes.veRepertorio
            ? [{ title: 'Repertório', href: obrasIndex(), icon: Library }]
            : []),
        ...(permissoes.veAvisos
            ? [{ title: 'Avisos', href: avisosIndex(), icon: Megaphone }]
            : []),
        ...(permissoes.enviaWhatsapp
            ? [
                  {
                      title: 'WhatsApp',
                      href: whatsappIndex(),
                      icon: MessageCircle,
                  },
              ]
            : []),
        ...(permissoes.gerenciaUsuarios
            ? [
                  { title: 'Usuários', href: usuariosIndex(), icon: UserCog },
                  {
                      title: 'Log do sistema',
                      href: atividadesIndex(),
                      icon: ScrollText,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
