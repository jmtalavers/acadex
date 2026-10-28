import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowUpRight,
    BookOpen,
    ChevronLeft,
    ChevronRight,
    GraduationCap,
    Megaphone,
    Pause,
    Play,
    UserRound,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AnnouncementImageCarousel, {
    type AnnouncementImage,
} from '@/components/announcement-image-carousel';

type Enrollment = {
    id: number;
    offering_id: number;
    code: string;
    title: string;
    units: string;
    section: string;
    instructor: string | null;
    schedule: string | null;
    room: string | null;
    term: string;
    status: string;
    grade: string | null;
};
type Props = {
    section: string;
    student: {
        student_number: string;
        gender: 'male' | 'female' | null;
        year_level: number;
        status: string;
        program: string;
        program_code: string;
        curriculum: string | null;
        department: string | null;
        admission_date: string | null;
    } | null;
    currentTerm: { name: string; academic_year: string | null } | null;
    enrollments: Enrollment[];
    announcements: {
        data: {
            id: number;
            title: string;
            body: string;
            category: string;
            published_at: string;
            images: AnnouncementImage[];
        }[];
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
    };
};
const titles: Record<string, string> = {
    dashboard: 'Overview',
    'student.profile': 'My profile',
    'student.subjects': 'My subjects',
    'student.grades': 'My grades',
    'student.announcements': 'Announcements',
};
const shortcuts = [
    {
        title: 'My subjects',
        description: 'Classes, sections, and schedules',
        href: '/student/subjects',
        icon: BookOpen,
    },
    {
        title: 'My grades',
        description: 'Your published academic results',
        href: '/student/grades',
        icon: GraduationCap,
    },
    {
        title: 'My profile',
        description: 'Your student information',
        href: '/student/profile',
        icon: UserRound,
    },
];
export default function Dashboard({
    section,
    student,
    currentTerm,
    enrollments,
    announcements,
}: Props) {
    const { auth, branding } = usePage().props;
    const [search, setSearch] = useState('');
    const genderForm = useForm<{ gender: string }>({ gender: student?.gender ?? '' });
    const [term, setTerm] = useState('all');
    const overview = section === 'dashboard';
    const grades = section === 'student.grades';
    const terms = [...new Set(enrollments.map((row) => row.term))];
    const filtered = enrollments.filter(
        (row) =>
            (term === 'all' || row.term === term) &&
            `${row.code} ${row.title}`
                .toLowerCase()
                .includes(search.toLowerCase()),
    );
    const subjectCards = filtered.filter((row) => row.status === 'enrolled');
    const showSubjects = overview || grades || section === 'student.subjects';
    const showAnnouncements = section === 'student.announcements';
    const [featuredIndex, setFeaturedIndex] = useState(0);
    const [carouselPaused, setCarouselPaused] = useState(false);
    const featuredAnnouncement = announcements.data.length
        ? announcements.data[featuredIndex % announcements.data.length]
        : undefined;

    useEffect(() => {
        genderForm.setData('gender', student?.gender ?? '');
    }, [student?.gender]);

    useEffect(() => {
        if (!overview || carouselPaused || announcements.data.length < 2)
            return;
        const timer = window.setTimeout(() => {
            setFeaturedIndex(
                (index) => (index + 1) % announcements.data.length,
            );
        }, 7000);

        return () => window.clearTimeout(timer);
    }, [overview, carouselPaused, featuredIndex, announcements.data.length]);
    return (
        <>
            <Head title={titles[section]} />
            <div className="mx-auto w-full max-w-7xl space-y-8 p-5 md:p-8">
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="mb-2 text-xs font-semibold tracking-[0.2em] text-blue-700 uppercase dark:text-blue-400">
                            {branding.site_name} / Student portal
                        </p>
                        <h1 className="text-3xl font-semibold tracking-tight">
                            {overview
                                ? `Welcome, ${auth.user.name.split(' ')[0]}.`
                                : titles[section]}
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {overview
                                ? 'Your academic life, all in one place.'
                                : 'Stay connected to your academic journey.'}
                        </p>
                    </div>
                    <Badge variant="outline" className="px-3 py-2">
                        {student
                            ? student.student_number
                            : 'Account awaiting student record'}
                    </Badge>
                </header>
                {overview && (
                    <section
                        aria-label="Acadex announcements carousel"
                        aria-roledescription="carousel"
                        className="overflow-hidden rounded-2xl border-2 border-amber-300 bg-gradient-to-br from-amber-50 via-white to-orange-50 p-5 shadow-md md:p-7"
                    >
                        {featuredAnnouncement ? (
                            <>
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="flex items-center gap-3">
                                        <span className="flex size-11 items-center justify-center rounded-xl bg-amber-100 text-amber-800">
                                            <Megaphone className="size-5" />
                                        </span>
                                        <div>
                                            <p className="text-xs font-bold tracking-wider text-amber-800 uppercase">
                                                Acadex announcements
                                            </p>
                                            <Badge
                                                variant="outline"
                                                className="mt-1 border-amber-300 bg-white"
                                            >
                                                {featuredAnnouncement.category}
                                            </Badge>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <time className="text-sm text-muted-foreground">
                                            {featuredAnnouncement.published_at}
                                        </time>
                                        {announcements.data.length > 1 && (
                                            <div className="ml-2 flex gap-1">
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    variant="outline"
                                                    aria-label={
                                                        carouselPaused
                                                            ? 'Resume automatic announcements'
                                                            : 'Pause automatic announcements'
                                                    }
                                                    aria-pressed={
                                                        carouselPaused
                                                    }
                                                    onClick={() =>
                                                        setCarouselPaused(
                                                            (paused) => !paused,
                                                        )
                                                    }
                                                >
                                                    {carouselPaused ? (
                                                        <Play className="size-4" />
                                                    ) : (
                                                        <Pause className="size-4" />
                                                    )}
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    variant="outline"
                                                    aria-label="Previous announcement"
                                                    onClick={() =>
                                                        setFeaturedIndex(
                                                            (index) =>
                                                                (index -
                                                                    1 +
                                                                    announcements
                                                                        .data
                                                                        .length) %
                                                                announcements
                                                                    .data
                                                                    .length,
                                                        )
                                                    }
                                                >
                                                    <ChevronLeft className="size-4" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    variant="outline"
                                                    aria-label="Next announcement"
                                                    onClick={() =>
                                                        setFeaturedIndex(
                                                            (index) =>
                                                                (index + 1) %
                                                                announcements
                                                                    .data
                                                                    .length,
                                                        )
                                                    }
                                                >
                                                    <ChevronRight className="size-4" />
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                </div>
                                <h2 className="mt-4 text-2xl font-bold tracking-tight text-slate-900 md:text-3xl">
                                    {featuredAnnouncement.title}
                                </h2>
                                <p className="mt-3 max-w-4xl leading-7 whitespace-pre-wrap text-slate-700">
                                    {featuredAnnouncement.body}
                                </p>
                                <AnnouncementImageCarousel
                                    images={featuredAnnouncement.images}
                                />
                                <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                                    {announcements.data.length > 1 && (
                                        <div
                                            className="flex items-center gap-1.5"
                                            aria-label="Choose an announcement"
                                        >
                                            {announcements.data.map(
                                                (item, index) => (
                                                    <button
                                                        key={item.id}
                                                        type="button"
                                                        aria-label={`Show announcement ${index + 1}: ${item.title}`}
                                                        aria-current={
                                                            featuredIndex ===
                                                            index
                                                        }
                                                        onClick={() =>
                                                            setFeaturedIndex(
                                                                index,
                                                            )
                                                        }
                                                        className={`size-2.5 rounded-full ${featuredIndex === index ? 'bg-amber-700' : 'bg-amber-300'}`}
                                                    />
                                                ),
                                            )}
                                            <span className="ml-2 text-xs text-muted-foreground">
                                                {(featuredIndex %
                                                    announcements.data.length) +
                                                    1}{' '}
                                                of {announcements.data.length}
                                            </span>
                                        </div>
                                    )}
                                    <Button
                                        asChild
                                        variant="outline"
                                        className="border-amber-300 bg-white"
                                    >
                                        <Link href="/student/announcements">
                                            View all announcements{' '}
                                            <ArrowUpRight className="size-4" />
                                        </Link>
                                    </Button>
                                </div>
                            </>
                        ) : (
                            <div className="flex items-center gap-3 text-slate-700">
                                <Megaphone className="size-5 text-amber-700" />
                                <p className="font-medium">
                                    No current Acadex announcements.
                                </p>
                            </div>
                        )}
                    </section>
                )}
                {!student && (
                    <div
                        role="status"
                        className="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100"
                    >
                        <p className="font-semibold">
                            Let’s connect your student record
                        </p>
                        <p className="mt-1">
                            Your account is ready. Contact the registrar to link
                            your student number, program, and enrollment
                            records.
                        </p>
                    </div>
                )}
                {overview && (
                    <>
                        <section className="relative overflow-hidden rounded-2xl border border-blue-100 bg-gradient-to-br from-sky-50 via-white to-blue-100 p-7 text-slate-900 shadow-sm md:p-9">
                            <div
                                className="absolute -top-12 -right-10 size-64 rounded-full border-[35px] border-blue-200/30"
                                aria-hidden="true"
                            />
                            <p className="text-xs font-semibold tracking-widest text-blue-700 uppercase">
                                Your academic home
                            </p>
                            <h2 className="relative mt-3 max-w-lg text-2xl font-medium">
                                {student?.program ??
                                    'A new chapter starts here.'}
                            </h2>
                            <p className="relative mt-3 max-w-lg text-sm text-slate-600">
                                {student
                                    ? `Year ${student.year_level} · ${student.program_code} · ${student.status}`
                                    : 'Access your subjects, follow your progress, and keep up with Acadex announcements.'}
                            </p>
                            {currentTerm && (
                                <p className="relative mt-2 text-sm font-medium text-blue-800">
                                    Current term: {currentTerm.name}
                                    {currentTerm.academic_year
                                        ? ` · ${currentTerm.academic_year}`
                                        : ''}
                                </p>
                            )}
                            <Button
                                asChild
                                variant="secondary"
                                className="relative mt-6"
                            >
                                <Link href="/student/profile">
                                    View student profile{' '}
                                    <ArrowUpRight className="size-4" />
                                </Link>
                            </Button>
                        </section>
                        {student && (
                            <section
                                aria-label="Academic overview"
                                className="grid gap-4 sm:grid-cols-3"
                            >
                                <div className="rounded-xl border bg-card p-5">
                                    <p className="text-sm text-muted-foreground">
                                        Enrolled subjects
                                    </p>
                                    <p className="mt-3 text-3xl font-semibold">
                                        {enrollments.length}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Across your recorded terms
                                    </p>
                                </div>
                                <div className="rounded-xl border bg-card p-5">
                                    <p className="text-sm text-muted-foreground">
                                        Total units
                                    </p>
                                    <p className="mt-3 text-3xl font-semibold">
                                        {enrollments
                                            .reduce(
                                                (sum, course) =>
                                                    sum + Number(course.units),
                                                0,
                                            )
                                            .toFixed(1)}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Recorded subject units
                                    </p>
                                </div>
                                <div className="rounded-xl border bg-card p-5">
                                    <p className="text-sm text-muted-foreground">
                                        Academic standing
                                    </p>
                                    <p className="mt-3 text-2xl font-semibold capitalize">
                                        {student.status.replaceAll('_', ' ')}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Year {student.year_level} ·{' '}
                                        {student.department ??
                                            'Department not assigned'}
                                    </p>
                                </div>
                            </section>
                        )}
                        <section
                            aria-label="Quick access"
                            className="grid gap-4 md:grid-cols-3"
                        >
                            {shortcuts.map(
                                ({ title, description, href, icon: Icon }) => (
                                    <Link
                                        key={href}
                                        href={href}
                                        className="group rounded-xl border bg-card p-5 transition-colors hover:border-blue-600 focus-visible:outline-2 focus-visible:outline-blue-600"
                                    >
                                        <div className="flex items-center justify-between">
                                            <Icon className="size-6 text-blue-700 dark:text-blue-400" />
                                            <ArrowUpRight className="size-4 text-muted-foreground" />
                                        </div>
                                        <h2 className="mt-5 font-semibold">
                                            {title}
                                        </h2>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {description}
                                        </p>
                                    </Link>
                                ),
                            )}
                        </section>
                    </>
                )}
                {section === 'student.profile' && (
                    <section className="rounded-xl border bg-card p-6">
                        <h2 className="text-lg font-semibold">
                            Student information
                        </h2>
                        <dl className="mt-6 grid gap-6 sm:grid-cols-2">
                            {Object.entries({
                                'Account name': auth.user.name,
                                'Email address': auth.user.email,
                                'Student number': student?.student_number,
                                Program: student?.program,
                                Department: student?.department,
                                Curriculum: student?.curriculum,
                                'Admission date': student?.admission_date,
                                'Year level': student?.year_level,
                                'Student status': student?.status,
                            }).map(([label, value]) => (
                                <div key={label}>
                                    <dt className="text-sm text-muted-foreground">
                                        {label}
                                    </dt>
                                    <dd className="mt-1 font-medium">
                                        {value ?? 'Not yet assigned'}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                        <p className="mt-8 text-sm text-muted-foreground">
                            Academic details are maintained by the registrar.
                            Request corrections through your institution.
                        </p>
                        <form
                            className="mt-8 max-w-md space-y-3 rounded-xl border bg-muted/30 p-4"
                            onSubmit={(event) => {
                                event.preventDefault();
                                genderForm.patch('/student/profile/gender', {
                                    preserveScroll: true,
                                });
                            }}
                        >
                            <div>
                                <h3 className="font-semibold">Capybara appearance</h3>
                                <p className="text-sm text-muted-foreground">
                                    Choose the character style that matches your student profile. This only changes your capybara's look.
                                </p>
                            </div>
                            <Select
                                value={genderForm.data.gender || 'unset'}
                                onValueChange={(gender) => genderForm.setData('gender', gender === 'unset' ? '' : gender)}
                            >
                                <SelectTrigger aria-label="Capybara character style">
                                    <SelectValue placeholder="Choose a style" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="unset">Not set</SelectItem>
                                    <SelectItem value="male">Male</SelectItem>
                                    <SelectItem value="female">Female</SelectItem>
                                </SelectContent>
                            </Select>
                            {genderForm.errors.gender && (
                                <p className="text-sm text-destructive">{genderForm.errors.gender}</p>
                            )}
                            <Button type="submit" variant="outline" disabled={genderForm.processing}>
                                {genderForm.processing ? 'Saving...' : 'Save appearance'}
                            </Button>
                        </form>
                        <Button asChild variant="outline" className="mt-4">
                            <Link href="/settings/profile">Manage account</Link>
                        </Button>
                    </section>
                )}
                {showSubjects && (
                    <section className="overflow-hidden rounded-xl border bg-card">
                        <div className="flex flex-wrap items-center justify-between gap-4 border-b p-5">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    {grades
                                        ? 'Academic results'
                                        : 'Enrolled subjects'}
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {grades
                                        ? 'Only results released by the registrar appear here.'
                                        : 'Your recorded enrollments across academic terms.'}
                                </p>
                            </div>
                            {overview && (
                                <Button asChild variant="ghost">
                                    <Link href="/student/subjects">
                                        View all{' '}
                                        <ArrowUpRight className="size-4" />
                                    </Link>
                                </Button>
                            )}
                        </div>
                        <div className="flex flex-wrap gap-3 p-5">
                            <Input
                                aria-label="Search subjects"
                                placeholder="Search by subject code or title…"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                className="max-w-sm"
                            />
                            <select
                                aria-label="Academic term"
                                value={term}
                                onChange={(event) =>
                                    setTerm(event.target.value)
                                }
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                <option value="all">All academic terms</option>
                                {terms.map((name) => (
                                    <option key={name}>{name}</option>
                                ))}
                            </select>
                        </div>
                        {(
                            section === 'student.subjects'
                                ? subjectCards.length
                                : filtered.length
                        ) ? (
                            section === 'student.subjects' ? (
                                <div className="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-3">
                                    {subjectCards.map((row) => (
                                        <Link
                                            key={row.id}
                                            href={`/student/subjects/${row.offering_id}`}
                                            className="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-blue-600"
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                                    <BookOpen className="size-5" />
                                                </div>
                                                <Badge variant="secondary">
                                                    {row.section}
                                                </Badge>
                                            </div>
                                            <p className="mt-5 text-xs font-semibold tracking-wide text-blue-700">
                                                {row.code}
                                            </p>
                                            <h3 className="mt-1 text-lg font-semibold text-slate-900 group-hover:text-blue-800">
                                                {row.title}
                                            </h3>
                                            <p className="mt-2 text-sm text-muted-foreground">
                                                {row.term} · {row.units} units
                                            </p>
                                            <p className="mt-4 border-t pt-3 text-sm text-slate-600">
                                                {row.instructor ??
                                                    'Instructor to be announced'}
                                            </p>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {row.schedule ??
                                                    'Schedule to be announced'}
                                            </p>
                                            <span className="mt-5 inline-flex items-center gap-1 text-sm font-medium text-blue-700">
                                                Open subject{' '}
                                                <ArrowUpRight className="size-4" />
                                            </span>
                                        </Link>
                                    ))}
                                </div>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <caption className="sr-only">
                                            {grades
                                                ? 'Published grades'
                                                : 'Enrolled subjects'}
                                        </caption>
                                        <thead className="bg-muted/50 text-xs text-muted-foreground">
                                            <tr>
                                                {[
                                                    'Subject',
                                                    'Term / section',
                                                    'Units',
                                                    grades
                                                        ? 'Final grade'
                                                        : 'Schedule',
                                                    'Status',
                                                ].map((label) => (
                                                    <th
                                                        key={label}
                                                        scope="col"
                                                        className="px-5 py-3 font-medium"
                                                    >
                                                        {label}
                                                    </th>
                                                ))}
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {filtered.map((row) => (
                                                <tr
                                                    key={row.id}
                                                    className="border-t"
                                                >
                                                    <td className="px-5 py-4">
                                                        <p className="font-semibold">
                                                            {row.code}
                                                        </p>
                                                        <p className="mt-1 text-muted-foreground">
                                                            {row.title}
                                                        </p>
                                                    </td>
                                                    <td className="px-5 py-4">
                                                        {row.term}
                                                        <p className="text-muted-foreground">
                                                            {row.section}
                                                        </p>
                                                    </td>
                                                    <td className="px-5 py-4">
                                                        {row.units}
                                                    </td>
                                                    <td className="px-5 py-4">
                                                        {grades ? (
                                                            (row.grade ??
                                                            'Not yet published')
                                                        ) : (
                                                            <>
                                                                {row.schedule ??
                                                                    'To be announced'}
                                                                <p className="text-xs text-muted-foreground">
                                                                    {[
                                                                        row.room,
                                                                        row.instructor,
                                                                    ]
                                                                        .filter(
                                                                            Boolean,
                                                                        )
                                                                        .join(
                                                                            ' · ',
                                                                        )}
                                                                </p>
                                                            </>
                                                        )}
                                                    </td>
                                                    <td className="px-5 py-4">
                                                        <Badge variant="secondary">
                                                            {row.status}
                                                        </Badge>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )
                        ) : (
                            <div className="px-5 py-12 text-center">
                                <BookOpen className="mx-auto mb-3 size-8 text-muted-foreground" />
                                <p className="font-medium">
                                    {enrollments.length
                                        ? 'No matching subjects'
                                        : 'No enrollment records yet'}
                                </p>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    {enrollments.length
                                        ? 'Try a different search or academic term.'
                                        : 'Your subjects will appear once the registrar records your enrollment.'}
                                </p>
                            </div>
                        )}
                        {grades && (
                            <p className="border-t p-5 text-xs text-muted-foreground">
                                For reference only. Request an official
                                transcript from the registrar. Grade
                                interpretation follows your institution’s
                                policy.
                            </p>
                        )}
                    </section>
                )}
                {showAnnouncements && (
                    <section className="rounded-xl border bg-card p-5">
                        <div className="mb-5 flex items-center gap-3">
                            <Megaphone className="size-5 text-blue-700 dark:text-blue-400" />
                            <h2 className="text-lg font-semibold">
                                Acadex announcements
                            </h2>
                        </div>
                        {announcements.data.length ? (
                            <div className="divide-y">
                                {announcements.data.map((item) => (
                                    <article
                                        key={item.id}
                                        className="py-5 first:pt-0"
                                    >
                                        <Badge variant="outline">
                                            {item.category}
                                        </Badge>
                                        <h3 className="mt-3 font-semibold">
                                            {item.title}
                                        </h3>
                                        <p className="mt-2 text-sm whitespace-pre-wrap text-muted-foreground">
                                            {item.body}
                                        </p>
                                        <AnnouncementImageCarousel
                                            images={item.images}
                                        />
                                    </article>
                                ))}
                            </div>
                        ) : (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                You’re all caught up. No current announcements.
                            </p>
                        )}
                        <div className="flex justify-between">
                            {announcements.prev_page_url && (
                                <Button asChild variant="outline">
                                    <Link href={announcements.prev_page_url}>
                                        Previous
                                    </Link>
                                </Button>
                            )}
                            {announcements.next_page_url && (
                                <Button asChild variant="outline">
                                    <Link href={announcements.next_page_url}>
                                        Next
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </section>
                )}
                <footer className="pb-4 text-xs text-muted-foreground">
                    {branding.site_name} · Student services
                </footer>
            </div>
        </>
    );
}
Dashboard.layout = {
    breadcrumbs: [{ title: 'Student portal', href: '/dashboard' }],
};
