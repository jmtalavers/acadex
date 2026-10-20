import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import {
    DataTable,
    FilterDropdown,
    PageHeader,
    Pagination,
    SearchInput,
    StatusBadge,
} from '@/components/campus';
import type { Paginated } from '@/components/campus';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import DashboardLayout from '@/layouts/dashboard-layout';

type Account = {
    id: number;
    name: string;
    email: string;
    roles: string[];
    is_active: boolean;
    verified: boolean;
    version: number;
    can_edit: boolean;
};
type Role = { value: string; label: string; assignable: boolean };
type ProgramOption = { id: number; code: string; name: string };
type CurriculumOption = {
    id: number;
    program_id: number;
    code: string;
    name: string;
    status: string;
};
type DepartmentOption = {
    id: number;
    code: string;
    name: string;
    has_head: boolean;
};
type Props = {
    users: Paginated<Account>;
    roles: Role[];
    filters: { search: string; role: string };
    canCreate: boolean;
    programs: ProgramOption[];
    curricula: CurriculumOption[];
    departments: DepartmentOption[];
};

type AccountForm = {
    name: string;
    email: string;
    role: string;
    password: string;
    student_number: string;
    program_id: string;
    curriculum_id: string;
    year_level: string;
    admission_date: string;
    department_id: string;
    employee_number: string;
    employment_status: string;
};

