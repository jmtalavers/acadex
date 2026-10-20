import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, BellRing, GraduationCap } from 'lucide-react';
import AnnouncementImageCarousel, {
    type AnnouncementImage,
} from '@/components/announcement-image-carousel';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

type CampusPost = {
    id: number;
    title: string;
    body: string;
    category: string;
    published_at: string | null;
    images: AnnouncementImage[];
};

export default function Welcome({
    announcements,
    landing,
}: {
    announcements: CampusPost[];
    landing: {
        hero_image_url: string;
        gallery_images: { url: string; alt: string }[];
    };
}) {
    const { auth, registrationEnabled, branding } = usePage().props;
    const signInHref = auth.user ? dashboard() : login();

    return (
        <>
            <Head title={branding.site_name}>
                <meta name="description" content={branding.welcome_message} />
            </Head>
            <div className="min-h-screen overflow-hidden bg-white text-slate-900">
                <header className="absolute inset-x-0 top-0 z-20">
                    <div className="mx-auto max-w-7xl px-5 pt-4 sm:px-8">
                        <div className="flex items-center justify-between gap-5 rounded-2xl border border-white/70 bg-white/85 px-4 py-3 shadow-lg shadow-slate-900/5 backdrop-blur sm:px-5">
                            <Link
                                href="/"
                                className="flex min-w-0 items-center gap-3"
                                aria-label={`${branding.site_name} home`}
                            >
                                <span className="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                                    {branding.logo_url ? (
                                        <img
                                            src={branding.logo_url}
                                            alt=""
                                            className="size-8 object-contain"
                                        />
                                    ) : (
                                        <GraduationCap className="size-7" />
                                    )}
                                </span>
                                <span className="truncate text-lg font-bold tracking-tight">
                                    {branding.site_name}
                                </span>
                            </Link>
                            <nav
                                className="flex items-center gap-2 sm:gap-3"
                                aria-label="Main navigation"
                            >
                                <a
                                    href="#announcements"
                                    className="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-950 sm:inline-flex"
                                >
                                    Announcements
                                </a>
                                <Button
                                    asChild
                                    variant="outline"
                                    className="border-slate-200"
                                >
                                    <Link href={signInHref}>
                                        {auth.user ? 'Open portal' : 'Sign in'}
                                    </Link>
                                </Button>
                            </nav>
                        </div>
                    </div>
                </header>

                <main>
                    <section className="relative isolate flex min-h-[88svh] items-center overflow-hidden bg-slate-900">
                        <img
                            src={landing.hero_image_url}
                            alt={`${branding.site_name} campus`}
                            fetchPriority="high"
                            className="absolute inset-0 size-full object-cover"
                            style={{
                                objectPosition: `${branding.landing_hero_position_x}% ${branding.landing_hero_position_y}%`,
                                transform: `scale(${branding.landing_hero_zoom})`,
                                transformOrigin: `${branding.landing_hero_position_x}% ${branding.landing_hero_position_y}%`,
                            }}
                        />
                        <div className="absolute inset-0 bg-gradient-to-r from-white/95 via-white/85 to-white/10" />
                        <div className="absolute inset-0 bg-gradient-to-t from-slate-950/20 via-transparent to-white/20" />
                        <div className="relative mx-auto w-full max-w-7xl px-5 pt-32 pb-20 sm:px-8 sm:pt-36 sm:pb-24">
                            <div className="max-w-2xl">
                                <Badge
                                    variant="secondary"
                                    className="mb-6 gap-2 rounded-full border border-sky-100 bg-white px-4 py-2 text-sky-800 shadow-sm"
                                >
                                    <span className="size-2 rounded-full bg-emerald-500" />{' '}
                                    Your Acadex portal, connected
                                </Badge>
                                <p className="mb-4 text-sm font-semibold tracking-[0.16em] text-primary uppercase">
                                    Welcome to {branding.site_name}
                                </p>
                                <h1 className="max-w-3xl text-4xl leading-[1.08] font-bold tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                                    {branding.welcome_heading}
                                </h1>
                                <p className="mt-6 max-w-2xl text-lg leading-8 text-slate-600">
                                    {branding.welcome_message}
                                </p>
                                <div className="mt-8 flex flex-wrap gap-3">
                                    <Button
                                        asChild
                                        size="lg"
                                        className="rounded-xl px-6 shadow-sm"
                                    >
                                        <Link href={signInHref}>
                                            {auth.user
                                                ? 'Go to your portal'
                                                : 'Sign in to your portal'}
                                            <ArrowRight className="ml-2 size-4" />
                                        </Link>
                                    </Button>
                                    {!auth.user && registrationEnabled && (
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="lg"
                                            className="rounded-xl border-slate-200 bg-white px-6"
                                        >
                                            <Link href={register()}>
                                                Create an account
                                            </Link>
                                        </Button>
                                    )}
                                </div>
                                <p className="mt-4 text-sm text-slate-500">
                                    New student records are linked by the
                                    registrar.
                                </p>
                            </div>
                        </div>
                        <div className="absolute right-6 bottom-6 hidden max-w-xs rounded-2xl border border-white/70 bg-white/90 p-4 shadow-xl backdrop-blur md:block">
                            <div className="flex items-center gap-3">
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                    <GraduationCap className="size-5" />
                                </span>
                                <div className="min-w-0">
                                    <p className="font-semibold text-slate-900">
                                        Life at {branding.site_name}
                                    </p>
                                    <p className="text-sm text-slate-600">
                                        A welcoming place to learn, connect, and
                                        grow.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section
                        id="announcements"
                        className="scroll-mt-8 bg-slate-50/70"
                    >
                        <div className="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
                            <div className="mb-8 flex flex-wrap items-end justify-between gap-4">
                                <div>
                                    <p className="text-sm font-semibold tracking-[0.14em] text-primary uppercase">
                                        Stay in the loop
                                    </p>
                                    <h2 className="mt-2 text-3xl font-bold tracking-tight text-slate-950">
                                        Acadex announcements
                                    </h2>
                                    <p className="mt-2 max-w-2xl text-slate-600">
                                        The latest updates and notices from{' '}
                                        {branding.site_name}.
                                    </p>
                                </div>
                                <Badge
                                    variant="outline"
                                    className="rounded-full border-slate-200 bg-white px-3 py-1.5 text-slate-600"
                                >
                                    {announcements.length}{' '}
                                    {announcements.length === 1
                                        ? 'update'
                                        : 'updates'}
                                </Badge>
                            </div>

                            {announcements.length > 0 ? (
                                <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                                    {announcements.map((post) => (
                                        <article
                                            key={post.id}
                                            className="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                                        >
                                            {post.images.length > 0 && (
                                                <div className="border-b border-slate-100 p-3">
                                                    <AnnouncementImageCarousel
                                                        images={post.images}
                                                    />
                                                </div>
                                            )}
                                            <div className="flex flex-1 flex-col p-5 sm:p-6">
                                                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                                    <Badge
                                                        variant="secondary"
                                                        className="rounded-full bg-sky-50 text-sky-800"
                                                    >
                                                        {post.category}
                                                    </Badge>
                                                    {post.published_at && (
                                                        <time className="text-xs text-slate-500">
                                                            {post.published_at}
                                                        </time>
                                                    )}
                                                </div>
                                                <h3 className="text-lg leading-6 font-semibold text-slate-950">
                                                    {post.title}
                                                </h3>
                                                <p className="mt-3 line-clamp-5 text-sm leading-6 whitespace-pre-line text-slate-600">
                                                    {post.body}
                                                </p>
                                            </div>
                                        </article>
                                    ))}
                                </div>
                            ) : (
                                <div className="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                                    <span className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                                        <BellRing className="size-5" />
                                    </span>
                                    <h3 className="mt-4 font-semibold text-slate-900">
                                        No announcements right now
                                    </h3>
                                    <p className="mt-1 text-sm text-slate-600">
                                        Check back later for Acadex news and
                                        updates.
                                    </p>
                                </div>
                            )}
                        </div>
                    </section>

                    <section className="bg-white">
                        <div className="mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-16">
                            <div className="mb-7 max-w-2xl">
                                <p className="text-sm font-semibold tracking-[0.14em] text-primary uppercase">
                                    A glimpse of college life
                                </p>
                                <h2 className="mt-2 text-3xl font-bold tracking-tight text-slate-950">
                                    Discover {branding.site_name}
                                </h2>
                                <p className="mt-2 text-slate-600">
                                    Meet the people and spaces that make a
                                    college community.
                                </p>
                            </div>
                            <div className="grid gap-5 md:grid-cols-2">
                                {landing.gallery_images.map((image, index) => (
                                    <figure
                                        key={`${image.url}-${index}`}
                                        className="group overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 shadow-sm"
                                    >
                                        <img
                                            src={image.url}
                                            alt={image.alt}
                                            loading="lazy"
                                            className="aspect-[16/9] w-full object-cover transition duration-500 group-hover:scale-[1.02]"
                                        />
                                    </figure>
                                ))}
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-slate-100 bg-white">
                    <div className="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-7 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                        <p>
                            {branding.site_name} · {branding.footer_text}
                        </p>
                        <div className="flex flex-wrap items-center gap-4">
                            <span>College student portal</span>
                            {branding.support_email && (
                                <a
                                    className="font-medium text-primary hover:underline"
                                    href={`mailto:${branding.support_email}`}
                                >
                                    {branding.support_email}
                                </a>
                            )}
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}
