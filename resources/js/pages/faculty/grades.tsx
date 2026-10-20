import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    BookOpenCheck,
    Check,
    Clock3,
    Search,
    Send,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { PageHeader } from '@/components/campus';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import InputError from '@/components/input-error';
import DashboardLayout from '@/layouts/dashboard-layout';

const gradeOptions = [
    '1.00',
    '1.25',
    '1.50',
    '1.75',
    '2.00',
    '2.25',
    '2.50',
    '2.75',
    '3.00',
    '4.00',
    '5.00',
    'INC',
    'DRP',
];
const pageSize = 10;
type StudentGrade = {
    id: number;
    student_number: string | null;
    name: string | null;
    grade: string | null;
    published: boolean;
};
type GradeClass = {
    id: number;
    course: string;
    section: string;
    term: string | null;
    grade_status: 'draft' | 'submitted' | 'returned' | 'approved' | 'published';
    grade_review_note: string | null;
    students: StudentGrade[];
};

const statusText: Record<GradeClass['grade_status'], string> = {
    draft: 'Draft',
    returned: 'Returned',
    submitted: 'With Registrar',
    approved: 'Approved',
    published: 'Published',
};
const statusStyle: Record<GradeClass['grade_status'], string> = {
    draft: 'bg-slate-100 text-slate-700',
    returned: 'bg-amber-100 text-amber-800',
    submitted: 'bg-blue-100 text-blue-800',
    approved: 'bg-violet-100 text-violet-800',
    published: 'bg-emerald-100 text-emerald-800',
};