function CreateAccountDialog({
    roles,
    programs,
    curricula,
    departments,
    close,
}: {
    roles: Role[];
    programs: ProgramOption[];
    curricula: CurriculumOption[];
    departments: DepartmentOption[];
    close: () => void;
}) {
    const form = useForm<AccountForm>({
        name: '',
        email: '',
        role: '',
        password: '',
        student_number: '',
        program_id: '',
        curriculum_id: '',
        year_level: '1',
        admission_date: '',
        department_id: '',
        employee_number: '',
        employment_status: 'active',
    });
    const isStudent = form.data.role === 'student';
    const isFaculty = form.data.role === 'faculty';
    const isDepartmentHead = form.data.role === 'department_head';
    const selectClass =
        'h-10 w-full rounded-md border border-input bg-background px-3 text-sm';
    const error = (key: keyof AccountForm) =>
        form.errors[key] && (
            <p role="alert" className="text-sm text-destructive">
                {form.errors[key]}
            </p>
        );

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) close();
            }}
        >
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Create an account</DialogTitle>
                    <DialogDescription>
                        Create a user for any Acadex role. New users verify
                        their email and change the temporary password at first
                        login.
                    </DialogDescription>
                </DialogHeader>
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post('/admin/users', {
                            preserveScroll: true,
                            onSuccess: () => {
                                form.reset();
                                close();
                            },
                        });
                    }}
                    className="grid gap-4 sm:grid-cols-2"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="account-name">Full name</Label>
                        <Input
                            id="account-name"
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            required
                        />
                        {error('name')}
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="account-email">Email address</Label>
                        <Input
                            id="account-email"
                            type="email"
                            autoComplete="off"
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                            required
                        />
                        {error('email')}
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="account-role">Role</Label>
                        <select
                            id="account-role"
                            className={selectClass}
                            value={form.data.role}
                            onChange={(event) =>
                                form.setData('role', event.target.value)
                            }
                            required
                        >
                            <option value="">Choose a role</option>
                            {roles
                                .filter((item) => item.assignable)
                                .map((item) => (
                                    <option key={item.value} value={item.value}>
                                        {item.label}
                                    </option>
                                ))}
                        </select>
                        {error('role')}
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="account-password">
                            Temporary password
                        </Label>
                        <Input
                            id="account-password"
                            type="password"
                            autoComplete="new-password"
                            value={form.data.password}
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                            required
                        />
                        <p className="text-xs text-muted-foreground">
                            At least 12 characters with uppercase, lowercase,
                            number, and symbol.
                        </p>
                        {error('password')}
                    </div>
                    {isStudent && (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="account-student-number">
                                    Student number
                                </Label>
                                <Input
                                    id="account-student-number"
                                    value={form.data.student_number}
                                    onChange={(event) =>
                                        form.setData(
                                            'student_number',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                {error('student_number')}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="account-program">Program</Label>
                                <select
                                    id="account-program"
                                    className={selectClass}
                                    value={form.data.program_id}
                                    onChange={(event) => {
                                        form.setData((data) => ({
                                            ...data,
                                            program_id: event.target.value,
                                            curriculum_id: '',
                                        }));
                                    }}
                                    required
                                >
                                    <option value="">Choose a program</option>
                                    {programs.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.code} · {item.name}
                                        </option>
                                    ))}
                                </select>
                                {error('program_id')}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="account-curriculum">
                                    Curriculum (optional)
                                </Label>
                                <select
                                    id="account-curriculum"
                                    className={selectClass}
                                    value={form.data.curriculum_id}
                                    onChange={(event) =>
                                        form.setData(
                                            'curriculum_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">
                                        Choose a curriculum
                                    </option>
                                    {curricula
                                        .filter(
                                            (item) =>
                                                String(item.program_id) ===
                                                form.data.program_id,
                                        )
                                        .map((item) => (
                                            <option
                                                key={item.id}
                                                value={item.id}
                                            >
                                                {item.code} · {item.name}
                                            </option>
                                        ))}
                                </select>
                                {error('curriculum_id')}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="account-year-level">
                                    Year level
                                </Label>
                                <Input
                                    id="account-year-level"
                                    type="number"
                                    min="1"
                                    max="10"
                                    value={form.data.year_level}
                                    onChange={(event) =>
                                        form.setData(
                                            'year_level',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                {error('year_level')}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="account-admission-date">
                                    Admission date (optional)
                                </Label>
                                <Input
                                    id="account-admission-date"
                                    type="date"
                                    value={form.data.admission_date}
                                    onChange={(event) =>
                                        form.setData(
                                            'admission_date',
                                            event.target.value,
                                        )
                                    }
                                />
                                {error('admission_date')}
                            </div>
                        </>
                    )}
                    {(isFaculty || isDepartmentHead) && (
                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="account-department">
                                {isDepartmentHead
                                    ? 'Department to lead'
                                    : 'Department'}
                            </Label>
                            <select
                                id="account-department"
                                className={selectClass}
                                value={form.data.department_id}
                                onChange={(event) =>
                                    form.setData(
                                        'department_id',
                                        event.target.value,
                                    )
                                }
                                required
                            >
                                <option value="">Choose a department</option>
                                {departments
                                    .filter(
                                        (item) =>
                                            !isDepartmentHead || !item.has_head,
                                    )
                                    .map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.code} · {item.name}
                                            {item.has_head
                                                ? ' (Head assigned)'
                                                : ''}
                                        </option>
                                    ))}
                            </select>
                            {error('department_id')}
                        </div>
                    )}
                    {isFaculty && (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="account-employee-number">
                                    Employee number
                                </Label>
                                <Input
                                    id="account-employee-number"
                                    value={form.data.employee_number}
                                    onChange={(event) =>
                                        form.setData(
                                            'employee_number',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                {error('employee_number')}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="account-employment-status">
                                    Employment status
                                </Label>
                                <select
                                    id="account-employment-status"
                                    className={selectClass}
                                    value={form.data.employment_status}
                                    onChange={(event) =>
                                        form.setData(
                                            'employment_status',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="active">Active</option>
                                    <option value="on_leave">On leave</option>
                                    <option value="resigned">Resigned</option>
                                    <option value="retired">Retired</option>
                                </select>
                                {error('employment_status')}
                            </div>
                        </>
                    )}
                    {Object.values(form.errors).length > 0 && (
                        <div
                            role="alert"
                            className="text-sm text-destructive sm:col-span-2"
                        >
                            {Object.values(form.errors).map((message) => (
                                <p key={message}>{message}</p>
                            ))}
                        </div>
                    )}
                    <div className="flex justify-end gap-2 border-t pt-4 sm:col-span-2">
                        <Button type="button" variant="outline" onClick={close}>
                            Cancel
                        </Button>
                        <Button disabled={form.processing || !form.data.role}>
                            {form.processing ? 'Creating…' : 'Create account'}
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
function AccessEditor({
    user,
    roles,
    close,
}: {
    user: Account;
    roles: Role[];
    close: () => void;
}) {
    const form = useForm({
        roles: user.roles,
        is_active: user.is_active,
        version: user.version,
        reason: '',
    });
    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) close();
            }}
        >
            <DialogContent className="max-h-[90svh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Manage access for {user.name}</DialogTitle>
                    <DialogDescription>
                        {user.email}. Changes are recorded in the audit log and
                        revoke existing sessions.
                    </DialogDescription>
                </DialogHeader>
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.put(`/admin/users/${user.id}/access`, {
                            preserveScroll: true,
                            onSuccess: close,
                        });
                    }}
                    className="space-y-5"
                >
                    <fieldset>
                        <legend className="mb-3 text-sm font-medium">
                            Assigned roles
                        </legend>
                        <div className="grid gap-3 sm:grid-cols-2">
                            {roles
                                .filter((role) => role.assignable)
                                .map((role) => (
                                    <label
                                        key={role.value}
                                        className="flex items-center gap-2 text-sm"
                                    >
                                        <input
                                            type="checkbox"
                                            className="size-4 accent-blue-700"
                                            checked={form.data.roles.includes(
                                                role.value,
                                            )}
                                            onChange={(event) =>
                                                form.setData(
                                                    'roles',
                                                    event.target.checked
                                                        ? [
                                                              ...form.data
                                                                  .roles,
                                                              role.value,
                                                          ]
                                                        : form.data.roles.filter(
                                                              (value) =>
                                                                  value !==
                                                                  role.value,
                                                          ),
                                                )
                                            }
                                        />
                                        {role.label}
                                    </label>
                                ))}
                        </div>
                    </fieldset>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            className="size-4 accent-blue-700"
                            checked={form.data.is_active}
                            onChange={(event) =>
                                form.setData('is_active', event.target.checked)
                            }
                        />
                        Account active
                    </label>
                    <div className="space-y-2">
                        <Label htmlFor="access-reason">
                            Reason for this change
                        </Label>
                        <textarea
                            id="access-reason"
                            required
                            minLength={5}
                            maxLength={500}
                            value={form.data.reason}
                            onChange={(event) =>
                                form.setData('reason', event.target.value)
                            }
                            className="min-h-24 w-full rounded-md border bg-background p-3 text-sm"
                            placeholder="Describe the approved access change…"
                        />
                    </div>
                    {Object.values(form.errors).length > 0 && (
                        <div role="alert" className="text-sm text-destructive">
                            {Object.values(form.errors).map((error) => (
                                <p key={error}>{error}</p>
                            ))}
                        </div>
                    )}
                    <p className="text-xs leading-5 text-muted-foreground">
                        For your security, you may need to confirm your password
                        before saving. If prompted, return here and submit the
                        change again.
                    </p>
                    <div className="flex justify-end gap-3">
                        <Button type="button" variant="outline" onClick={close}>
                            Cancel
                        </Button>
                        <Button disabled={form.processing}>
                            {form.processing ? 'Saving…' : 'Save access'}
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
export default function Users({
    users,
    roles,
    filters,
    canCreate,
    programs,
    curricula,
    departments,
}: Props) {
    const [search, setSearch] = useState(filters.search);
    const [role, setRole] = useState(filters.role);
    const [selected, setSelected] = useState<Account | null>(null);
    const [creating, setCreating] = useState(false);
    const roleLabel = (value: string) =>
        roles.find((item) => item.value === value)?.label ?? value;
    return (
        <>
            <Head title="User management" />
            <DashboardLayout>
                <PageHeader
                    eyebrow="Administration / Access"
                    title="User management"
                    description="Manage who can sign in and which Acadex responsibilities they can access. Your own access and protected administrator accounts cannot be changed here."
                    actions={
                        canCreate && (
                            <Button onClick={() => setCreating(true)}>
                                <Plus className="mr-2 size-4" />
                                Create account
                            </Button>
                        )
                    }
                />
                <section className="overflow-hidden rounded-xl border bg-card">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            router.get(
                                '/admin/users',
                                { search, role },
                                { preserveState: true },
                            );
                        }}
                        className="flex flex-wrap gap-3 p-5"
                    >
                        <SearchInput
                            value={search}
                            onChange={setSearch}
                            placeholder="Search name or email…"
                        />
                        <FilterDropdown
                            label="Filter by role"
                            value={role}
                            onChange={setRole}
                            options={[
                                { value: '', label: 'All roles' },
                                ...roles,
                            ]}
                        />
                        <Button variant="outline">Apply filters</Button>
                    </form>
                    <DataTable
                        caption="Acadex accounts"
                        rows={users.data}
                        columns={[
                            {
                                key: 'name',
                                label: 'Account',
                                render: (user) => (
                                    <div>
                                        <p className="font-medium">
                                            {user.name}
                                        </p>
                                        <p className="mt-1 text-muted-foreground">
                                            {user.email}
                                        </p>
                                    </div>
                                ),
                            },
                            {
                                key: 'roles',
                                label: 'Roles',
                                render: (user) => (
                                    <div className="flex max-w-sm flex-wrap gap-1">
                                        {user.roles.map((value) => (
                                            <Badge
                                                key={value}
                                                variant="secondary"
                                            >
                                                {roleLabel(value)}
                                            </Badge>
                                        ))}
                                    </div>
                                ),
                            },
                            {
                                key: 'active',
                                label: 'Status',
                                render: (user) => (
                                    <StatusBadge active={user.is_active} />
                                ),
                            },
                            {
                                key: 'verified',
                                label: 'Email',
                                render: (user) => (
                                    <span className="text-muted-foreground">
                                        {user.verified
                                            ? 'Verified'
                                            : 'Pending verification'}
                                    </span>
                                ),
                            },
                            {
                                key: 'actions',
                                label: 'Access',
                                render: (user) =>
                                    user.can_edit ? (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => setSelected(user)}
                                        >
                                            Manage access
                                        </Button>
                                    ) : (
                                        <span className="text-xs text-muted-foreground">
                                            Protected account
                                        </span>
                                    ),
                            },
                        ]}
                    />
                    <Pagination page={users} />
                </section>
                {selected && (
                    <AccessEditor
                        key={`${selected.id}-${selected.version}`}
                        user={selected}
                        roles={roles}
                        close={() => setSelected(null)}
                    />
                )}
                {creating && (
                    <CreateAccountDialog
                        roles={roles}
                        programs={programs}
                        curricula={curricula}
                        departments={departments}
                        close={() => setCreating(false)}
                    />
                )}
            </DashboardLayout>
        </>
    );
}
Users.layout = {
    breadcrumbs: [
        { title: 'Administration', href: '/admin' },
        { title: 'Users', href: '/admin/users' },
    ],
};
