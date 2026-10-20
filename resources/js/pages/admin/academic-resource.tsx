import { Head, Link, router, useForm } from '@inertiajs/react';
import { Download, Plus, Search, Trash2, Upload } from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import {
    ConfirmDialog,
    EmptyState,
    PageHeader,
    Pagination,
    type Paginated,
} from '@/components/campus';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import DashboardLayout from '@/layouts/dashboard-layout';

type ProgramYear = { program_id: string; year_level: number };
type Option = {
    value: string;
    label: string;
    program_id?: string | null;
    year_level?: number | null;
    program_years?: ProgramYear[];
};
type Field = {
    key: string;
    label: string;
    type: string;
    required?: boolean;
    options?: Option[];
};
type RecordRow = {
    id: number;
    values: Record<string, string>;
    summary: Record<string, string>;
};
type Props = {
    resource: string;
    title: string;
    fields: Field[];
    summary: string[];
    records: Paginated<RecordRow>;
    filters: { search: string; status: string };
};

function Editor({
    title,
    fields,
    row,
    resource,
    close,
}: {
    title: string;
    fields: Field[];
    row: RecordRow | null;
    resource: string;
    close: () => void;
}) {
    const initial = useMemo(
        () =>
            Object.fromEntries(
                fields.map((field) => [
                    field.key,
                    row?.values[field.key] ??
                        (field.key === 'meeting_days'
                            ? ''
                            : field.type === 'select'
                              ? (field.options?.[0]?.value ?? '')
                              : field.type === 'number'
                                ? '0'
                                : ''),
                ]),
            ),
        [fields, row],
    );
    const form = useForm<Record<string, string>>(initial);
    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) close();
            }}
        >
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {row
                            ? `Edit ${title.toLowerCase()}`
                            : `Add ${title.toLowerCase()}`}
                    </DialogTitle>
                    <DialogDescription>
                        Changes are saved to the academic database.
                    </DialogDescription>
                </DialogHeader>
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        const options = {
                            preserveScroll: true,
                            onSuccess: close,
                        };
                        if (row) {
                            form.put(
                                `/admin/academic/${resource}/${row.id}`,
                                options,
                            );
                        } else {
                            form.post(`/admin/academic/${resource}`, options);
                        }
                    }}
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {fields.map((field) => {
                        const courseOption = fields
                            .find((item) => item.key === 'course_id')
                            ?.options?.find(
                                (option) =>
                                    option.value === form.data.course_id,
                            );
                        const programYears = courseOption?.program_years;
                        const sectionOptions =
                            field.key === 'section' && form.data.course_id
                                ? field.options?.filter(
                                      (option) =>
                                          option.program_id === null ||
                                          !option.program_id ||
                                          programYears?.some(
                                              (pair) =>
                                                  pair.program_id ===
                                                      option.program_id &&
                                                  pair.year_level ===
                                                      option.year_level,
                                          ),
                                  )
                                : field.options;

                        return (
                            <div
                                key={field.key}
                                className={`space-y-2 ${field.type === 'textarea' ? 'sm:col-span-2' : ''}`}
                            >
                                <Label htmlFor={`field-${field.key}`}>
                                    {field.label}
                                    {field.required && (
                                        <span aria-hidden="true"> *</span>
                                    )}
                                </Label>
                                {field.type === 'select' ||
                                field.type === 'section' ||
                                field.type === 'relation' ? (
                                    <select
                                        id={`field-${field.key}`}
                                        required={field.required}
                                        disabled={
                                            field.key === 'section' &&
                                            !form.data.course_id
                                        }
                                        value={form.data[field.key] ?? ''}
                                        onChange={(event) => {
                                            if (field.key === 'course_id') {
                                                form.setData((data) => ({
                                                    ...data,
                                                    course_id:
                                                        event.target.value,
                                                    section: '',
                                                }));
                                            } else {
                                                form.setData(
                                                    field.key,
                                                    event.target.value,
                                                );
                                            }
                                        }}
                                        className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <option value="">
                                            Choose {field.label.toLowerCase()}
                                        </option>
                                        {sectionOptions?.map((option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                ) : field.type === 'textarea' ? (
                                    <textarea
                                        id={`field-${field.key}`}
                                        required={field.required}
                                        value={form.data[field.key] ?? ''}
                                        onChange={(event) =>
                                            form.setData(
                                                field.key,
                                                event.target.value,
                                            )
                                        }
                                        rows={3}
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                ) : (
                                    <Input
                                        id={`field-${field.key}`}
                                        required={field.required}
                                        type={field.type}
                                        min={
                                            field.type === 'number'
                                                ? '0'
                                                : undefined
                                        }
                                        step={
                                            field.type === 'number'
                                                ? field.key.includes('units') ||
                                                  field.key.includes('hours')
                                                    ? '0.1'
                                                    : '1'
                                                : undefined
                                        }
                                        value={form.data[field.key] ?? ''}
                                        onChange={(event) =>
                                            form.setData(
                                                field.key,
                                                event.target.value,
                                            )
                                        }
                                    />
                                )}
                                {field.type === 'section' &&
                                    !field.options?.length && (
                                        <p className="text-xs text-amber-700">
                                            Add a section in Academic Setup →
                                            Sections first.
                                        </p>
                                    )}
                                {field.type === 'section' &&
                                    field.options?.length &&
                                    form.data.course_id &&
                                    !sectionOptions?.length && (
                                        <p className="text-xs text-amber-700">
                                            No matching section. Add this
                                            subject to a published curriculum
                                            and create a section for its program
                                            and year level.
                                        </p>
                                    )}
                                {form.errors[field.key] && (
                                    <p
                                        role="alert"
                                        className="text-sm text-destructive"
                                    >
                                        {form.errors[field.key]}
                                    </p>
                                )}
                            </div>
                        );
                    })}
                    {form.errors.record && (
                        <p
                            role="alert"
                            className="text-sm text-destructive sm:col-span-2"
                        >
                            {form.errors.record}
                        </p>
                    )}
                    <div className="flex justify-end gap-2 border-t pt-4 sm:col-span-2">
                        <Button type="button" variant="outline" onClick={close}>
                            Cancel
                        </Button>
                        <Button disabled={form.processing}>
                            {form.processing ? 'Saving…' : 'Save record'}
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function AcademicResource({
    resource,
    title,
    fields,
    summary,
    records,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [editing, setEditing] = useState<RecordRow | null | undefined>(
        undefined,
    );
    const [deleting, setDeleting] = useState<RecordRow | null>(null);
    const migration = useForm<{ file: File | null; default_password: string }>({
        file: null,
        default_password: '',
    });
    const statusOptions = [
        { value: '', label: 'All statuses' },
        ...[
            'active',
            'inactive',
            'archived',
            'draft',
            'published',
            'open',
            'closed',
            'on_leave',
            'graduated',
            'withdrawn',
            'resigned',
            'retired',
        ].map((value) => ({
            value,
            label: value
                .replaceAll('_', ' ')
                .replace(/\b\w/g, (char) => char.toUpperCase()),
        })),
    ];
    const heading = (key: string) =>
        fields.find((field) => field.key === key)?.label ??
        key.replaceAll('_', ' ');
    return (
        <>
            <Head title={title} />
            <DashboardLayout>
                <PageHeader
                    eyebrow="Registrar / Academic setup"
                    title={title}
                    description={`Search, organize, and maintain ${title.toLowerCase()} for your institution.`}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {resource === 'students' && (
                                <>
                                    <Button variant="outline" asChild>
                                        <a href="/admin/academic/students/template">
                                            <Download className="mr-2 size-4" />
                                            Download template
                                        </a>
                                    </Button>
                                    <Button variant="outline" asChild>
                                        <a href="/admin/academic/students/export">
                                            <Download className="mr-2 size-4" />
                                            Export students
                                        </a>
                                    </Button>
                                </>
                            )}
                            <Button onClick={() => setEditing(null)}>
                                <Plus className="mr-2 size-4" />
                                Add record
                            </Button>
                        </div>
                    }
                />
                {resource === 'students' && (
                    <section className="mb-5 rounded-2xl border bg-card p-5 shadow-sm">
                        <div className="mb-4">
                            <h2 className="font-semibold">
                                Migrate students or assign sections from Excel
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                For new students, fill out the account details
                                and temporary password. For existing students,
                                use the same student number and email, add a
                                Section, and leave the password blank; their
                                account will not be changed.
                            </p>
                        </div>
                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                migration.post(
                                    '/admin/academic/students/import',
                                    {
                                        forceFormData: true,
                                        preserveScroll: true,
                                        onSuccess: () => migration.reset(),
                                    },
                                );
                            }}
                            className="grid gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="student-file">
                                    Student workbook (.xlsx)
                                </Label>
                                <Input
                                    id="student-file"
                                    type="file"
                                    accept=".xlsx"
                                    onChange={(event) =>
                                        migration.setData(
                                            'file',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                    required
                                />
                                {migration.errors.file && (
                                    <p
                                        role="alert"
                                        className="text-sm text-destructive"
                                    >
                                        {migration.errors.file}
                                    </p>
                                )}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="student-default-password">
                                    Temporary password (new accounts only)
                                </Label>
                                <Input
                                    id="student-default-password"
                                    type="password"
                                    autoComplete="new-password"
                                    value={migration.data.default_password}
                                    onChange={(event) =>
                                        migration.setData(
                                            'default_password',
                                            event.target.value,
                                        )
                                    }
                                />
                                {migration.errors.default_password && (
                                    <p
                                        role="alert"
                                        className="text-sm text-destructive"
                                    >
                                        {migration.errors.default_password}
                                    </p>
                                )}
                                <p className="text-xs text-muted-foreground">
                                    If creating accounts: 12+ characters with
                                    uppercase, lowercase, number and symbol.
                                </p>
                            </div>
                            <Button
                                disabled={
                                    migration.processing || !migration.data.file
                                }
                            >
                                <Upload className="mr-2 size-4" />
                                {migration.processing
                                    ? 'Importing…'
                                    : 'Import students'}
                            </Button>
                        </form>
                    </section>
                )}
                {(resource === 'courses' ||
                    resource === 'course-offerings') && (
                    <aside className="mb-5 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-950">
                        {resource === 'courses' ? (
                            <>
                                <strong>Academic ownership:</strong> assign
                                every subject to its department. The Department
                                Head proposes a faculty member for each section,
                                and the School Administrator approves that
                                proposal.
                            </>
                        ) : (
                            <>
                                <strong>Section workflow:</strong> create the
                                section with enrollment closed. The Department
                                Head proposes an active faculty member from the
                                same department; after School Administrator
                                approval, review the schedule and open
                                enrollment here.
                            </>
                        )}
                    </aside>
                )}
                <section className="overflow-hidden rounded-2xl border bg-card shadow-sm">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            router.get(
                                `/admin/academic/${resource}`,
                                { search, status },
                                { preserveState: true, preserveScroll: true },
                            );
                        }}
                        className="flex flex-wrap gap-3 p-4 md:p-5"
                    >
                        <label className="relative min-w-48 flex-1">
                            <span className="sr-only">Search {title}</span>
                            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder={`Search ${title.toLowerCase()}…`}
                                className="pl-9"
                            />
                        </label>
                        <select
                            aria-label="Filter by status"
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            {statusOptions.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                        <Button variant="outline">Apply filters</Button>
                    </form>
                    {records.data.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[640px] text-left text-sm">
                                <caption className="sr-only">
                                    {title} list
                                </caption>
                                <thead className="border-y bg-blue-50/70 text-xs text-slate-600">
                                    <tr>
                                        {summary.map((key) => (
                                            <th
                                                scope="col"
                                                key={key}
                                                className="px-5 py-3 font-semibold"
                                            >
                                                {heading(key)}
                                            </th>
                                        ))}
                                        <th
                                            scope="col"
                                            className="px-5 py-3 text-right"
                                        >
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {records.data.map((row) => (
                                        <tr
                                            key={row.id}
                                            className="hover:bg-blue-50/40"
                                        >
                                            {summary.map((key, index) => (
                                                <td
                                                    key={key}
                                                    className={`px-5 py-4 ${index === 0 ? 'font-medium text-slate-900' : 'text-slate-600'}`}
                                                >
                                                    {row.summary[key] ?? '—'}
                                                </td>
                                            ))}
                                            <td className="px-5 py-3 text-right">
                                                <div className="inline-flex gap-2">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            setEditing(row)
                                                        }
                                                    >
                                                        Edit
                                                    </Button>
                                                    {resource ===
                                                        'students' && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            asChild
                                                        >
                                                            <Link
                                                                href={`/admin/academic/students/${row.id}/sections`}
                                                            >
                                                                Assign section
                                                            </Link>
                                                        </Button>
                                                    )}
                                                    <Button
                                                        aria-label={`Delete record ${row.id}`}
                                                        size="icon"
                                                        variant="ghost"
                                                        className="text-muted-foreground hover:text-destructive"
                                                        onClick={() =>
                                                            setDeleting(row)
                                                        }
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <EmptyState
                            title={`No ${title.toLowerCase()} yet`}
                            description="Add your first record to start building the college academic structure."
                            action={
                                <Button onClick={() => setEditing(null)}>
                                    <Plus className="mr-2 size-4" />
                                    Add record
                                </Button>
                            }
                        />
                    )}
                    <Pagination page={records} />
                </section>
                {editing !== undefined && (
                    <Editor
                        key={editing?.id ?? 'new'}
                        resource={resource}
                        title={title}
                        fields={fields}
                        row={editing}
                        close={() => setEditing(undefined)}
                    />
                )}
                <ConfirmDialog
                    open={deleting !== null}
                    onOpenChange={(open) => {
                        if (!open) setDeleting(null);
                    }}
                    title="Delete this record?"
                    description="Records used by students or other academic records are protected. You can archive a record instead."
                    onConfirm={() => {
                        if (deleting)
                            router.delete(
                                `/admin/academic/${resource}/${deleting.id}`,
                                {
                                    preserveScroll: true,
                                    onError: (errors) => {
                                        toast.error(
                                            errors.record ??
                                                'This record could not be deleted. Review its academic references and archive it if it is in use.',
                                        );
                                    },
                                    onFinish: () => setDeleting(null),
                                },
                            );
                    }}
                />
            </DashboardLayout>
        </>
    );
}

AcademicResource.layout = {
    breadcrumbs: [{ title: 'Academic setup', href: '/admin/academic' }],
};