function GradeSheet({ item, active }: { item: GradeClass; active: boolean }) {
    const form = useForm({
        grades: item.students.map((student) => ({
            enrollment_id: student.id,
            final_grade: student.grade ?? '',
        })),
    });
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(0);
    const locked = ['submitted', 'approved', 'published'].includes(
        item.grade_status,
    );
    const complete =
        form.data.grades.length > 0 &&
        form.data.grades.every((grade) => grade.final_grade !== '');
    const total = form.data.grades.filter(
        (grade) => grade.final_grade !== '',
    ).length;
    const filtered = useMemo(
        () =>
            item.students.filter((student) =>
                `${student.name ?? ''} ${student.student_number ?? ''}`
                    .toLowerCase()
                    .includes(search.trim().toLowerCase()),
            ),
        [item.students, search],
    );
    const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
    const currentPage = Math.min(page, pageCount - 1);
    const visible = filtered.slice(
        currentPage * pageSize,
        (currentPage + 1) * pageSize,
    );
    const indexByEnrollment = new Map(
        form.data.grades.map((grade, index) => [grade.enrollment_id, index]),
    );

    return (
        <section
            hidden={!active}
            aria-hidden={!active}
            className="overflow-hidden rounded-2xl border bg-card shadow-sm"
        >
            <header className="flex flex-wrap items-start justify-between gap-4 border-b bg-muted/30 p-5">
                <div>
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="text-lg font-semibold">{item.course}</h2>
                        <span
                            className={`rounded-full px-2.5 py-1 text-xs font-semibold ${statusStyle[item.grade_status]}`}
                        >
                            {statusText[item.grade_status]}
                        </span>
                    </div>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Section {item.section} · {item.term ?? 'Academic term'}{' '}
                        · {total} of {item.students.length} grades entered
                    </p>
                </div>
                <Button asChild variant="outline">
                    <Link href={`/faculty/classes/${item.id}`}>
                        Open subject <ArrowRight className="ml-2 size-4" />
                    </Link>
                </Button>
            </header>
            {item.grade_review_note && item.grade_status === 'returned' && (
                <div className="border-b bg-amber-50 px-5 py-3 text-sm text-amber-950">
                    <strong>Registrar’s note:</strong> {item.grade_review_note}
                </div>
            )}
            {item.students.length === 0 ? (
                <p className="p-5 text-sm text-muted-foreground">
                    There are no enrolled students in this subject yet.
                </p>
            ) : (
                <>
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b p-4">
                        <div className="relative w-full max-w-sm">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(event) => {
                                    setSearch(event.target.value);
                                    setPage(0);
                                }}
                                placeholder="Find a student by name or ID"
                                className="pl-9"
                                aria-label="Search students"
                            />
                        </div>
                        <p className="text-sm text-muted-foreground">
                            Showing{' '}
                            {filtered.length ? currentPage * pageSize + 1 : 0}–
                            {Math.min(
                                (currentPage + 1) * pageSize,
                                filtered.length,
                            )}{' '}
                            of {filtered.length} students
                        </p>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[560px] text-left text-sm">
                            <thead className="border-b bg-background text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-5 py-3">Student</th>
                                    <th className="w-44 px-5 py-3">
                                        Final grade
                                    </th>
                                    <th className="px-5 py-3">Visibility</th>
                                </tr>
                            </thead>
                            <tbody>
                                {visible.map((student) => {
                                    const index =
                                        indexByEnrollment.get(student.id) ?? -1;
                                    return (
                                        <tr
                                            key={student.id}
                                            className="border-b last:border-0"
                                        >
                                            <td className="px-5 py-3">
                                                <p className="font-medium">
                                                    {student.name}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {student.student_number}
                                                </p>
                                            </td>
                                            <td className="px-5 py-3">
                                                <select
                                                    aria-label={`Final grade for ${student.name}`}
                                                    disabled={
                                                        locked ||
                                                        form.processing
                                                    }
                                                    value={
                                                        form.data.grades[index]
                                                            ?.final_grade ?? ''
                                                    }
                                                    onChange={(event) =>
                                                        form.setData(
                                                            'grades',
                                                            form.data.grades.map(
                                                                (
                                                                    grade,
                                                                    gradeIndex,
                                                                ) =>
                                                                    gradeIndex ===
                                                                    index
                                                                        ? {
                                                                              ...grade,
                                                                              final_grade:
                                                                                  event
                                                                                      .target
                                                                                      .value,
                                                                          }
                                                                        : grade,
                                                            ),
                                                        )
                                                    }
                                                    className="h-9 w-32 rounded-md border border-input bg-background px-2.5 disabled:opacity-60"
                                                >
                                                    <option value="">
                                                        Select grade
                                                    </option>
                                                    {gradeOptions.map(
                                                        (grade) => (
                                                            <option
                                                                key={grade}
                                                                value={grade}
                                                            >
                                                                {grade}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </td>
                                            <td className="px-5 py-3">
                                                {student.published ? (
                                                    <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-700">
                                                        <Check className="size-4" />
                                                        Visible to student
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                                        <Clock3 className="size-4" />
                                                        Hidden until published
                                                    </span>
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                                {filtered.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-5 py-10 text-center text-muted-foreground"
                                        >
                                            No students match your search.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <footer className="flex flex-wrap items-center justify-between gap-3 border-t p-4">
                        <div className="flex items-center gap-2">
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                disabled={currentPage === 0}
                                onClick={() =>
                                    setPage((value) => Math.max(0, value - 1))
                                }
                            >
                                <ArrowLeft className="mr-1 size-4" />
                                Previous
                            </Button>
                            <span className="px-1 text-xs text-muted-foreground">
                                Page {currentPage + 1} of {pageCount}
                            </span>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                disabled={currentPage >= pageCount - 1}
                                onClick={() =>
                                    setPage((value) =>
                                        Math.min(pageCount - 1, value + 1),
                                    )
                                }
                            >
                                Next
                                <ArrowRight className="ml-1 size-4" />
                            </Button>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={locked || form.processing}
                                onClick={() =>
                                    form.put(
                                        `/faculty/classes/${item.id}/grades`,
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <BookOpenCheck className="mr-2 size-4" />
                                Save all grades
                            </Button>
                            <Button
                                type="button"
                                disabled={
                                    locked || form.processing || !complete
                                }
                                onClick={() =>
                                    form.post(
                                        `/faculty/classes/${item.id}/grades/submit`,
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <Send className="mr-2 size-4" />
                                Forward grades to Registrar
                            </Button>
                        </div>
                    </footer>
                    {Object.keys(form.errors).length > 0 && (
                        <div className="px-5 pb-4">
                            <InputError
                                message={Object.values(form.errors)[0]}
                            />
                        </div>
                    )}
                    <div className="border-t bg-muted/20 px-4 py-3 text-xs text-muted-foreground">
                        Actions apply to the complete roster (
                        {item.students.length} students), including students not
                        shown on this page or filtered by search.
                    </div>
                </>
            )}
        </section>
    );
}

export default function FacultyGrades({ classes }: { classes: GradeClass[] }) {
    const [selected, setSelected] = useState(classes[0]?.id ?? 0);
    return (
        <>
            <Head title="Grading" />
            <main className="mx-auto max-w-7xl space-y-6 p-5 md:p-8">
                <PageHeader
                    eyebrow="Faculty portal / Academic records"
                    title="Grading by subject"
                    description="Choose a subject, search its roster, and enter grades. Save or forward the complete subject sheet in one action."
                />
                <div className="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-950">
                    <strong>Next step:</strong> The Registrar reviews your grade
                    sheet, may return it for correction, and approves it before
                    publishing grades to students.
                </div>
                {classes.length === 0 ? (
                    <section className="rounded-2xl border bg-card p-8 text-center">
                        <BookOpenCheck className="mx-auto size-8 text-blue-600" />
                        <h2 className="mt-3 font-semibold">
                            No assigned subjects
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Approved teaching assignments with student
                            enrollments will appear here.
                        </p>
                    </section>
                ) : (
                    <div className="grid items-start gap-5 lg:grid-cols-[280px_minmax(0,1fr)]">
                        <nav
                            aria-label="Assigned subjects"
                            className="rounded-2xl border bg-card p-3"
                        >
                            <p className="px-3 py-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                Your subjects · {classes.length}
                            </p>
                            <div className="space-y-1">
                                {classes.map((item) => {
                                    const filled = item.students.filter(
                                        (student) => student.grade !== null,
                                    ).length;
                                    return (
                                        <button
                                            type="button"
                                            key={item.id}
                                            onClick={() => setSelected(item.id)}
                                            aria-current={
                                                selected === item.id
                                                    ? 'page'
                                                    : undefined
                                            }
                                            className={`w-full rounded-xl px-3 py-3 text-left transition ${selected === item.id ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'}`}
                                        >
                                            <span className="block truncate text-sm font-semibold">
                                                {item.course}
                                            </span>
                                            <span
                                                className={`mt-1 block text-xs ${selected === item.id ? 'text-primary-foreground/80' : 'text-muted-foreground'}`}
                                            >
                                                {item.section} · {filled}/
                                                {item.students.length} graded
                                            </span>
                                            <span
                                                className={`mt-2 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ${selected === item.id ? 'bg-white/20 text-white' : statusStyle[item.grade_status]}`}
                                            >
                                                {statusText[item.grade_status]}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </nav>
                        <div className="min-w-0 space-y-4">
                            {classes.map((item) => (
                                <GradeSheet
                                    key={item.id}
                                    item={item}
                                    active={selected === item.id}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </main>
        </>
    );
}

FacultyGrades.layout = (page: React.ReactNode) => (
    <DashboardLayout
        breadcrumbs={[
            { title: 'Faculty dashboard', href: '/dashboard' },
            { title: 'Grading', href: '/faculty/grades' },
        ]}
    >
        {page}
    </DashboardLayout>
);
