import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, BookOpen, GraduationCap, Megaphone } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth, registrationEnabled, branding } = usePage().props;
    return (
        <>
            <Head title={branding.site_name} />
            <div className="min-h-screen bg-background text-foreground">
                <header className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-7">
                    <Link
                        href="/"
                        className="flex items-center gap-2 text-xl font-semibold"
                    >
                        {branding.logo_url ? <img src={branding.logo_url} alt="" className="size-9 rounded-md object-contain" /> : <GraduationCap className="size-8 text-primary" />}
                        {branding.site_name}
                    </Link>
                    <Button asChild variant="outline">
                        <Link href={auth.user ? dashboard() : login()}>
                            {auth.user ? 'Open portal' : 'Sign in'}
                            <ArrowRight className="size-4" />
                        </Link>
                    </Button>
                </header>
                <main className="mx-auto max-w-6xl px-6 py-14 md:py-24">
                    <div className="grid items-center gap-12 md:grid-cols-2">
                        <section>
                            <p className="mb-5 text-xs font-semibold tracking-[0.2em] text-primary uppercase">
                                Welcome to {branding.site_name}
                            </p>
                            <h1 className="text-5xl leading-tight font-semibold tracking-tight md:text-6xl">{branding.welcome_heading}</h1>
                            <p className="mt-6 max-w-md text-lg leading-relaxed text-muted-foreground">{branding.welcome_message}</p>
                            <div className="mt-8 flex flex-wrap gap-3">
                                <Button
                                    asChild
                                    size="lg"
                                    className="bg-primary text-primary-foreground hover:opacity-90"
                                >
                                    <Link
                                        href={auth.user ? dashboard() : login()}
                                    >
                                        {auth.user
                                            ? 'Go to dashboard'
                                            : 'Sign in to your portal'}
                                        <ArrowRight className="size-4" />
                                    </Link>
                                </Button>
                                {!auth.user && registrationEnabled && (
                                    <Button asChild variant="outline" size="lg">
                                        <Link href={register()}>
                                            Create an account
                                        </Link>
                                    </Button>
                                )}
                            </div>
                            <p className="mt-4 text-xs text-muted-foreground">
                                New accounts need to be linked to a student
                                record by the registrar.
                            </p>
                        </section>
                        <section
                            aria-label="Student services"
                            className="rounded-3xl border border-blue-100 bg-gradient-to-br from-white via-sky-50 to-blue-100 p-8 text-slate-900 shadow-sm md:p-10"
                        >
                            <GraduationCap className="mb-10 size-14 text-blue-700" />
                            <p className="text-xs font-semibold tracking-widest text-blue-700 uppercase">
                                Built around your student life
                            </p>
                            <h2 className="mt-4 text-3xl font-medium">
                                Less searching.
                                <br />
                                More learning.
                            </h2>
                            <div className="mt-8 space-y-6">
                                {[
                                    {
                                        icon: BookOpen,
                                        title: 'Know your classes',
                                        detail: 'Subjects, sections, and schedules in one view.',
                                    },
                                    {
                                        icon: GraduationCap,
                                        title: 'Follow your progress',
                                        detail: 'Access your published academic results.',
                                    },
                                    {
                                        icon: Megaphone,
                                        title: 'Stay in the loop',
                                        detail: 'The latest announcements from your campus.',
                                    },
                                ].map(({ icon: Icon, title, detail }) => (
                                    <div
                                        key={title}
                                        className="flex gap-4 border-t border-white/15 pt-5"
                                    >
                                        <Icon className="mt-1 size-5 shrink-0 text-blue-700" />
                                        <div>
                                            <h3 className="font-medium">
                                                {title}
                                            </h3>
                                            <p className="mt-1 text-sm text-slate-600">
                                                {detail}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </section>
                    </div>
                </main>
                <footer className="mx-auto max-w-6xl border-t px-6 py-6 text-sm text-muted-foreground">
                    {branding.site_name} · {branding.footer_text}{branding.support_email && <> · <a className="hover:text-primary" href={`mailto:${branding.support_email}`}>{branding.support_email}</a></>}
                </footer>
            </div>
        </>
    );
}
