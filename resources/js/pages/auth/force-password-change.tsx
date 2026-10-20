import { Form, Head, usePage } from '@inertiajs/react';
import AuthLayout from '@/layouts/auth-layout';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

export default function ForcePasswordChange({
    name,
    passwordRules,
}: {
    name: string;
    passwordRules: string;
}) {
    const { branding } = usePage().props;
    return (
        <>
            <Head title="Change your temporary password" />
            <div className="space-y-6">
                <div className="space-y-2">
                    <p className="text-sm font-medium text-blue-700">
                        {branding.site_name} student account
                    </p>
                    <h1 className="text-2xl font-semibold">
                        Hi, {name}. Set a new password
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        For your account security, change the temporary password
                        before using the student portal.
                    </p>
                </div>
                <Form
                    action="/password/change"
                    method="put"
                    resetOnSuccess
                    className="space-y-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="current_password">
                                    Temporary password
                                </Label>
                                <PasswordInput
                                    id="current_password"
                                    name="current_password"
                                    autoComplete="current-password"
                                    required
                                />
                                <InputError message={errors.current_password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password">New password</Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    autoComplete="new-password"
                                    required
                                />
                                <p className="text-xs text-muted-foreground">
                                    {passwordRules}
                                </p>
                                <InputError message={errors.password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirm new password
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>
                            <Button className="w-full" disabled={processing}>
                                {processing
                                    ? 'Updating…'
                                    : 'Change password and continue'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

ForcePasswordChange.layout = (page: React.ReactNode) => (
    <AuthLayout
        title="Secure your account"
        description="A one-time step before entering your student portal."
    >
        {page}
    </AuthLayout>
);
