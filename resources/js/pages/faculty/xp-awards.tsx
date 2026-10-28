import { Head, Link, router, useForm } from '@inertiajs/react';
import { Check, CircleHelp, Search, Sparkles, UsersRound } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { CapybaraSprite } from '@/components/capybara-sprite';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import DashboardLayout from '@/layouts/dashboard-layout';

type Appearance = { key: string; name: string };
type CharacterStyle = 'male' | 'female' | 'neutral';
type ClassOption = { id: number; label: string };
type StudentOption = { id: number; name: string; level: number; appearance: Appearance; characterStyle: CharacterStyle };
type Activity = { key: string; label: string; xp: number };
type Award = {
    id: number;
    date: string | null;
    course: string;
    section: string;
    activity: string;
    reason: string;
    xpEach: number;
    students: { name: string; xp: number; level: number; appearance: Appearance; characterStyle: CharacterStyle; reversed: boolean }[];
};

export default function XpAwards({
    classes,
    selectedOfferingId,
    roster,
    activities,
    limits,
    history,
}: {
    classes: ClassOption[];
    selectedOfferingId: number | null;
    roster: StudentOption[];
    activities: Activity[];
    limits: { daily_total_xp: number; daily_per_student_xp: number; max_students_per_award: number };
    history: { data: Award[]; links?: { url: string | null; label: string; active: boolean }[] };
}) {
    const [search, setSearch] = useState('');
    const form = useForm({
        offering_id: selectedOfferingId ?? '',
        student_ids: [] as number[],
        activity: activities[0]?.key ?? '',
        reason: '',
        idempotency_key: crypto.randomUUID(),
    });
    const selectedActivity = activities.find((activity) => activity.key === form.data.activity);
    const filteredRoster = roster.filter((student) => student.name.toLowerCase().includes(search.toLowerCase()));
    const allVisibleSelected = filteredRoster.length > 0 && filteredRoster.every((student) => form.data.student_ids.includes(student.id));

    function toggleStudent(id: number) {
        form.setData(
            'student_ids',
            form.data.student_ids.includes(id)
                ? form.data.student_ids.filter((studentId) => studentId !== id)
                : [...form.data.student_ids, id],
        );
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/faculty/xp-awards', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('student_ids', 'reason');
                form.setData('idempotency_key', crypto.randomUUID());
            },
        });
    }

    return (
        <DashboardLayout breadcrumbs={[{ title: 'Faculty Portal', href: '/faculty' }, { title: 'Student Rewards', href: '/faculty/xp-awards' }]}>
            <Head title="Student Rewards · Capybara XP" />
            <div className="space-y-5">
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <div className="mb-2 inline-flex items-center gap-2 rounded-full bg-amber-100 px-3 py-1 text-sm font-medium text-amber-950"><Sparkles className="size-4" /> Faculty Portal</div>
                        <h1 className="text-3xl font-bold tracking-tight">Student Rewards</h1>
                        <p className="mt-1 max-w-2xl text-muted-foreground">Award capybara XP for participation, recitation, assignments, teamwork, and class activities.</p>
                    </div>
                    <div className="rounded-xl border bg-card px-4 py-3 text-sm text-muted-foreground">Daily limit: {limits.daily_total_xp} XP total · {limits.daily_per_student_xp} per student</div>
                </header>

                <div className="grid gap-4 xl:grid-cols-[.82fr_1.18fr_.95fr]">
                    <form className="contents" onSubmit={submit}>
                        <Card className="min-w-0">
                            <CardHeader className="pb-3">
                                <CardTitle className="flex items-center gap-2 text-base"><UsersRound className="size-4 text-sky-600" /> Select students</CardTitle>
                                <CardDescription>{form.data.student_ids.length} selected · up to {limits.max_students_per_award} per award</CardDescription>
                                <div className="flex h-9 items-center gap-2 rounded-md border px-2.5"><Search className="size-4 text-muted-foreground" /><input aria-label="Search students" className="min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground" placeholder="Search students..." value={search} onChange={(event) => setSearch(event.target.value)} /></div>
                                <Button type="button" size="sm" variant="ghost" className="w-fit px-2" disabled={filteredRoster.length === 0} onClick={() => {
                                    const visibleIds = new Set(filteredRoster.map((student) => student.id));
                                    form.setData('student_ids', allVisibleSelected ? form.data.student_ids.filter((id) => !visibleIds.has(id)) : [...new Set([...form.data.student_ids, ...visibleIds])]);
                                }}>{allVisibleSelected ? 'Clear visible selection' : 'Select visible students'}</Button>
                            </CardHeader>
                            <CardContent className="pt-0">
                                <div className="max-h-[430px] space-y-1 overflow-y-auto">
                                    {!selectedOfferingId && <p className="rounded-lg bg-muted/40 p-4 text-sm text-muted-foreground">Choose an assigned class in Award details.</p>}
                                    {selectedOfferingId !== null && filteredRoster.length === 0 && <p className="rounded-lg bg-muted/40 p-4 text-sm text-muted-foreground">No students match this search.</p>}
                                    {filteredRoster.map((student) => {
                                        const checked = form.data.student_ids.includes(student.id);
                                        return (
                                            <label key={student.id} className="flex cursor-pointer items-center gap-2 rounded-lg border border-transparent px-2 py-1.5 hover:border-sky-100 hover:bg-sky-50/70">
                                                <input type="checkbox" checked={checked} onChange={() => toggleStudent(student.id)} className="size-4 accent-sky-600" />
                                                <CapybaraSprite stage={student.appearance.key} gender={student.characterStyle} size="sm" className="size-10" />
                                                <span className="min-w-0 flex-1"><span className="block truncate text-sm font-semibold text-slate-800">{student.name}</span><span className="text-[10px] text-slate-500">Capybara · Level {student.level}</span></span>
                                                {checked && <Check className="size-4 text-sky-700" />}
                                            </label>
                                        );
                                    })}
                                </div>
                                {form.errors.student_ids && <p className="mt-2 text-sm text-destructive">{form.errors.student_ids}</p>}
                                {form.data.student_ids.length > limits.max_students_per_award && <p className="mt-2 text-sm text-destructive">Choose no more than {limits.max_students_per_award} students.</p>}
                            </CardContent>
                        </Card>

                        <Card className="min-w-0">
                            <CardHeader className="pb-3">
                                <CardTitle className="flex items-center gap-2 text-base"><Sparkles className="size-4 text-amber-600" /> Award details</CardTitle>
                                <CardDescription>Pick an assigned class and a classroom activity.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <label className="block space-y-1.5 text-sm font-medium">Class
                                    <select className="h-10 w-full rounded-md border bg-background px-3 font-normal" value={selectedOfferingId ?? ''} onChange={(event) => router.get('/faculty/xp-awards', event.target.value ? { offering_id: event.target.value } : {})}>
                                        <option value="">Choose an assigned class</option>
                                        {classes.map((classOption) => <option key={classOption.id} value={classOption.id}>{classOption.label}</option>)}
                                    </select>
                                </label>
                                <label className="block space-y-1.5 text-sm font-medium">Activity category
                                    <select className="h-10 w-full rounded-md border bg-background px-3 font-normal" value={form.data.activity} onChange={(event) => form.setData('activity', event.target.value)}>
                                        {activities.map((activity) => <option key={activity.key} value={activity.key}>{activity.label} (+{activity.xp} XP)</option>)}
                                    </select>
                                </label>
                                <label className="block space-y-1.5 text-sm font-medium">Reason / notes <span className="font-normal text-muted-foreground">(required)</span>
                                    <textarea className="min-h-32 w-full resize-y rounded-md border bg-background px-3 py-2 font-normal" placeholder="Describe what the student did" maxLength={500} value={form.data.reason} onChange={(event) => form.setData('reason', event.target.value)} />
                                    {form.errors.reason && <span className="block text-sm text-destructive">{form.errors.reason}</span>}
                                </label>
                                <div className="rounded-xl bg-sky-50 p-3 text-sm text-sky-950 dark:bg-sky-950/40 dark:text-sky-100">
                                    <p className="font-semibold">{form.data.student_ids.length} students · {selectedActivity ? selectedActivity.xp * form.data.student_ids.length : 0} XP total</p>
                                    <p className="mt-1 flex items-center gap-1.5 text-xs"><CircleHelp className="size-3.5" /> Student emotes never award XP.</p>
                                </div>
                                {form.errors.activity && <p className="text-sm text-destructive">{form.errors.activity}</p>}
                                <Button type="submit" className="w-full" disabled={form.processing || !selectedOfferingId || form.data.student_ids.length === 0 || !form.data.reason.trim()}>
                                    <Sparkles className="size-4" /> {form.processing ? 'Awarding…' : `Award ${selectedActivity?.xp ?? 0} XP to ${form.data.student_ids.length} student${form.data.student_ids.length === 1 ? '' : 's'}`}
                                </Button>
                            </CardContent>
                        </Card>
                    </form>

                    <Card className="min-w-0">
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base"><UsersRound className="size-4 text-emerald-700" /> Recent awards</CardTitle>
                            <CardDescription>Recent activity in your assigned classes.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {history.data.length === 0 && <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">No XP awards yet.</p>}
                            {history.data.map((award) => (
                                <article key={award.id} className="rounded-xl border p-3">
                                    <div className="flex items-start justify-between gap-2"><div className="min-w-0"><h3 className="truncate text-sm font-bold">{award.activity}</h3><p className="truncate text-xs text-muted-foreground">{award.course} · {award.section}</p></div><span className="shrink-0 text-xs font-bold text-emerald-700">+{award.xpEach} XP</span></div>
                                    <p className="mt-1 line-clamp-2 text-xs text-slate-600">{award.reason}</p>
                                    <div className="mt-2 space-y-1.5">
                                        {award.students.slice(0, 4).map((student, index) => <div key={`${award.id}-${index}`} className="flex items-center gap-2">
                                            <CapybaraSprite stage={student.appearance.key} gender={student.characterStyle} size="sm" className="size-8" />
                                            <span className="min-w-0 flex-1 truncate text-xs font-medium">{student.name}{student.reversed ? ' · corrected' : ''}</span>
                                            <span className="text-[10px] text-slate-500">Lv. {student.level}</span>
                                        </div>)}
                                        {award.students.length > 4 && <p className="pl-10 text-[10px] text-muted-foreground">and {award.students.length - 4} more students</p>}
                                    </div>
                                    <time className="mt-2 block text-[10px] text-muted-foreground">{award.date}</time>
                                </article>
                            ))}
                            {history.links && history.links.length > 3 && <nav className="flex flex-wrap gap-1" aria-label="Award history pages">
                                {history.links.map((link, index) => link.url
                                    ? <Link key={index} href={link.url} className={`rounded-md border px-2.5 py-1 text-xs ${link.active ? 'bg-muted font-medium' : 'hover:bg-muted'}`} preserveScroll>{link.label.replace(/&laquo;|&raquo;/g, '')}</Link>
                                    : <span key={index} className="rounded-md border px-2.5 py-1 text-xs text-muted-foreground">{link.label.replace(/&laquo;|&raquo;/g, '')}</span>)}
                            </nav>}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </DashboardLayout>
    );
}
