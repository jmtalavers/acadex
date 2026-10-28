import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    GraduationCap,
    LayoutGrid,
    Megaphone,
    UserRound,
    ShieldCheck,
    Settings,
    ScrollText,
    School,
    ClipboardList,
    UsersRound,
    WalletCards,
    ReceiptText,
    CalendarCheck2,
    Sparkles,
    PawPrint,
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
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'My profile',
        href: '/student/profile',
        icon: UserRound,
    },
    {
        title: 'My subjects',
        href: '/student/subjects',
        icon: BookOpen,
    },
    {
        title: 'My classmates',
        href: '/student/classmates',
        icon: UsersRound,
    },
    {
        title: 'Capybara World',
        href: '/student/capybara-world',
        icon: PawPrint,
    },
    {
        title: 'My attendance',
        href: '/student/attendance',
        icon: CalendarCheck2,
    },
    {
        title: 'My grades',
        href: '/student/grades',
        icon: GraduationCap,
    },
    { title: 'My finances', href: '/student/finance', icon: WalletCards },
    {
        title: 'Announcements',
        href: '/student/announcements',
        icon: Megaphone,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const portals = [
        ...new Map(auth.roles.map((role) => [role.home, role])).values(),
    ];
    const items: NavItem[] = [
        ...portals.map((role) => ({
            title: role.home === '/student' ? 'Student dashboard' : role.label,
            href: role.home,
            icon: LayoutGrid,
        })),
        ...(auth.permissions.includes('users.manage')
            ? [
                  {
                      title: 'Acadex announcements',
                      href: '/admin/announcements',
                      icon: Megaphone,
                  },
                  {
                      title: 'Faculty assignment approvals',
                      href: '/admin/faculty-assignments',
                      icon: ClipboardList,
                  },
                  {
                      title: 'User management',
                      href: '/admin/users',
                      icon: ShieldCheck,
                  },
                  {
                      title: 'Capybara XP review',
                      href: '/admin/capybara-xp',
                      icon: Sparkles,
                  },
              ]
            : []),
        ...(auth.permissions.includes('academic.manage')
            ? [
                  {
                      title: 'Academic setup',
                      href: '/admin/academic',
                      icon: School,
                  },
              ]
            : []),
        ...(auth.permissions.includes('accounting.view')
            ? [
                  {
                      title: 'Finance ledger',
                      href: '/accounting/ledger',
                      icon: WalletCards,
                  },
                  {
                      title: 'OR management',
                      href: '/accounting/receipt-management',
                      icon: ReceiptText,
                  },
              ]
            : []),
        ...(auth.roles.some((role) =>
            ['registrar', 'school_administrator'].includes(role.value),
        )
            ? [
                  {
                      title: 'Student applications',
                      href: '/registrar/student-applications',
                      icon: ClipboardList,
                  },
                  {
                      title: 'Grade submissions',
                      href: '/registrar/grade-submissions',
                      icon: GraduationCap,
                  },
              ]
            : []),
        ...(auth.permissions.includes('settings.manage')
            ? [
                  {
                      title: 'School settings',
                      href: '/admin/settings',
                      icon: Settings,
                  },
              ]
            : []),
        ...(auth.roles.some((role) => role.value === 'super_administrator')
            ? [
                  {
                      title: 'Branding & CMS',
                      href: '/admin/branding',
                      icon: Settings,
                  },
              ]
            : []),
        ...(auth.permissions.includes('audit.view')
            ? [
                  {
                      title: 'Audit history',
                      href: '/admin/audit',
                      icon: ScrollText,
                  },
              ]
            : []),
        ...(auth.permissions.includes('student-portal.view')
            ? mainNavItems.slice(1)
            : []),
        ...(auth.permissions.includes('faculty.view')
            ? [
                  {
                      title: 'My classes',
                      href: '/faculty/classes',
                      icon: BookOpen,
                  },
                  {
                      title: 'Grading',
                      href: '/faculty/grades',
                      icon: ClipboardList,
                  },
                  {
                      title: 'Student Rewards',
                      href: '/faculty/xp-awards',
                      icon: Sparkles,
                  },
              ]
            : []),
        ...(auth.permissions.includes('department.view')
            ? [
                  {
                      title: 'Teaching assignments',
                      href: '/department/assignments',
                      icon: ClipboardList,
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
                <NavMain items={items} label="Acadex workspace" />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
