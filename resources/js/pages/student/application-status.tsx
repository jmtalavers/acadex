import { Head } from '@inertiajs/react';
import { ClipboardCheck, Clock3, XCircle } from 'lucide-react';
import { PageHeader } from '@/components/campus';
import DashboardLayout from '@/layouts/dashboard-layout';

export default function ApplicationStatus({
    application,
}: {
    application: {
        status: string;
        program: string;
        entryType: string;
        yearLevel: number;
        submittedAt: string;
        registrarNote: string | null;
    };
}) {
    const approved = application.status === 'approved';
    const rejected = application.status === 'rejected';
    const Icon = approved ? ClipboardCheck : rejected ? XCircle : Clock3;
    return (
        <DashboardLayout>
            <Head title="Application status" />
            <div className="mx-auto max-w-3xl space-y-6">
                <PageHeader
                    title="Student application"
                    description="Track your application and review any update from the Registrar."
                />
                <section className="rounded-xl border bg-card p-6">
                    <div className="flex items-start gap-4">
                        <div className="rounded-full bg-primary/10 p-3 text-primary">
                            <Icon />
                        </div>
                        <div>
                            <p className="font-semibold capitalize">
                                {application.status}
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {approved
                                    ? 'Your student record is active. You can now sign in to the student portal.'
                                    : rejected
                                      ? 'Your application was not approved. Read the Registrar’s note below.'
                                      : 'Your application is waiting for Registrar review. You can sign in again later to check its status.'}
                            </p>
                        </div>
                    </div>
                    <dl className="mt-6 grid gap-4 border-t pt-5 sm:grid-cols-2">
                        <div>
                            <dt className="text-sm text-muted-foreground">
                                Requested program
                            </dt>
                            <dd className="font-medium">
                                {application.program}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm text-muted-foreground">
                                Applicant type
                            </dt>
                            <dd className="font-medium">
                                {application.entryType}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm text-muted-foreground">
                                Requested year
                            </dt>
                            <dd className="font-medium">
                                Year {application.yearLevel}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm text-muted-foreground">
                                Submitted
                            </dt>
                            <dd className="font-medium">
                                {application.submittedAt}
                            </dd>
                        </div>
                    </dl>
                    {application.registrarNote && (
                        <div className="mt-5 rounded-lg bg-muted p-4">
                            <p className="text-sm font-medium">
                                Registrar’s note
                            </p>
                            <p className="mt-1 text-sm whitespace-pre-wrap text-muted-foreground">
                                {application.registrarNote}
                            </p>
                        </div>
                    )}
                </section>
            </div>
        </DashboardLayout>
    );
}
