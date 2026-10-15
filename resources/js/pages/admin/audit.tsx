import { Head } from '@inertiajs/react';
import { DataTable, PageHeader, Pagination } from '@/components/campus';
import type { Paginated } from '@/components/campus';
import DashboardLayout from '@/layouts/dashboard-layout';

type Entry = {
    id: number;
    actor: string;
    event: string;
    subject: string;
    reason: string;
    metadata: Record<string, unknown>;
    created_at: string;
};
const events: Record<string, string> = {
    'user.access.updated': 'Account access changed',
    'school.registration.updated': 'Registration policy changed',
    'user.bootstrap': 'Initial administrator created',
};
export default function Audit({ entries }: { entries: Paginated<Entry> }) {
    return (
        <>
            <Head title="Audit history" />
            <DashboardLayout>
                <PageHeader
                    eyebrow="Administration / Accountability"
                    title="Audit history"
                    description="A read-only record of account access and school registration changes. Times are shown in Asia/Manila."
                />
                <section className="overflow-hidden rounded-xl border bg-card">
                    <DataTable
                        caption="Access and settings audit history"
                        rows={entries.data}
                        empty="No access changes recorded"
                        columns={[
                            {
                                key: 'time',
                                label: 'Time (Manila)',
                                render: (entry) => (
                                    <span className="whitespace-nowrap text-muted-foreground">
                                        {new Date(
                                            entry.created_at,
                                        ).toLocaleString('en-PH', {
                                            timeZone: 'Asia/Manila',
                                            dateStyle: 'medium',
                                            timeStyle: 'short',
                                        })}
                                    </span>
                                ),
                            },
                            {
                                key: 'actor',
                                label: 'Actor',
                                render: (entry) => entry.actor,
                            },
                            {
                                key: 'event',
                                label: 'Change',
                                render: (entry) => (
                                    <div>
                                        <p className="font-medium">
                                            {events[entry.event] ?? entry.event}
                                        </p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {entry.subject}
                                        </p>
                                    </div>
                                ),
                            },
                            {
                                key: 'reason',
                                label: 'Reason and details',
                                render: (entry) => (
                                    <div className="max-w-lg">
                                        <p>{entry.reason}</p>
                                        <details className="mt-2 text-xs text-muted-foreground">
                                            <summary className="cursor-pointer">
                                                View recorded values
                                            </summary>
                                            <pre className="mt-2 overflow-x-auto whitespace-pre-wrap">
                                                {JSON.stringify(
                                                    entry.metadata,
                                                    null,
                                                    2,
                                                )}
                                            </pre>
                                        </details>
                                    </div>
                                ),
                            },
                        ]}
                    />
                    <Pagination page={entries} />
                </section>
            </DashboardLayout>
        </>
    );
}
Audit.layout = {
    breadcrumbs: [
        { title: 'Administration', href: '/admin' },
        { title: 'Audit history', href: '/admin/audit' },
    ],
};
