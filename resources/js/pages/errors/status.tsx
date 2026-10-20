import { Head, Link } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import { Button } from '@/components/ui/button';

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Access is restricted',
        description:
            'Your account does not have access to this page, or the school has disabled this service. Contact your school administrator if you need assistance.',
    },
    404: {
        title: 'Page not found',
        description:
            'This page may have moved or is not available. Return to Acadex to continue.',
    },
    413: {
        title: 'The upload is too large',
        description:
            'The selected files exceed the portal upload limit. Return to the form and choose smaller images. Files selected before this message may need to be selected again.',
    },
    419: {
        title: 'Your session has expired',
        description: 'Sign in again before submitting your request.',
    },
    429: {
        title: 'Please wait a moment',
        description:
            'Too many requests were received. Wait briefly before trying again.',
    },
    500: {
        title: 'Something went wrong',
        description:
            'Your request could not be completed. Try again later or contact your school administrator.',
    },
    503: {
        title: 'Acadex is temporarily unavailable',
        description:
            'The service is undergoing maintenance. Please try again later.',
    },
};
export default function ErrorStatus({
    status,
    returnUrl,
}: {
    status: number;
    returnUrl?: string;
}) {
    const message = messages[status] ?? messages[500];
    return (
        <>
            <Head title={message.title} />
            <main className="flex min-h-svh items-center justify-center bg-background p-6">
                <section className="w-full max-w-lg rounded-2xl border bg-card p-8 text-center shadow-sm">
                    <ShieldAlert className="mx-auto mb-5 size-10 text-primary" />
                    <p className="text-xs tracking-widest text-muted-foreground uppercase">
                        Acadex · {status}
                    </p>
                    <h1 className="mt-4 text-2xl font-semibold">
                        {message.title}
                    </h1>
                    <p className="mt-4 text-sm leading-6 text-muted-foreground">
                        {message.description}
                    </p>
                    <div className="mt-7 flex justify-center gap-3">
                        {status === 413 ? (
                            <Button asChild>
                                <Link href={returnUrl ?? '/'}>
                                    Return to the form
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild>
                                    <Link href="/">Return home</Link>
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href="/login">Sign in</Link>
                                </Button>
                            </>
                        )}
                    </div>
                </section>
            </main>
        </>
    );
}
