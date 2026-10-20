import { Head } from '@inertiajs/react';
import { EmptyState, PageHeader, StatCard } from '@/components/campus';
import DashboardLayout from '@/layouts/dashboard-layout';

type Charge = {
    id: number;
    description: string;
    term: string | null;
    amount: string;
    paid: string;
    dueOn: string | null;
};
type Payment = {
    id: number;
    description: string;
    amount: string;
    method: string;
    reference: string | null;
    receiptNo: string;
    receivedOn: string;
    status: 'issued' | 'cancelled';
    cancellationReason: string | null;
};
const peso = (amount: string | number) =>
    `PHP ${Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

export default function StudentFinance({
    charges,
    payments,
}: {
    charges: Charge[];
    payments: Payment[];
}) {
    const balance = charges.reduce(
        (sum, charge) => sum + Number(charge.amount) - Number(charge.paid),
        0,
    );
    const billed = charges.reduce(
        (sum, charge) => sum + Number(charge.amount),
        0,
    );
    const paid = charges.reduce((sum, charge) => sum + Number(charge.paid), 0);
    return (
        <>
            <Head title="My finances" />
            <DashboardLayout
                breadcrumbs={[
                    { title: 'Student dashboard', href: '/student' },
                    { title: 'My finances', href: '/student/finance' },
                ]}
            >
                <div className="space-y-6">
                    <PageHeader
                        eyebrow="Student portal / Account"
                        title="My finances"
                        description="Review your current bills, payments recorded by Accounting, and remaining balance."
                    />
                    <section className="grid gap-4 sm:grid-cols-3">
                        <StatCard
                            title="Total billed"
                            value={peso(billed)}
                            tone="info"
                        />
                        <StatCard
                            title="Payments recorded"
                            value={peso(paid)}
                            tone="success"
                        />
                        <StatCard
                            title="Current balance"
                            value={peso(balance)}
                            description={
                                balance > 0
                                    ? 'Please contact Accounting for payment arrangements.'
                                    : 'All recorded bills are paid.'
                            }
                            tone={balance > 0 ? 'danger' : 'success'}
                        />
                    </section>
                    <section className="rounded-xl border bg-card">
                        <div className="border-b p-5">
                            <h2 className="font-semibold">My bills</h2>
                        </div>
                        {charges.length ? (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[600px] text-left text-sm">
                                    <thead className="bg-muted/40 text-xs text-muted-foreground">
                                        <tr>
                                            <th className="px-5 py-3">
                                                Charge
                                            </th>
                                            <th className="px-5 py-3">Term</th>
                                            <th className="px-5 py-3">
                                                Due date
                                            </th>
                                            <th className="px-5 py-3 text-right">
                                                Billed
                                            </th>
                                            <th className="px-5 py-3 text-right">
                                                Paid
                                            </th>
                                            <th className="px-5 py-3 text-right">
                                                Balance
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {charges.map((charge) => {
                                            const chargeBalance =
                                                Number(charge.amount) -
                                                Number(charge.paid);
                                            return (
                                                <tr key={charge.id}>
                                                    <td className="px-5 py-3 font-medium">
                                                        {charge.description}
                                                    </td>
                                                    <td className="px-5 py-3">
                                                        {charge.term ??
                                                            'General'}
                                                    </td>
                                                    <td className="px-5 py-3">
                                                        {charge.dueOn ??
                                                            'No due date'}
                                                    </td>
                                                    <td className="px-5 py-3 text-right">
                                                        {peso(charge.amount)}
                                                    </td>
                                                    <td className="px-5 py-3 text-right font-medium text-emerald-700 dark:text-emerald-400">
                                                        {peso(charge.paid)}
                                                    </td>
                                                    <td
                                                        className={`px-5 py-3 text-right font-semibold ${chargeBalance <= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400'}`}
                                                    >
                                                        {peso(chargeBalance)}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <EmptyState
                                title="No bills on your account"
                                description="New charges will appear here after Accounting issues them."
                            />
                        )}
                    </section>
                    <section className="rounded-xl border bg-card">
                        <div className="border-b p-5">
                            <h2 className="font-semibold">Payment history</h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Payments appear here after they are recorded by
                                Accounting.
                            </p>
                        </div>
                        {payments.length ? (
                            <div className="divide-y">
                                {payments.map((payment) => (
                                    <div
                                        key={payment.id}
                                        className="flex flex-wrap items-center justify-between gap-3 p-4"
                                    >
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-medium">
                                                    {payment.description}
                                                </p>
                                                {payment.status ===
                                                    'cancelled' && (
                                                    <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                        Cancelled
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-xs text-muted-foreground capitalize">
                                                {payment.method.replace(
                                                    '_',
                                                    ' ',
                                                )}{' '}
                                                | {payment.receivedOn} | OR{' '}
                                                {payment.receiptNo}
                                                {payment.reference
                                                    ? ` | Ref ${payment.reference}`
                                                    : ''}
                                            </p>
                                            {payment.cancellationReason && (
                                                <p className="mt-1 text-xs text-rose-700 dark:text-rose-300">
                                                    Reason:{' '}
                                                    {payment.cancellationReason}
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-3">
                                            <span
                                                className={`font-semibold ${payment.status === 'cancelled' ? 'text-muted-foreground line-through' : 'text-emerald-700 dark:text-emerald-400'}`}
                                            >
                                                {peso(payment.amount)}
                                            </span>
                                            <a
                                                className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                                                href={`/accounting/receipts/${payment.id}`}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                View receipt
                                            </a>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <EmptyState title="No payments recorded yet" />
                        )}
                    </section>
                </div>
            </DashboardLayout>
        </>
    );
}
