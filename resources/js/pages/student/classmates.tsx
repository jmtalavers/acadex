import { Head } from '@inertiajs/react';
import { UsersRound } from 'lucide-react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';

type Classmate = { id: number; name: string; section: string | null; photo_url: string | null };
type ClassSection = { id: string; course: string; term: string | null; classmates: Classmate[] };

export default function Classmates({ classes }: { classes: ClassSection[] }) {
    return <>
        <Head title="My classmates" />
        <main className="mx-auto max-w-6xl space-y-7 p-5 md:p-8">
            <header>
                <p className="text-sm font-semibold uppercase tracking-wide text-blue-700">Student portal</p>
                <h1 className="mt-2 text-3xl font-semibold">My classmates</h1>
                <p className="mt-2 text-muted-foreground">See everyone taking the same subject this term, including students from other sections.</p>
            </header>
            {classes.length === 0 ? <div className="rounded-2xl border bg-white p-8 text-center text-muted-foreground"><UsersRound className="mx-auto mb-3 size-9 text-blue-400"/><p>You are not enrolled in any active subject sections.</p></div> : <div className="space-y-5">
                {classes.map((section) => <section key={section.id} className="rounded-2xl border bg-white p-5 shadow-sm md:p-6">
                    <div className="flex flex-wrap items-start justify-between gap-2 border-b pb-4">
                        <div><h2 className="text-lg font-semibold">{section.course}</h2><p className="mt-1 text-sm text-muted-foreground">{section.term ?? 'Current term'} · All sections</p></div>
                        <span className="rounded-full bg-blue-50 px-3 py-1 text-sm font-medium text-blue-800">{section.classmates.length} {section.classmates.length === 1 ? 'classmate' : 'classmates'}</span>
                    </div>
                    {section.classmates.length ? <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {section.classmates.map((classmate) => <article key={classmate.id} className="flex items-center gap-3 rounded-xl border p-3">
                            <Avatar className="size-12 border"><AvatarImage src={classmate.photo_url ?? undefined} alt={`${classmate.name}'s profile photo`} /><AvatarFallback className="bg-blue-100 font-semibold text-blue-800">{classmate.name.split(/\s+/).slice(0, 2).map((part) => part[0]).join('').toUpperCase()}</AvatarFallback></Avatar>
                            <div className="min-w-0"><p className="truncate font-medium">{classmate.name}</p><p className="text-xs text-muted-foreground">Section {classmate.section ?? 'Unassigned'}</p></div>
                        </article>)}
                    </div> : <p className="mt-4 text-sm text-muted-foreground">You are the only student currently enrolled in this subject this term.</p>}
                </section>)}
            </div>}
        </main>
    </>;
}

Classmates.layout = (page: React.ReactNode) => <DashboardLayout breadcrumbs={[{ title: 'Student portal', href: '/dashboard' }, { title: 'My classmates', href: '/student/classmates' }]}>{page}</DashboardLayout>;
