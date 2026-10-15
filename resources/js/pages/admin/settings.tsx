import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog, PageHeader, StatusBadge } from '@/components/campus';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import DashboardLayout from '@/layouts/dashboard-layout';

type Props = {
    settings: { registration_enabled: boolean; version: number };
    roles: { name: string; permissions: string[] }[];
};
const permissionLabels: Record<string, string> = {
    'admin.view': 'Administration dashboard',
    'users.manage': 'Manage user access',
    'settings.manage': 'Manage school settings',
    'audit.view': 'View audit history',
    'registrar.view': 'Registrar dashboard',
    'accounting.view': 'Accounting dashboard',
    'department.view': 'Department dashboard',
    'faculty.view': 'Faculty dashboard',
    'student-portal.view': 'Own student portal',
};
export default function SchoolSettings({ settings, roles }: Props) {
    const form = useForm({ ...settings, reason: '' });
    const [confirm, setConfirm] = useState(false);
    return (
        <>
            <Head title="School settings" />
            <DashboardLayout>
                <PageHeader
                    eyebrow="Administration / Configuration"
                    title="School settings"
                    description="Control public account registration and review the institution’s configured role permissions."
                />
                <section className="rounded-xl border bg-card p-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold">
                            Public registration
                        </h2>
                        <StatusBadge
                            active={settings.registration_enabled}
                            label={
                                settings.registration_enabled
                                    ? 'Open'
                                    : 'Closed'
                            }
                        />
                    </div>
                    <p className="mt-2 max-w-2xl text-sm leading-6 text-muted-foreground">
                        When enabled, visitors may create Student accounts. They
                        must verify their email, and academic records still
                        require registrar assignment. Public registration never
                        grants staff access.
                    </p>
                    <form
                        className="mt-6 max-w-xl space-y-5"
                        onSubmit={(event) => {
                            event.preventDefault();
                            setConfirm(true);
                        }}
                    >
                        <label className="flex items-center gap-3 text-sm font-medium">
                            <input
                                type="checkbox"
                                className="size-4 accent-blue-700"
                                checked={form.data.registration_enabled}
                                onChange={(event) =>
                                    form.setData(
                                        'registration_enabled',
                                        event.target.checked,
                                    )
                                }
                            />
                            Allow public student registration
                        </label>
                        <div className="space-y-2">
                            <Label htmlFor="setting-reason">
                                Reason for this change
                            </Label>
                            <textarea
                                id="setting-reason"
                                required
                                minLength={5}
                                maxLength={500}
                                value={form.data.reason}
                                onChange={(event) =>
                                    form.setData('reason', event.target.value)
                                }
                                className="min-h-24 w-full rounded-md border bg-background p-3 text-sm"
                            />
                        </div>
                        {Object.values(form.errors).length > 0 && (
                            <div
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {Object.values(form.errors).map((error) => (
                                    <p key={error}>{error}</p>
                                ))}
                            </div>
                        )}
                        <Button disabled={form.processing}>
                            Review change
                        </Button>
                    </form>
                </section>
                <section className="rounded-xl border bg-card p-6">
                    <h2 className="text-lg font-semibold">
                        Role and permission reference
                    </h2>
                    <p className="mt-2 text-sm text-muted-foreground">
                        These are the verified permissions in this foundation
                        release. Academic and financial permissions will be
                        added with their workflows.
                    </p>
                    <div className="mt-5 divide-y">
                        {roles.map((role) => (
                            <div
                                key={role.name}
                                className="grid gap-3 py-4 md:grid-cols-[220px_1fr]"
                            >
                                <h3 className="text-sm font-medium">
                                    {role.name}
                                </h3>
                                <div className="flex flex-wrap gap-2">
                                    {role.permissions.map((permission) => (
                                        <Badge
                                            key={permission}
                                            variant="outline"
                                        >
                                            {permissionLabels[permission] ??
                                                permission}
                                        </Badge>
                                    ))}
                                </div>
                            </div>
                        ))}
                    </div>
                </section>
                <ConfirmDialog
                    open={confirm}
                    onOpenChange={setConfirm}
                    title={
                        form.data.registration_enabled
                            ? 'Open public registration?'
                            : 'Close public registration?'
                    }
                    description="This changes whether visitors can create Student accounts. The change and your reason will be recorded in the audit history."
                    processing={form.processing}
                    onConfirm={() =>
                        form.put('/admin/settings', {
                            preserveScroll: true,
                            onSuccess: () => {
                                form.setData('version', form.data.version + 1);
                                form.setData('reason', '');
                                setConfirm(false);
                            },
                            onError: () => setConfirm(false),
                        })
                    }
                />
            </DashboardLayout>
        </>
    );
}
SchoolSettings.layout = {
    breadcrumbs: [
        { title: 'Administration', href: '/admin' },
        { title: 'School settings', href: '/admin/settings' },
    ],
};
