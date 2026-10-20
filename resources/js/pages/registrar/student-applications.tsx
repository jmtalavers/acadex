import { Head, useForm } from '@inertiajs/react';
import { ClipboardList } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/campus';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import DashboardLayout from '@/layouts/dashboard-layout';

type Application = {
    id: number;
    name: string;
    email: string;
    program: string;
    requested_program_id: number;
    entry_type: string;
    requested_year_level: number;
    contact_number: string | null;
    applicant_note: string | null;
    status: string;
    submitted_at: string;
};
type Program = { id: number; code: string; name: string };
type Curriculum = {
    id: number;
    program_id: number;
    code: string;
    name: string;
};

export default function StudentApplications({
    applications,
    programs,
    curricula,
}: {
    applications: {
        data: Application[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    programs: Program[];
    curricula: Curriculum[];
}) {
    const [editing, setEditing] = useState<number | null>(null);
    const [programId, setProgramId] = useState('');
    const approval = useForm({
        student_number: '',
        program_id: '',
        curriculum_id: '',
        year_level: '1',
        admission_date: '',
        registrar_note: '',
    });
    const rejection = useForm({ registrar_note: '' });
    return (
        <DashboardLayout>
            <Head title="Student applications" />
            <div className="space-y-6">
                <PageHeader
                    title="Student applications"
                    description="Review applicants, create their official student records, then assign their section or subjects."
                />
                {applications.data.length === 0 ? (
                    <div className="rounded-xl border bg-card p-10 text-center">
                        <ClipboardList className="mx-auto mb-3 text-muted-foreground" />
                        <p className="font-medium">No applications to review</p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            New public signup applications will appear here.
                        </p>
                    </div>
                ) : (
                    applications.data.map((app) => (
                        <article
                            key={app.id}
                            className="rounded-xl border bg-card p-5"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">
                                        {app.name}
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        {app.email} · Submitted{' '}
                                        {app.submitted_at}
                                    </p>
                                    <p className="mt-2 text-sm">
                                        {app.program} ·{' '}
                                        {app.entry_type.replace('_', ' ')} ·
                                        Requested year{' '}
                                        {app.requested_year_level}
                                    </p>
                                    {app.contact_number && (
                                        <p className="text-sm text-muted-foreground">
                                            Contact: {app.contact_number}
                                        </p>
                                    )}
                                    {app.applicant_note && (
                                        <p className="mt-2 rounded bg-muted p-3 text-sm">
                                            {app.applicant_note}
                                        </p>
                                    )}
                                </div>
                                <span className="rounded-full bg-muted px-3 py-1 text-xs capitalize">
                                    {app.status}
                                </span>
                            </div>
                            {app.status === 'pending' && (
                                <div className="mt-5 flex flex-wrap gap-3">
                                    <Button
                                        variant="default"
                                        onClick={() => {
                                            setEditing(
                                                editing === app.id
                                                    ? null
                                                    : app.id,
                                            );
                                            setProgramId(
                                                String(
                                                    app.requested_program_id,
                                                ),
                                            );
                                            approval.setData({
                                                student_number: '',
                                                program_id: String(
                                                    app.requested_program_id,
                                                ),
                                                curriculum_id: '',
                                                year_level: String(
                                                    app.requested_year_level,
                                                ),
                                                admission_date: '',
                                                registrar_note: '',
                                            });
                                        }}
                                    >
                                        Approve & create student record
                                    </Button>
                                    <form
                                        className="flex min-w-[min(100%,32rem)] flex-1 gap-2"
                                        onSubmit={(event) => {
                                            event.preventDefault();
                                            rejection.post(
                                                `/registrar/student-applications/${app.id}/reject`,
                                            );
                                        }}
                                    >
                                        <Input
                                            aria-label="Reason for rejection"
                                            value={
                                                rejection.data.registrar_note
                                            }
                                            onChange={(event) =>
                                                rejection.setData(
                                                    'registrar_note',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Reason if rejecting (required)"
                                        />
                                        <Button
                                            variant="outline"
                                            disabled={
                                                rejection.processing ||
                                                rejection.data.registrar_note.trim()
                                                    .length < 5
                                            }
                                        >
                                            Reject
                                        </Button>
                                    </form>
                                    <InputError
                                        message={
                                            rejection.errors.registrar_note
                                        }
                                    />
                                    {editing === app.id && (
                                        <form
                                            className="grid w-full gap-4 rounded-lg bg-muted/40 p-4 sm:grid-cols-2"
                                            onSubmit={(event) => {
                                                event.preventDefault();
                                                approval.post(
                                                    `/registrar/student-applications/${app.id}/approve`,
                                                );
                                            }}
                                        >
                                            <div className="grid gap-2">
                                                <Label>Student number</Label>
                                                <Input
                                                    required
                                                    value={
                                                        approval.data
                                                            .student_number
                                                    }
                                                    onChange={(event) =>
                                                        approval.setData(
                                                            'student_number',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        approval.errors
                                                            .student_number
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Program</Label>
                                                <select
                                                    required
                                                    className="h-10 rounded-md border bg-background px-3"
                                                    value={programId}
                                                    onChange={(event) => {
                                                        setProgramId(
                                                            event.target.value,
                                                        );
                                                        approval.setData(
                                                            (data) => ({
                                                                ...data,
                                                                program_id:
                                                                    event.target
                                                                        .value,
                                                                curriculum_id:
                                                                    '',
                                                            }),
                                                        );
                                                    }}
                                                >
                                                    <option value="">
                                                        Select program
                                                    </option>
                                                    {programs.map((program) => (
                                                        <option
                                                            key={program.id}
                                                            value={program.id}
                                                        >
                                                            {program.code} ·{' '}
                                                            {program.name}
                                                        </option>
                                                    ))}
                                                </select>
                                                <InputError
                                                    message={
                                                        approval.errors
                                                            .program_id
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>
                                                    Published curriculum
                                                </Label>
                                                <select
                                                    required
                                                    className="h-10 rounded-md border bg-background px-3"
                                                    value={
                                                        approval.data
                                                            .curriculum_id
                                                    }
                                                    onChange={(event) =>
                                                        approval.setData(
                                                            'curriculum_id',
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        Select curriculum
                                                    </option>
                                                    {curricula
                                                        .filter(
                                                            (item) =>
                                                                String(
                                                                    item.program_id,
                                                                ) === programId,
                                                        )
                                                        .map((item) => (
                                                            <option
                                                                key={item.id}
                                                                value={item.id}
                                                            >
                                                                {item.code} ·{' '}
                                                                {item.name}
                                                            </option>
                                                        ))}
                                                </select>
                                                <InputError
                                                    message={
                                                        approval.errors
                                                            .curriculum_id
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Year level</Label>
                                                <Input
                                                    type="number"
                                                    min="1"
                                                    max="10"
                                                    required
                                                    value={
                                                        approval.data.year_level
                                                    }
                                                    onChange={(event) =>
                                                        approval.setData(
                                                            'year_level',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        approval.errors
                                                            .year_level
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Admission date</Label>
                                                <Input
                                                    type="date"
                                                    max={new Date()
                                                        .toISOString()
                                                        .slice(0, 10)}
                                                    value={
                                                        approval.data
                                                            .admission_date
                                                    }
                                                    onChange={(event) =>
                                                        approval.setData(
                                                            'admission_date',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        approval.errors
                                                            .admission_date
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>
                                                    Note for applicant{' '}
                                                    <span className="text-muted-foreground">
                                                        (optional)
                                                    </span>
                                                </Label>
                                                <Input
                                                    value={
                                                        approval.data
                                                            .registrar_note
                                                    }
                                                    onChange={(event) =>
                                                        approval.setData(
                                                            'registrar_note',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        approval.errors
                                                            .registrar_note
                                                    }
                                                />
                                            </div>
                                            <p className="text-sm text-muted-foreground sm:col-span-2">
                                                After approval, assign a regular
                                                student to a section, or assign
                                                an irregular student to
                                                individual subject offerings in
                                                Academic Setup.
                                            </p>
                                            <Button
                                                disabled={approval.processing}
                                            >
                                                Approve application
                                            </Button>
                                        </form>
                                    )}
                                </div>
                            )}
                        </article>
                    ))
                )}
                <div className="flex flex-wrap gap-2">
                    {applications.links.map((link) => (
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
            </div>
        </DashboardLayout>
    );
}
