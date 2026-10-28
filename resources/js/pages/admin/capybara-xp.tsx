import { Head, Link, useForm } from '@inertiajs/react';
import { RotateCcw, ShieldCheck, Sparkles } from 'lucide-react';
import { type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import DashboardLayout from '@/layouts/dashboard-layout';

type Transaction = {
    id: number;
    student: string;
    teacher: string;
    class: string;
    activity: string;
    reason: string;
    xp: number;
    level: number;
    date: string | null;
    reversed: boolean;
    reversalReason: string | null;
};

function AwardRow({ transaction }: { transaction: Transaction }) {
    const form = useForm({ reason: '' });

    function reverse(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(`/admin/capybara-xp/${transaction.id}/reverse`, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <article className="rounded-xl border p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 className="font-semibold">{transaction.student} · +{transaction.xp} XP</h3>
                    <p className="text-sm text-muted-foreground">{transaction.class} · {transaction.activity} · Level {transaction.level}</p>
                    <p className="mt-1 text-xs text-muted-foreground">Awarded by {transaction.teacher} · {transaction.date}</p>
                </div>
                <span className={`rounded-full px-3 py-1 text-xs font-medium ${transaction.reversed ? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'}`}>
                    {transaction.reversed ? 'Reversed' : 'Active'}
                </span>
            </div>
            <p className="mt-3 text-sm">{transaction.reason}</p>
            {transaction.reversed ? (
                <p className="mt-3 rounded-md bg-muted p-3 text-sm text-muted-foreground">Correction: {transaction.reversalReason}</p>
            ) : (
                <form onSubmit={reverse} className="mt-4 flex flex-col gap-2 sm:flex-row sm:items-end">
                    <label className="flex-1 space-y-1 text-sm font-medium">
                        Correction reason
                        <input className="h-10 w-full rounded-md border bg-background px-3 font-normal" maxLength={500} required minLength={5} placeholder="Explain why this award needs correction" value={form.data.reason} onChange={(event) => form.setData('reason', event.target.value)} />
                        {form.errors.reason && <span className="block text-sm text-destructive">{form.errors.reason}</span>}
                    </label>
                    <Button type="submit" variant="outline" disabled={form.processing || !form.data.reason.trim()}>
                        <RotateCcw className="size-4" /> {form.processing ? 'Reversing…' : 'Reverse award'}
                    </Button>
                </form>
            )}
        </article>
    );
}

export default function CapybaraXp({ transactions }: { transactions: { data: Transaction[]; links?: { url: string | null; label: string; active: boolean }[] } }) {
    return (
        <DashboardLayout breadcrumbs={[{ title: 'Admin Portal', href: '/admin' }, { title: 'Capybara XP review', href: '/admin/capybara-xp' }]}>
            <Head title="Capybara XP Review" />
            <div className="space-y-6">
                <header>
                    <div className="mb-2 inline-flex items-center gap-2 rounded-full bg-violet-100 px-3 py-1 text-sm font-medium text-violet-950"><ShieldCheck className="size-4" /> Administrator tool</div>
                    <h1 className="text-3xl font-bold tracking-tight">Capybara XP review</h1>
                    <p className="mt-1 max-w-2xl text-muted-foreground">Review teacher awards. Corrections create a linked compensating entry in the permanent XP ledger.</p>
                </header>
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2"><Sparkles className="size-5 text-amber-600" /> Teacher award ledger</CardTitle>
                        <CardDescription>Only school administrators and super administrators can correct awards.</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {transactions.data.length === 0 && <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">There are no teacher awards to review.</p>}
                        {transactions.data.map((transaction) => <AwardRow key={transaction.id} transaction={transaction} />)}
                        {transactions.links && transactions.links.length > 3 && <nav className="flex flex-wrap gap-2" aria-label="XP ledger pages">
                            {transactions.links.map((link, index) => link.url
                                ? <Link key={index} href={link.url} className={`rounded-md border px-3 py-1 text-sm ${link.active ? 'bg-muted font-medium' : 'hover:bg-muted'}`} preserveScroll>{link.label.replace(/&laquo;|&raquo;/g, '')}</Link>
                                : <span key={index} className="rounded-md border px-3 py-1 text-sm text-muted-foreground">{link.label.replace(/&laquo;|&raquo;/g, '')}</span>)}
                        </nav>}
                    </CardContent>
                </Card>
            </div>
        </DashboardLayout>
    );
}
