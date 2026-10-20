import { Head, router, usePage } from '@inertiajs/react';
import { Check, ClipboardCheck, Send, Undo2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/campus';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import DashboardLayout from '@/layouts/dashboard-layout';

type GradeSubmission = {
    id: number;
    course: string;
    section: string;
    term: string | null;
    faculty: string;
    status: 'submitted' | 'returned' | 'approved' | 'published';
    submitted_at: string | null;
    review_note: string | null;
    students: {
        id: number;
        student_number: string | null;
        name: string | null;
        grade: string | null;
    }[];
};

export default function GradeSubmissions({
    submissions,
}: {
    submissions: {
        data: GradeSubmission[];
        links: { url: string | null; label: string; active: boolean }[];
    };
}) {
    const [notes, setNotes] = useState<Record<number, string>>({});
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    return (
        <>
            <Head title="Grade submissions" />
            <main className="mx-auto max-w-6xl space-y-6 p-5 md:p-8">
                <PageHeader
                    eyebrow="Registrar / Academic records"
                    title="Grade submissions"
                    description="Review grade sheets forwarded by faculty. Return corrections, approve complete sheets, and publish approved grades to students."
                />
                {submissions.data.length === 0 ? (
                    <section className="rounded-2xl border bg-card p-10 text-center">
                        <ClipboardCheck className="mx-auto size-9 text-blue-500" />
                        <h2 className="mt-3 font-semibold">
                            No grade sheets to review
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Faculty submissions will appear here for Registrar
                            review.
                        </p>
                    </section>
                ) : (
                    <div className="space-y-5">
                        {submissions.data.map((sheet) => (
                            <section
                                key={sheet.id}
                                className="overflow-hidden rounded-2xl border bg-card shadow-sm"
                            >
                                <header className="flex flex-wrap items-start justify-between gap-3 border-b bg-muted/30 p-5">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold">
                                                {sheet.course}
                                            </h2>
                                            <span className="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800 capitalize">
                                                {sheet.status}
                                            </span>
                                        </div>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            Section {sheet.section} ·{' '}
                                            {sheet.term ?? 'Academic term'} ·
                                            Submitted by {sheet.faculty}
                                            {sheet.submitted_at
                                                ? ` on ${sheet.submitted_at}`
                                                : ''}
                                        </p>
                                    </div>
                                    <span className="text-sm font-medium">
                                        {sheet.students.length} students
                                    </span>
                                </header>
                                {sheet.review_note && (
                                    <div className="border-b bg-amber-50 px-5 py-3 text-sm text-amber-950">
                                        <strong>Review note:</strong>{' '}
                                        {sheet.review_note}
                                    </div>
                                )}
                                <div className="overflow-x-auto">
                                    <table className="w-full min-w-[500px] text-left text-sm">
                                        <thead className="border-b text-xs tracking-wide text-muted-foreground uppercase">
                                            <tr>
                                                <th className="px-5 py-3">
                                                    Student
                                                </th>
                                                <th className="px-5 py-3">
                                                    Final grade
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {sheet.students.map((student) => (
                                                <tr
                                                    key={student.id}
                                                    className="border-b last:border-0"
                                                >
                                                    <td className="px-5 py-3">
                                                        <p className="font-medium">
                                                            {student.name}
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            {
                                                                student.student_number
                                                            }
                                                        </p>
                                                    </td>
                                                    <td className="px-5 py-3 font-semibold">
                                                        {student.grade ?? (
                                                            <span className="font-normal text-destructive">
                                                                Missing
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                                {sheet.status === 'submitted' && (
                                    <footer className="grid gap-4 border-t bg-muted/20 p-4 md:grid-cols-[1fr_auto_auto]">
                                        <div>
                                            <label
                                                htmlFor={`note-${sheet.id}`}
                                                className="mb-1 block text-xs font-medium"
                                            >
                                                Return note (required only when
                                                returning)
                                            </label>
                                            <Input
                                                id={`note-${sheet.id}`}
                                                value={notes[sheet.id] ?? ''}
                                                onChange={(event) =>
                                                    setNotes((current) => ({
                                                        ...current,
                                                        [sheet.id]:
                                                            event.target.value,
                                                    }))
                                                }
                                                placeholder="Explain what the faculty member needs to correct"
                                            />
                                            <InputError
                                                message={errors.review_note}
                                            />
                                        </div>
                                        <Button
                                            variant="outline"
                                            disabled={
                                                (notes[sheet.id] ?? '').trim()
                                                    .length < 5
                                            }
                                            onClick={() =>
                                                router.post(
                                                    `/registrar/grade-submissions/${sheet.id}/return`,
                                                    {
                                                        review_note:
                                                            notes[sheet.id],
                                                    },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <Undo2 className="mr-2 size-4" />
                                            Return to faculty
                                        </Button>
                                        <Button
                                            onClick={() =>
                                                router.post(
                                                    `/registrar/grade-submissions/${sheet.id}/approve`,
                                                    {
                                                        review_note:
                                                            notes[sheet.id] ??
                                                            '',
                                                    },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <Check className="mr-2 size-4" />
                                            Approve grade sheet
                                        </Button>
                                    </footer>
                                )}
                                {sheet.status === 'approved' && (
                                    <footer className="flex flex-wrap items-center justify-between gap-3 border-t bg-emerald-50/60 p-4">
                                        <p className="text-sm text-emerald-950">
                                            Approved. Grades remain hidden from
                                            students until you publish.
                                        </p>
                                        <Button
                                            onClick={() =>
                                                router.post(
                                                    `/registrar/grade-submissions/${sheet.id}/publish`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <Send className="mr-2 size-4" />
                                            Publish grades to students
                                        </Button>
                                    </footer>
                                )}
                            </section>
                        ))}
                    </div>
                )}
                <div className="flex flex-wrap gap-2">
                    {submissions.links.map((link) => (
                        <Button
                            key={link.label}
                            variant={link.active ? 'default' : 'outline'}
                            size="sm"
                            disabled={!link.url}
                            asChild={!!link.url}
                        >
                            {link.url ? (
                                <a
                                    href={link.url}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ) : (
                                <span
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            )}
                        </Button>
                    ))}
                </div>
            </main>
        </>
    );
}

GradeSubmissions.layout = (page: React.ReactNode) => (
    <DashboardLayout
        breadcrumbs={[
            { title: 'Registrar', href: '/registrar' },
            {
                title: 'Grade submissions',
                href: '/registrar/grade-submissions',
            },
        ]}
    >
        {page}
    </DashboardLayout>
);
