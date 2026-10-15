import { Head, Link, router } from '@inertiajs/react';
import { ClipboardCheck, GraduationCap } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/campus';
import { Button } from '@/components/ui/button';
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
    students: StudentGrade[];
};

export default function FacultyGrades({ classes }: { classes: GradeClass[] }) {
    const [values, setValues] = useState<Record<number, string>>(() =>
        Object.fromEntries(
            classes.flatMap((item) =>
                item.students.map((student) => [
                    student.id,
                    student.grade ?? '',
                ]),
            ),
        ),
    );

    return (
        <>
            <Head title="Grading" />
            <main className="mx-auto max-w-6xl space-y-6 p-6">
                <PageHeader
                    eyebrow="Faculty portal / Academic records"
                    title="Grading"
                    description="Encode and review final grades for students in your assigned sections. Saved grades remain private until the Registrar publishes them."
                />
                <div className="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-950">
                    <strong>Grade workflow:</strong> Faculty encode and save
                    grades here. The Registrar checks and publishes the section
                    grades; students only see grades after publication. Editing
                    a published grade returns it to draft for review.
                </div>
                {classes.length === 0 ? (
                    <section className="rounded-2xl border bg-white p-8 text-center">
                        <GraduationCap className="mx-auto size-8 text-blue-600" />
                        <h2 className="mt-3 font-semibold">
                            No assigned sections
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Approved teaching assignments will appear here for
                            grade entry.
                        </p>
                    </section>
                ) : (
                    classes.map((item) => {
                        const graded = item.students.filter(
                            (student) => student.grade !== null,
                        ).length;
                        const published = item.students.filter(
                            (student) => student.published,
                        ).length;

                        return (
                            <section
                                key={item.id}
                                className="overflow-hidden rounded-2xl border bg-white shadow-sm"
                            >
                                <header className="flex flex-wrap items-center justify-between gap-4 border-b bg-slate-50/70 p-5">
                                    <div>
                                        <p className="text-xs font-semibold tracking-wide text-blue-700 uppercase">
                                            {item.section} ·{' '}
                                            {item.term ?? 'Term'}
                                        </p>
                                        <h2 className="mt-1 text-lg font-semibold">
                                            {item.course}
                                        </h2>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {graded} of {item.students.length}{' '}
                                            grades encoded · {published}{' '}
                                            published
                                        </p>
                                    </div>
                                    <Button asChild variant="outline">
                                        <Link
                                            href={`/faculty/classes/${item.id}`}
                                        >
                                            Open class
                                        </Link>
                                    </Button>
                                </header>
                                {item.students.length === 0 ? (
                                    <p className="p-5 text-sm text-muted-foreground">
                                        No enrolled students in this section.
                                    </p>
                                ) : (
                                    <div className="overflow-x-auto">
                                        <table className="w-full min-w-[680px] text-left text-sm">
                                            <thead className="border-b text-xs text-muted-foreground">
                                                <tr>
                                                    <th className="px-5 py-3">
                                                        Student
                                                    </th>
                                                    <th className="px-5 py-3">
                                                        Final grade
                                                    </th>
                                                    <th className="px-5 py-3">
                                                        Status
                                                    </th>
                                                    <th className="px-5 py-3">
                                                        Action
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {item.students.map(
                                                    (student) => (
                                                        <tr
                                                            key={student.id}
                                                            className="border-b last:border-0"
                                                        >
                                                            <td className="px-5 py-4">
                                                                <p className="font-medium">
                                                                    {
                                                                        student.name
                                                                    }
                                                                </p>
                                                                <p className="text-xs text-muted-foreground">
                                                                    {
                                                                        student.student_number
                                                                    }
                                                                </p>
                                                            </td>
                                                            <td className="px-5 py-4">
                                                                <select
                                                                    aria-label={`Final grade for ${student.name}`}
                                                                    value={
                                                                        values[
                                                                            student
                                                                                .id
                                                                        ] ?? ''
                                                                    }
                                                                    onChange={(
                                                                        event,
                                                                    ) =>
                                                                        setValues(
                                                                            (
                                                                                current,
                                                                            ) => ({
                                                                                ...current,
                                                                                [student.id]:
                                                                                    event
                                                                                        .target
                                                                                        .value,
                                                                            }),
                                                                        )
                                                                    }
                                                                    className="h-9 w-36 rounded-md border border-input bg-white px-3"
                                                                >
                                                                    <option value="">
                                                                        Select
                                                                        grade
                                                                    </option>
                                                                    {gradeOptions.map(
                                                                        (
                                                                            grade,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    grade
                                                                                }
                                                                                value={
                                                                                    grade
                                                                                }
                                                                            >
                                                                                {
                                                                                    grade
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                            </td>
                                                            <td className="px-5 py-4">
                                                                <span
                                                                    className={`inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium ${student.published ? 'bg-emerald-50 text-emerald-700' : student.grade ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600'}`}
                                                                >
                                                                    <ClipboardCheck className="size-3.5" />
                                                                    {student.published
                                                                        ? 'Published'
                                                                        : student.grade
                                                                          ? 'Draft'
                                                                          : 'Not encoded'}
                                                                </span>
                                                            </td>
                                                            <td className="px-5 py-4">
                                                                <Button
                                                                    size="sm"
                                                                    disabled={
                                                                        !values[
                                                                            student
                                                                                .id
                                                                        ]
                                                                    }
                                                                    onClick={() =>
                                                                        router.put(
                                                                            `/faculty/classes/${item.id}/enrollments/${student.id}/grade`,
                                                                            {
                                                                                final_grade:
                                                                                    values[
                                                                                        student
                                                                                            .id
                                                                                    ],
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    {student.grade
                                                                        ? 'Save changes'
                                                                        : 'Save grade'}
                                                                </Button>
                                                            </td>
                                                        </tr>
                                                    ),
                                                )}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </section>
                        );
                    })
                )}
            </main>
        </>
    );
}

FacultyGrades.layout = (page: React.ReactNode) => (
    <DashboardLayout breadcrumbs={[{ title: 'Faculty dashboard', href: '/dashboard' }, { title: 'Grading', href: '/faculty/grades' }]}>{page}</DashboardLayout>
);
