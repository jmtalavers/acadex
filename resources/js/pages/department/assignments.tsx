import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import DashboardLayout from '@/layouts/dashboard-layout';

type FacultyMember = { id: number; name: string; employee_number: string };
type Offering = {
    id: number;
    course: string;
    section: string;
    term: string | null;
    units: number;
    currentFaculty: string | null;
    loadByFaculty: Record<number, number>;
    pending: { name: string | null; requested_at: string | null } | null;
};
type DepartmentGroup = {
    id: number;
    name: string;
    code: string;
    faculty: FacultyMember[];
    offerings: Offering[];
};

export default function DepartmentAssignments({
    departments,
}: {
    departments: DepartmentGroup[];
}) {
    const [selected, setSelected] = useState<Record<number, string>>({});
    const [notes, setNotes] = useState<Record<number, string>>({});
    const [activeDepartment, setActiveDepartment] = useState<number>(
        departments[0]?.id ?? 0,
    );

    return (
        <>
            <Head title="Teaching assignments" />
            <main className="mx-auto max-w-6xl space-y-6 p-6">
                {departments.length === 0 ? (
                    <section className="rounded-2xl border border-amber-200 bg-amber-50 p-6">
                        <p className="text-sm font-semibold text-amber-900">
                            DEPARTMENT HEAD SETUP REQUIRED
                        </p>
                        <h1 className="mt-2 text-2xl font-semibold">
                            No department is assigned to your account
                        </h1>
                        <p className="mt-2 max-w-3xl text-sm leading-6 text-amber-950">
                            Ask the School Administrator or Registrar to open
                            Academic Setup, edit the department, and select your
                            account as its Department Head.
                        </p>
                    </section>
                ) : (
                    <>
                        <header>
                            <p className="text-sm font-semibold text-blue-700">
                                DEPARTMENT HEAD
                            </p>
                            <h1 className="mt-2 text-3xl font-semibold">
                                Teaching assignments
                            </h1>
                            <p className="mt-2 max-w-3xl text-muted-foreground">
                                Choose a department tab to review its sections
                                and active faculty.
                            </p>
                        </header>
                        <div className="rounded-xl border border-blue-100 bg-blue-50/60 p-4 text-sm leading-6 text-blue-950">
                            Registrar creates a closed section, the Department
                            Head proposes faculty, the School Administrator
                            approves, then the Registrar opens enrollment.
                        </div>
                        {departments.length > 1 && (
                            <div
                                role="tablist"
                                aria-label="Departments"
                                className="flex flex-wrap gap-2 border-b pb-3"
                            >
                                {departments.map((department) => (
                                    <button
                                        key={department.id}
                                        type="button"
                                        role="tab"
                                        aria-selected={
                                            activeDepartment === department.id
                                        }
                                        aria-controls={`department-panel-${department.id}`}
                                        tabIndex={
                                            activeDepartment === department.id
                                                ? 0
                                                : -1
                                        }
                                        onKeyDown={(event) => {
                                            const current =
                                                departments.findIndex(
                                                    (item) =>
                                                        item.id ===
                                                        activeDepartment,
                                                );
                                            const next =
                                                event.key === 'ArrowRight'
                                                    ? (current + 1) %
                                                      departments.length
                                                    : event.key === 'ArrowLeft'
                                                      ? (current -
                                                            1 +
                                                            departments.length) %
                                                        departments.length
                                                      : event.key === 'Home'
                                                        ? 0
                                                        : event.key === 'End'
                                                          ? departments.length -
                                                            1
                                                          : -1;
                                            if (next >= 0) {
                                                event.preventDefault();
                                                const nextDepartment =
                                                    departments[next];
                                                setActiveDepartment(
                                                    nextDepartment.id,
                                                );
                                                requestAnimationFrame(() =>
                                                    document
                                                        .getElementById(
                                                            `department-tab-${nextDepartment.id}`,
                                                        )
                                                        ?.focus(),
                                                );
                                            }
                                        }}
                                        onClick={() =>
                                            setActiveDepartment(department.id)
                                        }
                                        id={`department-tab-${department.id}`}
                                        className={`rounded-lg border px-4 py-2 text-sm font-medium transition-colors ${activeDepartment === department.id ? 'border-blue-600 bg-blue-600 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-blue-300 hover:bg-blue-50'}`}
                                    >
                                        {department.code}
                                        <span className="ml-2 text-xs opacity-80">
                                            {department.offerings.length}
                                        </span>
                                    </button>
                                ))}
                            </div>
                        )}
                        {departments.map(
                            (department) =>
                                department.id === activeDepartment && (
                                    <section
                                        key={department.id}
                                        id={`department-panel-${department.id}`}
                                        role="tabpanel"
                                        aria-label={`${department.name} teaching assignments`}
                                        className="space-y-4 rounded-2xl border border-blue-100 bg-blue-50/30 p-4 md:p-6"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-blue-100 pb-4">
                                            <div>
                                                <p className="text-xs font-semibold tracking-wide text-blue-700 uppercase">
                                                    Department {department.code}
                                                </p>
                                                <h2 className="mt-1 text-xl font-semibold">
                                                    {department.name}
                                                </h2>
                                            </div>
                                            <div className="flex gap-2 text-sm text-muted-foreground">
                                                <span className="rounded-full bg-white px-3 py-1">
                                                    {
                                                        department.offerings
                                                            .length
                                                    }{' '}
                                                    sections
                                                </span>
                                                <span className="rounded-full bg-white px-3 py-1">
                                                    {department.faculty.length}{' '}
                                                    active faculty
                                                </span>
                                            </div>
                                        </div>
                                        {department.offerings.length === 0 ? (
                                            <div className="rounded-xl border bg-white p-6 text-center text-muted-foreground">
                                                No subject sections have been
                                                prepared for {department.name}.
                                            </div>
                                        ) : (
                                            department.offerings.map(
                                                (offering) => (
                                                    <article
                                                        key={offering.id}
                                                        className="space-y-4 rounded-2xl border bg-white p-5 shadow-sm md:p-6"
                                                    >
                                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                                            <div>
                                                                <p className="text-xs font-semibold tracking-wide text-blue-700 uppercase">
                                                                    {
                                                                        offering.term
                                                                    }{' '}
                                                                    ·{' '}
                                                                    {
                                                                        offering.section
                                                                    }
                                                                </p>
                                                                <h3 className="mt-1 text-xl font-semibold">
                                                                    {
                                                                        offering.course
                                                                    }
                                                                </h3>
                                                                <p className="mt-1 text-sm text-muted-foreground">
                                                                    {
                                                                        offering.units
                                                                    }{' '}
                                                                    subject
                                                                    units
                                                                </p>
                                                            </div>
                                                            <div className="text-sm">
                                                                <span className="text-muted-foreground">
                                                                    Current
                                                                    faculty:{' '}
                                                                </span>
                                                                <span className="font-medium">
                                                                    {offering.currentFaculty ??
                                                                        'Unassigned'}
                                                                </span>
                                                            </div>
                                                        </div>
                                                        {offering.pending && (
                                                            <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950">
                                                                Awaiting
                                                                approval for{' '}
                                                                <strong>
                                                                    {
                                                                        offering
                                                                            .pending
                                                                            .name
                                                                    }
                                                                </strong>
                                                                {offering
                                                                    .pending
                                                                    .requested_at
                                                                    ? ` · submitted ${offering.pending.requested_at}`
                                                                    : ''}
                                                                . You may submit
                                                                a revised
                                                                proposal; the
                                                                current approved
                                                                assignment
                                                                remains active
                                                                until a new one
                                                                is approved.
                                                            </div>
                                                        )}
                                                        <div className="grid gap-3 md:grid-cols-[1fr_1fr_auto] md:items-end">
                                                            <label className="grid gap-2 text-sm font-medium">
                                                                Faculty member
                                                                <select
                                                                    aria-label={`Faculty for ${offering.course} ${offering.section}`}
                                                                    className="h-10 rounded-md border border-input bg-white px-3 font-normal"
                                                                    value={
                                                                        selected[
                                                                            offering
                                                                                .id
                                                                        ] ?? ''
                                                                    }
                                                                    onChange={(
                                                                        event,
                                                                    ) =>
                                                                        setSelected(
                                                                            (
                                                                                current,
                                                                            ) => ({
                                                                                ...current,
                                                                                [offering.id]:
                                                                                    event
                                                                                        .target
                                                                                        .value,
                                                                            }),
                                                                        )
                                                                    }
                                                                >
                                                                    <option value="">
                                                                        Select
                                                                        an
                                                                        active
                                                                        faculty
                                                                        member
                                                                    </option>
                                                                    {department.faculty.map(
                                                                        (
                                                                            person,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    person.id
                                                                                }
                                                                                value={
                                                                                    person.id
                                                                                }
                                                                            >
                                                                                {
                                                                                    person.name
                                                                                }{' '}
                                                                                ·{' '}
                                                                                {
                                                                                    person.employee_number
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                            </label>
                                                            <div className="rounded-lg bg-slate-50 p-3 text-sm">
                                                                <span className="font-medium">
                                                                    Term
                                                                    teaching
                                                                    load:
                                                                </span>
                                                                {selected[
                                                                    offering.id
                                                                ]
                                                                    ? ` ${offering.loadByFaculty[Number(selected[offering.id])] ?? 0} units currently assigned + ${offering.units} units if approved`
                                                                    : ' Select faculty to view current load.'}
                                                            </div>
                                                            <Button
                                                                disabled={
                                                                    !selected[
                                                                        offering
                                                                            .id
                                                                    ] ||
                                                                    department
                                                                        .faculty
                                                                        .length ===
                                                                        0
                                                                }
                                                                onClick={() =>
                                                                    router.post(
                                                                        `/department/assignments/${offering.id}`,
                                                                        {
                                                                            department_id:
                                                                                department.id,
                                                                            faculty_id:
                                                                                Number(
                                                                                    selected[
                                                                                        offering
                                                                                            .id
                                                                                    ],
                                                                                ),
                                                                            request_note:
                                                                                notes[
                                                                                    offering
                                                                                        .id
                                                                                ] ??
                                                                                '',
                                                                        },
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                Submit for
                                                                approval
                                                            </Button>
                                                        </div>
                                                        <label className="grid gap-2 text-sm font-medium">
                                                            Recommendation note
                                                            <span className="font-normal text-muted-foreground">
                                                                Optional:
                                                                explain
                                                                specialization
                                                                match, schedule
                                                                fit, or workload
                                                                considerations.
                                                            </span>
                                                            <Textarea
                                                                maxLength={2000}
                                                                placeholder="Add a short rationale for the approver"
                                                                value={
                                                                    notes[
                                                                        offering
                                                                            .id
                                                                    ] ?? ''
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setNotes(
                                                                        (
                                                                            current,
                                                                        ) => ({
                                                                            ...current,
                                                                            [offering.id]:
                                                                                event
                                                                                    .target
                                                                                    .value,
                                                                        }),
                                                                    )
                                                                }
                                                            />
                                                        </label>
                                                    </article>
                                                ),
                                            )
                                        )}
                                    </section>
                                ),
                        )}
                    </>
                )}
            </main>
        </>
    );
}

DepartmentAssignments.layout = (page: React.ReactNode) => (
    <DashboardLayout
        breadcrumbs={[
            { title: 'Department dashboard', href: '/dashboard' },
            { title: 'Teaching assignments', href: '/department/assignments' },
        ]}
    >
        {page}
    </DashboardLayout>
);
