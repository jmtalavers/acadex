import { Head, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CheckCircle2,
    ShieldCheck,
    Users,
} from 'lucide-react';
import {
    EmptyState,
    PageHeader,
    StatCard,
    StatusBadge,
} from '@/components/campus';
import { Badge } from '@/components/ui/badge';
import DashboardLayout from '@/layouts/dashboard-layout';
import AnnouncementImageCarousel, { type AnnouncementImage } from '@/components/announcement-image-carousel';

type Props = {
    portal: string;
    statistics: {
        users: number;
        active: number;
        verified: number;
        roles: number;
    } | null;
    registrationEnabled: boolean | null;
    announcements: {
        id: number;
        title: string;
        body: string;
        category: string;
        images: AnnouncementImage[];
    }[];
};
const portalNames: Record<string, string> = {
    admin: 'Administration',
    registrar: 'Registrar',
    faculty: 'Faculty',
    accounting: 'Accounting',
    department: 'Department Head',
};
export default function Workspace({
    portal,
    statistics,
    registrationEnabled,
    announcements,
}: Props) {
    const { auth } = usePage().props;
    return (
        <>
            <Head title={`${portalNames[portal]} dashboard`} />
            <DashboardLayout breadcrumbs={[{ title: portalNames[portal] ?? 'Dashboard', href: '/dashboard' }]}>
                <PageHeader
                    eyebrow={`${portalNames[portal]} / Overview`}
                    title={`Welcome back, ${auth.user.name.split(' ')[0]}.`}
                    description="Your campus updates and account overview."
                    actions={
                        <Badge variant="outline" className="px-3 py-2">
                            Foundation release
                        </Badge>
                    }
                />
                {statistics && (
                    <section
                        aria-label="Account statistics"
                        className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                    >
                        <StatCard
                            title="Total accounts"
                            value={statistics.users}
                            icon={Users}
                            description="Registered in Acadex"
                        />
                        <StatCard
                            title="Active accounts"
                            value={statistics.active}
                            icon={CheckCircle2}
                            description="Permitted to sign in"
                        />
                        <StatCard
                            title="Verified emails"
                            value={statistics.verified}
                            icon={ShieldCheck}
                            description="Completed email verification"
                        />
                        <StatCard
                            title="Institution roles"
                            value={statistics.roles}
                            icon={BookOpen}
                            description="Configured access profiles"
                        />
                    </section>
                )}
                {registrationEnabled !== null && (
                    <section className="rounded-xl border bg-card p-5">
                        <p className="mb-3 text-sm font-medium">Public registration</p>
                        <StatusBadge
                            active={registrationEnabled}
                            label={registrationEnabled ? 'Enabled by school' : 'Closed'}
                        />
                    </section>
                )}
                <section className="rounded-xl border bg-card">
                    <div className="border-b p-5">
                        <h2 className="text-lg font-semibold">
                            Campus announcements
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
                                    <AnnouncementImageCarousel images={notice.images} />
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
            </DashboardLayout>
        </>
    );
}
Workspace.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: '/dashboard' }],
};
