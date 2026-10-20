import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    passwordRules: string;
    programs: { id: number; code: string; name: string }[];
};

export default function Register({ passwordRules, programs }: Props) {
    return (
        <>
            <Head title="Register" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="rounded-lg border bg-muted/30 p-4 text-sm text-muted-foreground">
                                Submit an application for Registrar review.
                                Portal access and class enrollment are provided
                                after approval.
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="name"
                                    name="name"
                                    placeholder="Full name"
                                />
                                <InputError
                                    message={errors.name}
                                    className="mt-2"
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="requested_program_id">
                                    Program
                                </Label>
                                <select
                                    id="requested_program_id"
                                    name="requested_program_id"
                                    required
                                    defaultValue=""
                                    className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="" disabled>
                                        Select a program
                                    </option>
                                    {programs.map((program) => (
                                        <option
                                            key={program.id}
                                            value={program.id}
                                        >
                                            {program.code} · {program.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    message={errors.requested_program_id}
                                />
                            </div>
                            <div className="grid gap-2 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="entry_type">
                                        Applicant type
                                    </Label>
                                    <select
                                        id="entry_type"
                                        name="entry_type"
                                        required
                                        defaultValue="first_year"
                                        className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="first_year">
                                            First-year applicant
                                        </option>
                                        <option value="transferee">
                                            Transferee
                                        </option>
                                        <option value="returning">
                                            Returning student
                                        </option>
                                    </select>
                                    <InputError message={errors.entry_type} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="requested_year_level">
                                        Year level
                                    </Label>
                                    <select
                                        id="requested_year_level"
                                        name="requested_year_level"
                                        required
                                        defaultValue="1"
                                        className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        {[1, 2, 3, 4, 5, 6, 7, 8, 9, 10].map(
                                            (year) => (
                                                <option key={year} value={year}>
                                                    Year {year}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                    <InputError
                                        message={errors.requested_year_level}
                                    />
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="contact_number">
                                    Contact number{' '}
                                    <span className="text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Input
                                    id="contact_number"
                                    name="contact_number"
                                    type="tel"
                                    autoComplete="tel"
                                    placeholder="09XX XXX XXXX"
                                />
                                <InputError message={errors.contact_number} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="applicant_note">
                                    Note for the Registrar{' '}
                                    <span className="text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <textarea
                                    id="applicant_note"
                                    name="applicant_note"
                                    maxLength={1000}
                                    rows={3}
                                    className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                                    placeholder="Share any details that may help review your application."
                                />
                                <InputError message={errors.applicant_note} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={2}
                                    autoComplete="email"
                                    name="email"
                                    placeholder="email@example.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">Password</Label>
                                <PasswordInput
                                    id="password"
                                    required
                                    tabIndex={3}
                                    autoComplete="new-password"
                                    name="password"
                                    placeholder="Password"
                                    passwordrules={passwordRules}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirm password
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    required
                                    tabIndex={4}
                                    autoComplete="new-password"
                                    name="password_confirmation"
                                    placeholder="Confirm password"
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="mt-2 w-full"
                                tabIndex={5}
                                data-test="register-user-button"
                            >
                                {processing && <Spinner />}
                                Create account
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Already have an account?{' '}
                            <TextLink href={login()} tabIndex={6}>
                                Log in
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Create an account',
    description: 'Enter your details below to create your account',
};
