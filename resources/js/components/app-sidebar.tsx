import {
    Building2,
    CalendarDays,
    ChartBar,
    Cake,
    Church,
    ClipboardList,
    LayoutGrid,
    Library,
    Megaphone,
    MessageCircle,
    Mic,
    Music,
    ScrollText,
    ShieldCheck,
    UserCog,
    UserX,
    Users,
} from 'lucide-react';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { SeletorCoral } from '@/components/seletor-coral';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
} from '@/components/ui/sidebar';
import { usePermissoes } from '@/hooks/use-permissoes';
import { dashboard, frequencia } from '@/routes';
import { index as atividadesIndex } from '@/routes/atividades';
import { index as ausenciasIndex } from '@/routes/ausencias';
import { index as avisosIndex } from '@/routes/avisos';
import { index as coraisIndex } from '@/routes/corais';
import { aniversariantes, index as coralistasIndex } from '@/routes/coralistas';
import { index as ensaiosIndex } from '@/routes/ensaios';
import { index as eventosIndex } from '@/routes/eventos';
import { index as inscricoesIndex } from '@/routes/inscricoes';
import { index as naipesIndex } from '@/routes/naipes';
import { index as obrasIndex } from '@/routes/obras';
import { index as perfisIndex } from '@/routes/perfis';
import { index as testesVozIndex } from '@/routes/testes-voz';
import { index as usuariosIndex } from '@/routes/usuarios';
import { index as whatsappIndex } from '@/routes/whatsapp';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const p = usePermissoes();
    const item = (mostrar: boolean, ...itens: NavItem[]) =>
        mostrar ? itens : [];

    const mainNavItems: NavItem[] = [
        { title: 'Painel', href: dashboard(), icon: LayoutGrid },
        ...item(p.veEnsaios, {
            title: 'Ensaios',
            href: ensaiosIndex(),
            icon: CalendarDays,
        }),
        ...item(p.veAusencias, {
            title: 'Ausências',
            href: ausenciasIndex(),
            icon: UserX,
        }),
        ...item(p.veFrequencia, {
            title: 'Frequência',
            href: frequencia(),
            icon: ChartBar,
        }),
        ...item(p.veEventos, {
            title: 'Eventos',
            href: eventosIndex(),
            icon: Church,
        }),
        ...item(
            p.veCoralistas,
            { title: 'Coralistas', href: coralistasIndex(), icon: Users },
            { title: 'Aniversariantes', href: aniversariantes(), icon: Cake },
        ),
        ...item(p.veInscricoes, {
            title: 'Inscrições',
            href: inscricoesIndex(),
            icon: ClipboardList,
        }),
        ...item(p.testaVoz, {
            title: 'Testes de voz',
            href: testesVozIndex(),
            icon: Mic,
        }),
        ...item(p.veNaipes, {
            title: 'Naipes',
            href: naipesIndex(),
            icon: Music,
        }),
        ...item(p.veRepertorio, {
            title: 'Repertório',
            href: obrasIndex(),
            icon: Library,
        }),
        ...item(p.veAvisos, {
            title: 'Avisos',
            href: avisosIndex(),
            icon: Megaphone,
        }),
        ...item(p.enviaWhatsapp, {
            title: 'WhatsApp',
            href: whatsappIndex(),
            icon: MessageCircle,
        }),
        ...item(p.gerenciaUsuarios, {
            title: 'Usuários',
            href: usuariosIndex(),
            icon: UserCog,
        }),
        ...item(p.gerenciaPerfis, {
            title: 'Perfis de acesso',
            href: perfisIndex(),
            icon: ShieldCheck,
        }),
        ...item(p.veLog, {
            title: 'Log do sistema',
            href: atividadesIndex(),
            icon: ScrollText,
        }),
        ...item(p.administradorGeral, {
            title: 'Corais',
            href: coraisIndex(),
            icon: Building2,
        }),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SeletorCoral />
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
