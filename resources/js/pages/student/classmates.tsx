import { Head } from '@inertiajs/react';
import { BookOpen, UsersRound } from 'lucide-react';
import { useState } from 'react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import DashboardLayout from '@/layouts/dashboard-layout';

type Classmate = {
    id: number;
    name: string;
    section?: string | null;
    photo_url: string | null;
};
type SubjectClass = {
    id: string;
    course: string;
    section: string;
    term: string | null;
    classmates: Classmate[];
};
type SectionClass = {
    id: string;
    name: string;
    term: string | null;
    subjects: string[];
    classmates: Classmate[];
};

function ClassmateCards({
    classmates,
    sectionLabel = false,
}: {
    classmates: Classmate[];
    sectionLabel?: boolean;
}) {
    if (!classmates.length)
        return (
            <p className="mt-4 rounded-xl bg-muted/40 p-5 text-sm text-muted-foreground">
                No other enrolled students found for this{' '}
                {sectionLabel ? 'section' : 'subject'} yet.
            </p>
        );
    return (
        <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {classmates.map((classmate) => (
                <article
                    key={classmate.id}
                    className="flex items-center gap-3 rounded-xl border bg-background p-3"
                >
                    <Avatar className="size-12 border">
                        <AvatarImage
                            src={classmate.photo_url ?? undefined}
                            alt={`${classmate.name}'s profile photo`}
                        />
                        <AvatarFallback className="bg-blue-100 font-semibold text-blue-800">
                            {classmate.name
                                .split(/\s+/)
                                .slice(0, 2)
                                .map((part) => part[0])
                                .join('')
                                .toUpperCase()}
                        </AvatarFallback>
                    </Avatar>
                    <div className="min-w-0">
                        <p className="truncate font-medium">{classmate.name}</p>
                        {!sectionLabel && (
                            <p className="text-xs text-muted-foreground">
                                Section {classmate.section ?? 'Unassigned'}
                            </p>
                        )}
                    </div>
                </article>
            ))}
        </div>
    );
}

export default function Classmates({
    sections,
    classes,
}: {
    sections: SectionClass[];
    classes: SubjectClass[];
}) {
    const [view, setView] = useState<'sections' | 'subjects'>('sections');
    const hasSections = sections.length > 0;
    const activeView = !hasSections && classes.length ? 'subjects' : view;
    return (
        <>
            <Head title="My classmates" />
            <main className="mx-auto max-w-6xl space-y-7 p-5 md:p-8">
                <header>
                    <p className="text-sm font-semibold tracking-wide text-blue-700 uppercase">
                        Student portal
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold">
                        My classmates
                    </h1>
                    <p className="mt-2 max-w-2xl text-muted-foreground">
                        Browse classmates by your assigned section, or by
                        subject to find students sharing a class with you across
                        sections.
                    </p>
                </header>
                <div
                    className="inline-flex rounded-xl border bg-card p-1"
                    role="tablist"
                    aria-label="Classmate view"
                >
                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeView === 'sections'}
                        onClick={() => setView('sections')}
                        className={`rounded-lg px-4 py-2 text-sm font-medium ${activeView === 'sections' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-muted'}`}
                    >
                        <UsersRound className="mr-2 inline size-4" />
                        By section
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeView === 'subjects'}
                        onClick={() => setView('subjects')}
                        className={`rounded-lg px-4 py-2 text-sm font-medium ${activeView === 'subjects' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-muted'}`}
                    >
                        <BookOpen className="mr-2 inline size-4" />
                        By subject
                    </button>
                </div>
                {activeView === 'sections' ? (
                    sections.length ? (
                        <div className="space-y-5">
                            {sections.map((section) => (
                                <section
                                    key={section.id}
                                    className="rounded-2xl border bg-card p-5 shadow-sm md:p-6"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-3 border-b pb-4">
                                        <div>
                                            <h2 className="text-lg font-semibold">
                                                Section {section.name}
                                            </h2>
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {section.term ?? 'Current term'}{' '}
                                                · {section.subjects.length}{' '}
                                                enrolled{' '}
                                                {section.subjects.length === 1
                                                    ? 'subject'
                                                    : 'subjects'}
                                            </p>
                                        </div>
                                        <span className="rounded-full bg-blue-50 px-3 py-1 text-sm font-medium text-blue-800">
                                            {section.classmates.length}{' '}
                                            {section.classmates.length === 1
                                                ? 'classmate'
                                                : 'classmates'}
                                        </span>
                                    </div>
                                    <ClassmateCards
                                        classmates={section.classmates}
                                        sectionLabel
                                    />
                                </section>
                            ))}
                        </div>
                    ) : (
                        <div className="rounded-2xl border bg-card p-8 text-center text-muted-foreground">
                            <UsersRound className="mx-auto mb-3 size-9 text-blue-400" />
                            <p>
                                No assigned section found for the current term.
                            </p>
                            <p className="mt-1 text-sm">
                                If you are an irregular student, use the By
                                subject view.
                            </p>
                        </div>
                    )
                ) : classes.length ? (
                    <div className="space-y-5">
                        {classes.map((subject) => (
                            <section
                                key={subject.id}
                                className="rounded-2xl border bg-card p-5 shadow-sm md:p-6"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3 border-b pb-4">
                                    <div>
                                        <h2 className="text-lg font-semibold">
                                            {subject.course}
                                        </h2>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {subject.term ?? 'Current term'} ·
                                            Your section: {subject.section}
                                        </p>
                                    </div>
                                    <span className="rounded-full bg-blue-50 px-3 py-1 text-sm font-medium text-blue-800">
                                        {subject.classmates.length}{' '}
                                        {subject.classmates.length === 1
                                            ? 'classmate'
                                            : 'classmates'}
                                    </span>
                                </div>
                                <ClassmateCards
                                    classmates={subject.classmates}
                                />
                            </section>
                        ))}
                    </div>
                ) : (
                    <div className="rounded-2xl border bg-card p-8 text-center text-muted-foreground">
                        <BookOpen className="mx-auto mb-3 size-9 text-blue-400" />
                        <p>
                            You are not enrolled in any active subject sections
                            this term.
                        </p>
                    </div>
                )}
            </main>
        </>
    );
}

Classmates.layout = (page: React.ReactNode) => (
    <DashboardLayout
        breadcrumbs={[
            { title: 'Student portal', href: '/dashboard' },
            { title: 'My classmates', href: '/student/classmates' },
        ]}
    >
        {page}
    </DashboardLayout>
);
