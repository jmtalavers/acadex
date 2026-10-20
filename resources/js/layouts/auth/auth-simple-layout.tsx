import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { branding } = usePage().props;
    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-2">
            <aside className="relative hidden flex-col justify-between overflow-hidden bg-blue-950 p-12 text-white lg:flex xl:p-16">
                <div
                    aria-hidden="true"
                    className="absolute -right-48 bottom-0 size-[600px] rounded-full border-[100px] border-blue-800/20"
                />
                <Link
                    href={home()}
                    className="relative flex w-fit items-center gap-3 text-2xl font-semibold"
                >
                    {branding.logo_url ? (
                        <img
                            src={branding.logo_url}
                            alt=""
                            className="size-9 rounded object-contain"
                        />
                    ) : (
                        <AppLogoIcon className="size-9" />
                    )}
                    {branding.site_name}
                </Link>
                <div className="relative my-20 max-w-lg">
                    <p className="mb-5 text-xs font-semibold tracking-[0.2em] text-blue-200 uppercase">
                        Your Acadex portal, connected
                    </p>
                    <h2 className="text-5xl leading-tight font-semibold tracking-tight">
                        A shared place.
                        <br />A brighter future.
                    </h2>
                    <p className="mt-6 max-w-sm text-base leading-7 text-blue-100">
                        One secure workspace for students, educators, and the
                        people who keep your college community moving.
                    </p>
                </div>
                <p className="relative text-xs text-blue-200">
                    {branding.site_name} · {branding.footer_text}
                </p>
            </aside>
            <main className="flex items-center justify-center px-6 py-12 sm:px-12">
                <div className="w-full max-w-sm space-y-8">
                    <Link
                        href={home()}
                        className="flex w-fit items-center gap-2 text-xl font-semibold text-primary lg:hidden"
                    >
                        {branding.logo_url ? (
                            <img
                                src={branding.logo_url}
                                alt=""
                                className="size-8 rounded object-contain"
                            />
                        ) : (
                            <AppLogoIcon className="size-8" />
                        )}
                        {branding.site_name}
                    </Link>
                    <div>
                        <p className="mb-3 text-xs font-medium tracking-widest text-primary uppercase">
                            Acadex portal access
                        </p>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="mt-3 text-sm leading-6 text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    {children}
                    <p className="border-t pt-6 text-xs leading-5 text-muted-foreground">
                        Use your institutional account. For access assistance,
                        contact your school administrator.
                    </p>
                </div>
            </main>
        </div>
    );
}
