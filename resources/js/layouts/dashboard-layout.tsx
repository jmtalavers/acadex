import type { ReactNode } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import type { BreadcrumbItem } from '@/types';

export default function DashboardLayout({
    children,
    breadcrumbs = [],
}: {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
}) {
    return (
        <div className="mx-auto w-full max-w-7xl space-y-7 p-5 md:p-8">
            <Breadcrumbs breadcrumbs={breadcrumbs} />
            {children}
        </div>
    );
}
