import { Head, Link } from '@inertiajs/react';
import { BookOpen } from 'lucide-react';
import { Button } from '@/components/ui/button';
import DashboardLayout from '@/layouts/dashboard-layout';
export default function Classes({
    classes,
}: {
    classes: {
        id: number;
        course: string;
        section: string;
        term: string | null;
        students: number;
    }[];
}) {
    return (
        <>
            <Head title="My classes" />
            <main className="mx-auto max-w-6xl space-y-6 p-6">
                <header>
                    <p className="text-sm font-semibold text-blue-700">
                        FACULTY PORTAL
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold">My classes</h1>
                    <p className="mt-2 text-muted-foreground">
                        Open a class for announcements, conversations, and
                        attendance. Encode grades in the separate Grading
                        module.
                    </p>
                </header>
                {classes.length === 0 ? (
                    <div className="rounded-2xl border bg-white p-8 text-muted-foreground">
                        No classes are assigned to your faculty account.
                    </div>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2">
                        {classes.map((item) => (
                            <article
                                key={item.id}
                                className="rounded-2xl border bg-white p-5"
                            >
                                <BookOpen className="size-5 text-blue-600" />
                                <h2 className="mt-3 font-semibold">
                                    {item.course}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {item.section} · {item.term ?? 'Term'}
                                </p>
                                <p className="mt-2 text-sm">
                                    {item.students} enrolled students
                                </p>
                                <Button asChild className="mt-4">
                                    <Link href={`/faculty/classes/${item.id}`}>
                                        Open class
                                    </Link>
                                </Button>
                            </article>
                        ))}
                    </div>
                )}
            </main>
        </>
    );
}
Classes.layout = (page: React.ReactNode) => (
    <DashboardLayout
        breadcrumbs={[
            { title: 'Faculty dashboard', href: '/dashboard' },
            { title: 'My classes', href: '/faculty/classes' },
        ]}
    >
        {page}
    </DashboardLayout>
);
