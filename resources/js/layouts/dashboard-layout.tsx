import type { ReactNode } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import type { BreadcrumbItem } from '@/types';

export default function DashboardLayout({
    children,
    breadcrumbs = [],
    fullBleed = false,
}: {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
    fullBleed?: boolean;
}) {
    return (
        <div className={fullBleed ? 'w-full' : 'mx-auto w-full max-w-7xl space-y-7 p-5 md:p-8'}>
            {!fullBleed && <Breadcrumbs breadcrumbs={breadcrumbs} />}
            {children}
        </div>
    );
}
