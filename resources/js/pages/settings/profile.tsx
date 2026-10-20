import { Form, Head, useForm, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useEffect, useState } from 'react';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { auth } = usePage<PageProps>().props;
    const photoForm = useForm<{ profile_photo: File | null }>({
        profile_photo: null,
    });
    const [photoPreview, setPhotoPreview] = useState<string>();
    const canUploadPhoto =
        auth.permissions.includes('student-portal.view') ||
        auth.permissions.includes('faculty.view');

    useEffect(() => {
        if (!photoForm.data.profile_photo) {
            setPhotoPreview(undefined);
            return;
        }
        const previewUrl = URL.createObjectURL(photoForm.data.profile_photo);
        setPhotoPreview(previewUrl);
        return () => URL.revokeObjectURL(previewUrl);
    }, [photoForm.data.profile_photo]);

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="space-y-6">
                {canUploadPhoto && (
                    <section className="space-y-4 rounded-xl border bg-white p-5">
                        <Heading
                            variant="small"
                            title="Profile photo"
                            description="Add a photo so your classmates can recognize you."
                        />
                        <div className="flex flex-wrap items-center gap-4">
                            <Avatar className="size-16 border">
                                <AvatarImage
                                    src={photoPreview ?? auth.user.avatar}
                                    alt={`${auth.user.name}'s profile photo`}
                                />
                                <AvatarFallback className="bg-blue-100 text-lg font-semibold text-blue-800">
                                    {auth.user.name
                                        .split(/\s+/)
                                        .slice(0, 2)
                                        .map((part) => part[0])
                                        .join('')
                                        .toUpperCase()}
                                </AvatarFallback>
                            </Avatar>
                            <form
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    if (photoForm.data.profile_photo)
                                        photoForm.post(
                                            '/settings/profile/photo',
                                            {
                                                forceFormData: true,
                                                preserveScroll: true,
                                                onSuccess: () =>
                                                    photoForm.reset(),
                                            },
                                        );
                                }}
                                className="flex flex-wrap items-center gap-3"
                            >
                                <Input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    aria-label="Choose profile photo"
                                    onChange={(event) =>
                                        photoForm.setData(
                                            'profile_photo',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                    className="max-w-xs"
                                />
                                <Button
                                    type="submit"
                                    disabled={
                                        !photoForm.data.profile_photo ||
                                        photoForm.processing
                                    }
                                >
                                    {photoForm.processing
                                        ? 'Uploading...'
                                        : 'Upload photo'}
                                </Button>
                                {photoForm.errors.profile_photo && (
                                    <p className="basis-full text-sm text-destructive">
                                        {photoForm.errors.profile_photo}
                                    </p>
                                )}
                            </form>
                        </div>
                    </section>
                )}
                <Heading
                    variant="small"
                    title="Profile"
                    description="Update your name and email address"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Full name"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Email address"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            Your email address is unverified.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                Click here to re-send the
                                                verification email.
                                            </Link>
                                        </p>

                                        {status ===
                                            'verification-link-sent' && (
                                            <div className="mt-2 text-sm font-medium text-green-600">
                                                A new verification link has been
                                                sent to your email address.
                                            </div>
                                        )}
                                    </div>
                                )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
