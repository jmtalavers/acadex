import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowUpRight,
    BookOpen,
    BookOpenCheck,
    ClipboardList,
    GraduationCap,
    School,
    ShieldCheck,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { EmptyState, PageHeader, StatusBadge } from '@/components/campus';
import { Badge } from '@/components/ui/badge';
import DashboardLayout from '@/layouts/dashboard-layout';
import AnnouncementImageCarousel, {
    type AnnouncementImage,
} from '@/components/announcement-image-carousel';

type QuickView = {
    title: string;
    value: number | string;
    description: string;
    icon: string;
};
type QuickLink = { title: string; description: string; href: string };
const icons: Record<string, LucideIcon> = {
    users: Users,
    graduation: GraduationCap,
    book: BookOpen,
    clipboard: ClipboardList,
    school: School,
    security: ShieldCheck,
};
const portalNames: Record<string, string> = {
    admin: 'Administration',
    registrar: 'Registrar',
    faculty: 'Faculty',
    accounting: 'Accounting',
    department: 'Department Head',
};
const quickViewTone = (title: string, value: string | number) => {
    const key = title.toLowerCase();
    const numericValue =
        typeof value === 'number'
            ? value
            : Number(value.replace(/[^0-9.-]/g, ''));
    const hasValue = Number.isFinite(numericValue) && numericValue > 0;
    if (key.includes('overdue') || key.includes('outstanding balance'))
        return hasValue ? 'danger' : 'success';
    if (
        key.includes('collected') ||
        key.includes('paid') ||
        key.includes('active students')
    )
        return 'success';
    if (
        key.includes('pending') ||
        key.includes('proposal') ||
        key.includes('review') ||
        key.includes('unassigned') ||
        key.includes('open student bills')
    )
        return hasValue ? 'warning' : 'success';
    return 'info';
};
const quickViewTones = {
    info: 'border-blue-200 bg-blue-50/70 dark:border-blue-900 dark:bg-blue-950/30',
    success:
        'border-emerald-200 bg-emerald-50/70 dark:border-emerald-900 dark:bg-emerald-950/30',
    warning:
        'border-amber-200 bg-amber-50/70 dark:border-amber-900 dark:bg-amber-950/30',
    danger: 'border-rose-200 bg-rose-50/70 dark:border-rose-900 dark:bg-rose-950/30',
};
const quickViewValueTones = {
    info: 'text-blue-900 dark:text-blue-100',
    success: 'text-emerald-900 dark:text-emerald-100',
    warning: 'text-amber-950 dark:text-amber-100',
    danger: 'text-rose-900 dark:text-rose-100',
};

type Props = {
    portal: string;
    quickViews: QuickView[];
    quickLinks: QuickLink[];
    financeNotice: string | null;
    registrationEnabled: boolean | null;
    announcements: {
        id: number;
        title: string;
        body: string;
        category: string;
        images: AnnouncementImage[];
    }[];
};

export default function Workspace({
    portal,
    quickViews,
    quickLinks,
    financeNotice,
    registrationEnabled,
    announcements,
}: Props) {
    const { auth } = usePage().props;
    const portalName = portalNames[portal] ?? 'Dashboard';
    return (
        <>
            <Head title={`${portalName} dashboard`} />
            <DashboardLayout
                breadcrumbs={[{ title: portalName, href: '/dashboard' }]}
            >
                <div className="space-y-7">
                    <PageHeader
                        eyebrow={`${portalName} / Overview`}
                        title={`Welcome back, ${auth.user.name.split(' ')[0]}.`}
                        description="Here is a quick view of the work and records relevant to your role."
                    />
                    <section
                        aria-label={`${portalName} quick views`}
                        className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                    >
                        {quickViews.map((view) => {
                            const Icon = icons[view.icon] ?? BookOpenCheck;
                            const tone = quickViewTone(view.title, view.value);
                            return (
                                <article
                                    key={view.title}
                                    className={`rounded-xl border p-5 shadow-sm ${quickViewTones[tone]}`}
                                >
                                    <div className="flex items-center justify-between">
                                        <h2 className="text-sm text-muted-foreground">
                                            {view.title}
                                        </h2>
                                        <Icon
                                            className={`size-4 ${quickViewValueTones[tone]}`}
                                        />
                                    </div>
                                    <p
                                        className={`mt-4 text-3xl font-semibold tabular-nums ${quickViewValueTones[tone]}`}
                                    >
                                        {view.value}
                                    </p>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        {view.description}
                                    </p>
                                </article>
                            );
                        })}
                    </section>
                    {financeNotice && (
                        <aside className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                            <strong>Finance dashboard:</strong> {financeNotice}
                        </aside>
                    )}
                    {quickLinks.length > 0 && (
                        <section aria-label="Quick actions">
                            <h2 className="mb-3 text-lg font-semibold">
                                Quick actions
                            </h2>
                            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                {quickLinks.map((item) => (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        className="group flex items-start justify-between gap-3 rounded-xl border bg-card p-4 transition hover:border-primary/40 hover:shadow-sm"
                                    >
                                        <span>
                                            <span className="block font-medium">
                                                {item.title}
                                            </span>
                                            <span className="mt-1 block text-sm text-muted-foreground">
                                                {item.description}
                                            </span>
                                        </span>
                                        <ArrowUpRight className="mt-0.5 size-4 shrink-0 text-muted-foreground transition group-hover:text-primary" />
                                    </Link>
                                ))}
                            </div>
                        </section>
                    )}
                    {registrationEnabled !== null && (
                        <section className="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-card p-5">
                            <div>
                                <p className="font-medium">
                                    Public student applications
                                </p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Visitors can apply; the Registrar must
                                    review each application.
                                </p>
                            </div>
                            <StatusBadge
                                active={registrationEnabled}
                                label={registrationEnabled ? 'Open' : 'Closed'}
                            />
                        </section>
                    )}
                    <section className="rounded-xl border bg-card">
                        <div className="border-b p-5">
                            <h2 className="text-lg font-semibold">
                                Acadex announcements
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Current notices published by your institution.
                            </p>
                        </div>
                        {announcements.length ? (
                            <div className="divide-y">
                                {announcements.map((notice) => (
                                    <article key={notice.id} className="p-5">
                                        <Badge variant="outline">
                                            {notice.category}
                                        </Badge>
                                        <h3 className="mt-3 font-medium">
                                            {notice.title}
                                        </h3>
                                        <p className="mt-2 text-sm whitespace-pre-wrap text-muted-foreground">
                                            {notice.body}
                                        </p>
                                        <AnnouncementImageCarousel
                                            images={notice.images}
                                        />
                                    </article>
                                ))}
                            </div>
                        ) : (
                            <EmptyState
                                title="No current announcements"
                                description="Published notices will appear here when available."
                            />
                        )}
                    </section>
                </div>
            </DashboardLayout>
        </>
    );
}

Workspace.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: '/dashboard' }],
};
