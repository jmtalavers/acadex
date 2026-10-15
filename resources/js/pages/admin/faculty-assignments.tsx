import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import DashboardLayout from '@/layouts/dashboard-layout';

type Assignment = {
    id: number;
    course: string;
    department: string | null;
    section: string;
    term: string | null;
    units: number;
    currentFaculty: string | null;
    proposedFaculty: string | null;
    requestedBy: string | null;
    requestNote: string | null;
    createdAt: string | null;
};

export default function FacultyAssignments({
    requests,
}: {
    requests: Assignment[];
}) {
    const [reviewNotes, setReviewNotes] = useState<Record<number, string>>({});
    return (
        <>
            <Head title="Faculty assignment approvals" />
            <main className="mx-auto max-w-5xl space-y-6 p-6">
                <header>
                    <p className="text-sm font-semibold text-blue-700">
                        SCHOOL ADMINISTRATOR
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold">
                        Faculty assignment approvals
                    </h1>
                    <p className="mt-2 text-muted-foreground">
                        Review Department Head proposals before the Registrar
                        opens section enrollment.
                    </p>
                </header>
                {requests.length === 0 ? (
                    <div className="rounded-2xl border bg-white p-10 text-center">
                        <h2 className="font-semibold">No pending proposals</h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            New teaching assignments will appear here after
                            department review.
                        </p>
                        <Button
                            variant="outline"
                            className="mt-5"
                            onClick={() => router.visit('/dashboard')}
                        >
                            Back to dashboard
                        </Button>
                    </div>
                ) : (
                    requests.map((assignment) => (
                        <article
                            key={assignment.id}
                            className="space-y-4 rounded-2xl border bg-white p-5 shadow-sm md:p-6"
                        >
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <p className="text-xs font-semibold tracking-wide text-blue-700 uppercase">
                                        {assignment.department} ·{' '}
                                        {assignment.term}
                                    </p>
                                    <h2 className="mt-1 text-xl font-semibold">
                                        {assignment.course}
                                    </h2>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        Section {assignment.section} ·{' '}
                                        {assignment.units} units
                                    </p>
                                </div>
                                <div className="rounded-xl bg-slate-50 p-4 text-sm">
                                    <p>
                                        <span className="text-muted-foreground">
                                            Proposed faculty:{' '}
                                        </span>
                                        <strong>
                                            {assignment.proposedFaculty}
                                        </strong>
                                    </p>
                                    <p className="mt-2">
                                        <span className="text-muted-foreground">
                                            Department Head:{' '}
                                        </span>
                                        {assignment.requestedBy}
                                    </p>
                                    <p className="mt-1 text-muted-foreground">
                                        {assignment.createdAt}
                                    </p>
                                </div>
                            </div>
                            <p className="text-sm">
                                <span className="font-medium">
                                    Current approved faculty:{' '}
                                </span>
                                {assignment.currentFaculty ?? 'None'}
                            </p>
                            {assignment.requestNote ? (
                                <div className="rounded-lg border p-3 text-sm">
                                    <p className="font-medium">
                                        Department recommendation
                                    </p>
                                    <p className="mt-1 whitespace-pre-wrap text-muted-foreground">
                                        {assignment.requestNote}
                                    </p>
                                </div>
                            ) : null}
                            <label className="grid gap-2 text-sm font-medium">
                                Review note{' '}
                                <span className="font-normal text-muted-foreground">
                                    Optional for approval; sent to the
                                    Department Head if returned.
                                </span>
                                <Textarea
                                    maxLength={2000}
                                    value={reviewNotes[assignment.id] ?? ''}
                                    onChange={(event) =>
                                        setReviewNotes((current) => ({
                                            ...current,
                                            [assignment.id]: event.target.value,
                                        }))
                                    }
                                    placeholder="Reason or follow-up needed"
                                />
                            </label>
                            <div className="flex flex-wrap justify-end gap-2">
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        router.post(
                                            `/admin/faculty-assignments/${assignment.id}/reject`,
                                            {
                                                review_note:
                                                    reviewNotes[
                                                        assignment.id
                                                    ] ?? '',
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Return for revision
                                </Button>
                                <Button
                                    onClick={() =>
                                        router.post(
                                            `/admin/faculty-assignments/${assignment.id}/approve`,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Approve assignment
                                </Button>
                            </div>
                        </article>
                    ))
                )}
            </main>
        </>
    );
}

FacultyAssignments.layout = (page: React.ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
