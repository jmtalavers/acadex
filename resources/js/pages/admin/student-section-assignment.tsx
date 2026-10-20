import { Head, useForm } from '@inertiajs/react';
import { BookOpen, Users } from 'lucide-react';
import { PageHeader } from '@/components/campus';
import { Button } from '@/components/ui/button';
import DashboardLayout from '@/layouts/dashboard-layout';

type Section = {
    name: string;
    current: boolean;
    courses: {
        code: string;
        title: string;
        faculty: string;
        seats: string;
        full: boolean;
    }[];
};
type SubjectOption = {
    id: number;
    code: string;
    title: string;
    current: { offering_id: number; section: string; status: string } | null;
    offerings: {
        id: number;
        section: string;
        faculty: string;
        seats: string;
        full: boolean;
        open: boolean;
    }[];
};

export default function StudentSectionAssignment({
    student,
    term,
    sections,
    subjects,
    canAssign,
    setupMessage,
}: {
    student: {
        id: number;
        name: string;
        number: string;
        program: string;
        curriculum: string | null;
    };
    term: string | null;
    sections: Section[];
    subjects: SubjectOption[];
    canAssign: boolean;
    setupMessage: string | null;
}) {
    const form = useForm({ section: '' });
    const subjectForm = useForm<{ offering_ids: number[] }>({
        offering_ids: [],
    });

    function selectOffering(subject: SubjectOption, offeringId: number) {
        const otherSelections = subjectForm.data.offering_ids.filter(
            (id) => !subject.offerings.some((offering) => offering.id === id),
        );
        const alreadySelected =
            subjectForm.data.offering_ids.includes(offeringId);
        subjectForm.setData(
            'offering_ids',
            alreadySelected
                ? otherSelections
                : [...otherSelections, offeringId],
        );
    }

    return (
        <>
            <Head title={`Assign subjects · ${student.name}`} />
            <DashboardLayout
                breadcrumbs={[
                    { title: 'Administration', href: '/admin' },
                    { title: 'Academic setup', href: '/admin/academic' },
                    { title: 'Students', href: '/admin/academic/students' },
                    {
                        title: 'Assign enrollment',
                        href: '/admin/academic/students',
                    },
                ]}
            >
                <PageHeader
                    eyebrow="Registrar / Student records"
                    title="Assign student enrollment"
                    description="Choose a regular section for the full curriculum or assign an irregular student subject by subject."
                />

                <section className="rounded-2xl border bg-card p-5 shadow-sm">
                    <h2 className="font-semibold">{student.name}</h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {student.number} · {student.program}
                    </p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Curriculum: {student.curriculum ?? 'Not assigned'} ·
                        Term: {term ?? 'No current term'}
                    </p>
                </section>

                {setupMessage && (
                    <p
                        role="alert"
                        className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"
                    >
                        {setupMessage}
                    </p>
                )}

                {!setupMessage && (
                    <section className="space-y-4 rounded-2xl border border-blue-100 bg-white p-5 shadow-sm md:p-6">
                        <div>
                            <h2 className="text-xl font-semibold">
                                Irregular enrollment · assign subjects
                                individually
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Choose one section for each subject the student
                                needs this term. Different subjects can be
                                assigned to different sections. Only open
                                offerings with available seats can be selected.
                            </p>
                        </div>
                        {subjects.length === 0 ? (
                            <p className="rounded-xl bg-slate-50 p-4 text-sm text-muted-foreground">
                                There are no current-term subject offerings for
                                this student’s curriculum.
                            </p>
                        ) : (
                            <form
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    subjectForm.post(
                                        `/admin/academic/students/${student.id}/subjects`,
                                        { preserveScroll: true },
                                    );
                                }}
                                className="space-y-4"
                            >
                                <div className="grid gap-3 lg:grid-cols-2">
                                    {subjects.map((subject) => (
                                        <article
                                            key={subject.id}
                                            className="rounded-xl border p-4"
                                        >
                                            <h3 className="font-semibold">
                                                {subject.code} · {subject.title}
                                            </h3>
                                            {subject.current && (
                                                <p className="mt-1 text-xs font-medium text-emerald-700">
                                                    Currently in Section{' '}
                                                    {subject.current.section} (
                                                    {subject.current.status})
                                                    {subject.current.status !==
                                                    'completed'
                                                        ? ' · Select another section below to move the enrollment.'
                                                        : ''}
                                                </p>
                                            )}
                                            <div className="mt-3 space-y-2">
                                                {subject.offerings.map(
                                                    (offering) => {
                                                        const checked =
                                                            subjectForm.data.offering_ids.includes(
                                                                offering.id,
                                                            );
                                                        const disabled =
                                                            !canAssign ||
                                                            !offering.open ||
                                                            offering.full ||
                                                            offering.id ===
                                                                subject.current
                                                                    ?.offering_id ||
                                                            subject.current
                                                                ?.status ===
                                                                'completed';
                                                        return (
                                                            <label
                                                                key={
                                                                    offering.id
                                                                }
                                                                className={`flex items-start gap-3 rounded-lg border p-3 ${disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer hover:border-blue-300'} ${checked ? 'border-blue-500 bg-blue-50' : ''}`}
                                                            >
                                                                <input
                                                                    type="checkbox"
                                                                    disabled={
                                                                        disabled
                                                                    }
                                                                    checked={
                                                                        checked
                                                                    }
                                                                    onChange={() =>
                                                                        selectOffering(
                                                                            subject,
                                                                            offering.id,
                                                                        )
                                                                    }
                                                                    className="mt-1 accent-blue-600"
                                                                />
                                                                <span className="min-w-0 flex-1">
                                                                    <span className="block text-sm font-medium">
                                                                        Section{' '}
                                                                        {
                                                                            offering.section
                                                                        }
                                                                    </span>
                                                                    <span className="block text-xs text-muted-foreground">
                                                                        {
                                                                            offering.faculty
                                                                        }{' '}
                                                                        ·{' '}
                                                                        {
                                                                            offering.seats
                                                                        }{' '}
                                                                        seats
                                                                        {!offering.open
                                                                            ? ' · Enrollment closed'
                                                                            : offering.full
                                                                              ? ' · Full'
                                                                              : ''}
                                                                    </span>
                                                                </span>
                                                            </label>
                                                        );
                                                    },
                                                )}
                                            </div>
                                        </article>
                                    ))}
                                </div>
                                {subjectForm.errors.offering_ids && (
                                    <p
                                        role="alert"
                                        className="text-sm text-destructive"
                                    >
                                        {subjectForm.errors.offering_ids}
                                    </p>
                                )}
                                <div className="flex justify-end">
                                    <Button
                                        disabled={
                                            !canAssign ||
                                            subjectForm.data.offering_ids
                                                .length === 0 ||
                                            subjectForm.processing
                                        }
                                    >
                                        {subjectForm.processing
                                            ? 'Assigning subjects…'
                                            : `Assign ${subjectForm.data.offering_ids.length || ''} selected subject${subjectForm.data.offering_ids.length === 1 ? '' : 's'}`}
                                    </Button>
                                </div>
                            </form>
                        )}
                    </section>
                )}

                <div className="pt-2">
                    <h2 className="text-xl font-semibold">
                        Regular student section assignment
                    </h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        This option enrolls the student in all matching
                        curriculum subjects within one section.
                    </p>
                </div>
                {setupMessage ? null : sections.length === 0 ? (
                    <p className="rounded-xl border bg-card p-6 text-sm text-muted-foreground">
                        There are no current-term subject sections matching this
                        student’s curriculum.
                    </p>
                ) : (
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.post(
                                `/admin/academic/students/${student.id}/sections`,
                                { preserveScroll: true },
                            );
                        }}
                        className="space-y-4"
                    >
                        <div className="grid gap-4 lg:grid-cols-2">
                            {sections.map((section) => {
                                const full = section.courses.some(
                                    (course) => course.full,
                                );
                                return (
                                    <label
                                        key={section.name}
                                        className={`cursor-pointer rounded-2xl border bg-card p-5 shadow-sm transition ${form.data.section === section.name ? 'border-blue-500 ring-2 ring-blue-100' : 'hover:border-blue-300'} ${full ? 'opacity-70' : ''}`}
                                    >
                                        <div className="flex items-start gap-3">
                                            <input
                                                type="radio"
                                                name="section"
                                                value={section.name}
                                                disabled={full || !canAssign}
                                                checked={
                                                    form.data.section ===
                                                    section.name
                                                }
                                                onChange={() =>
                                                    form.setData(
                                                        'section',
                                                        section.name,
                                                    )
                                                }
                                                className="mt-1 accent-blue-600"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <h3 className="text-lg font-semibold">
                                                        Section {section.name}
                                                    </h3>
                                                    <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                                        <BookOpen className="size-3.5" />
                                                        {section.courses.length}{' '}
                                                        subjects
                                                    </span>
                                                </div>
                                                {section.current && (
                                                    <p className="mt-1 text-xs font-medium text-emerald-700">
                                                        Already assigned in this
                                                        section
                                                    </p>
                                                )}
                                                <ul className="mt-4 space-y-2 border-t pt-3 text-sm">
                                                    {section.courses.map(
                                                        (course) => (
                                                            <li
                                                                key={
                                                                    course.code
                                                                }
                                                                className="flex flex-wrap justify-between gap-x-3 gap-y-1"
                                                            >
                                                                <span>
                                                                    <strong>
                                                                        {
                                                                            course.code
                                                                        }
                                                                    </strong>{' '}
                                                                    ·{' '}
                                                                    {
                                                                        course.title
                                                                    }
                                                                    <span className="block text-xs text-muted-foreground">
                                                                        {
                                                                            course.faculty
                                                                        }
                                                                    </span>
                                                                </span>
                                                                <span
                                                                    className={`inline-flex items-center gap-1 text-xs ${course.full ? 'text-destructive' : 'text-muted-foreground'}`}
                                                                >
                                                                    <Users className="size-3" />
                                                                    {
                                                                        course.seats
                                                                    }
                                                                    {course.full
                                                                        ? ' · Full'
                                                                        : ''}
                                                                </span>
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            </div>
                                        </div>
                                    </label>
                                );
                            })}
                        </div>
                        {form.errors.section && (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {form.errors.section}
                            </p>
                        )}
                        <div className="flex justify-end">
                            <Button
                                disabled={
                                    !canAssign ||
                                    !form.data.section ||
                                    form.processing
                                }
                            >
                                {form.processing
                                    ? 'Assigning…'
                                    : 'Assign student to section'}
                            </Button>
                        </div>
                    </form>
                )}
            </DashboardLayout>
        </>
    );
}
