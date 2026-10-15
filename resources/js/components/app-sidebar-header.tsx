import { Breadcrumbs } from '@/components/breadcrumbs';
import { NotificationDropdown } from '@/components/campus';
import { ProfileDropdown } from '@/components/profile-dropdown';
import { ArrowLeft } from 'lucide-react';
import { router, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { notifications = [], unreadNotificationCount = 0 } = usePage()
        .props as {
        notifications?: {
            id: string;
            title: string;
            message: string;
            href: string;
            read: boolean;
        }[];
        unreadNotificationCount?: number;
    };
    const goBack = () => {
        if (window.history.length > 1) {
            window.history.back();
        } else {
            router.visit('/dashboard');
        }
    };
    return (
        <header className="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/50 bg-card px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4">
            <div className="flex items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <Button type="button" variant="ghost" size="sm" onClick={goBack} aria-label="Go back">
                    <ArrowLeft className="size-4" />
                    <span className="hidden sm:inline">Back</span>
                </Button>
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            <div className="flex items-center gap-2">
                <NotificationDropdown
                    notifications={notifications}
                    unreadCount={unreadNotificationCount}
                />
                <ProfileDropdown />
            </div>
        </header>
    );
}
