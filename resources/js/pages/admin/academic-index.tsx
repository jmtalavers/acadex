import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    BookOpen,
    Building2,
    CalendarDays,
    GraduationCap,
    UsersRound,
} from 'lucide-react';
import { PageHeader } from '@/components/campus';
import { Badge } from '@/components/ui/badge';
import DashboardLayout from '@/layouts/dashboard-layout';

type Resource = { slug: string; title: string; records: number };
const descriptions: Record<string, string> = {
    'academic-years': 'Set school-year date ranges and archive old years.',
    'academic-terms':
        'Configure semesters, enrollment dates, and the current term.',
    colleges: 'Organize the institution into colleges.',
    departments: 'Manage departments and their parent colleges.',
    programs: 'Maintain degree programs and their departments.',
    sections:
        'Add sections under a degree program and year level; subject offerings will show matching sections only.',
    courses:
        'Manage the subject catalog, subject codes, and lecture or laboratory units.',
    'course-prerequisites':
        'Set prerequisite and co-requisite rules between subjects.',
    'course-offerings':
        'Prepare subject sections for a term, review approved faculty assignments, and open registration when ready.',
    curricula: 'Maintain versioned curricula by program and effective year.',
    'curriculum-courses':
        'Place required and elective subjects in a curriculum by year and semester.',
    students: 'Link student accounts to programs and curriculum versions.',
    faculty: 'Link faculty accounts to departments and employment status.',
};
const icons = [
    CalendarDays,
    CalendarDays,
    Building2,
    Building2,
    GraduationCap,
    UsersRound,
    BookOpen,
    BookOpen,
    BookOpen,
    GraduationCap,
    BookOpen,
    UsersRound,
    UsersRound,
];

export default function AcademicIndex({
    resources,
}: {
    resources: Resource[];
}) {
    return (
        <>
            <Head title="Academic setup" />
            <DashboardLayout>
                <PageHeader
                    eyebrow="Registrar / Academic setup"
                    title="Academic setup"
                    description="A degree program (such as BSIT) contains individual subjects (such as IT-101). Subject offerings place those subjects into sections for an academic term."
                />
                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {resources.map((resource, index) => {
                        const Icon = icons[index] ?? BookOpen;
                        return (
                            <Link
                                key={resource.slug}
                                href={`/admin/academic/${resource.slug}`}
                                className="group rounded-2xl border bg-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring"
                            >
                                <div className="flex items-start justify-between gap-4">
                                    <span className="rounded-xl bg-blue-50 p-3 text-blue-700">
                                        <Icon className="size-5" />
                                    </span>
                                    <Badge variant="secondary">
                                        {resource.records} records
                                    </Badge>
                                </div>
                                <h2 className="mt-5 font-semibold">
                                    {resource.title}
                                </h2>
                                <p className="mt-2 min-h-10 text-sm leading-5 text-muted-foreground">
                                    {descriptions[resource.slug]}
                                </p>
                                <span className="mt-4 inline-flex items-center gap-2 text-sm font-medium text-blue-700">
                                    Manage records{' '}
                                    <ArrowRight className="size-4 transition group-hover:translate-x-1" />
                                </span>
                            </Link>
                        );
                    })}
                </section>
            </DashboardLayout>
        </>
    );
}

AcademicIndex.layout = {
    breadcrumbs: [{ title: 'Academic setup', href: '/admin/academic' }],
};
