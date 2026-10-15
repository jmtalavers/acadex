import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { FloatingChat } from '@/components/floating-chat';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <a
                href="#main-content"
                className="sr-only z-50 rounded bg-primary p-3 text-primary-foreground focus:not-sr-only focus:absolute"
            >
                Skip to content
            </a>
            <AppSidebar />
            <AppContent
                id="main-content"
                variant="sidebar"
                className="min-w-0 overflow-x-clip"
            >
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {children}
                <FloatingChat />
            </AppContent>
        </AppShell>
    );
}
