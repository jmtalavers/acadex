import { Head, router, useForm } from '@inertiajs/react';
import { Ban, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { EmptyState, PageHeader } from '@/components/campus';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import DashboardLayout from '@/layouts/dashboard-layout';

type Payment = {
    id: number;
    student: string;
    studentNumber: string;
    description: string;
    amount: string;
    method: string;
    reference: string | null;
    receiptNo: string;
    receivedOn: string;
    status: 'issued' | 'cancelled';
    cashier: string;
    cancellationReason: string | null;
};
type Cashier = { id: number; name: string };
type Action = { payment: Payment; type: 'cancel' | 'delete' };
type PaginatedPayments = {
    data: Payment[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
const peso = (amount: string | number) =>
    `PHP ${Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

export default function Receipts({
    payments,
    cashiers,
    filters,
}: {
    payments: PaginatedPayments;
    cashiers: Cashier[];
    filters: { search: string; status: string; cashier: string };
}) {
    const [action, setAction] = useState<Action | null>(null);
    const form = useForm({ reason: '' });
    const applyFilter = (key: 'search' | 'status' | 'cashier', value: string) =>
        router.get(
            '/accounting/receipt-management',
            { ...filters, [key]: value },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    return (
        <>
            <Head title="OR management" />
            <DashboardLayout
                breadcrumbs={[
                    { title: 'Accounting dashboard', href: '/accounting' },
                    {
                        title: 'OR management',
                        href: '/accounting/receipt-management',
                    },
                ]}
            >
                <div className="space-y-6">
                    <PageHeader
                        eyebrow="Accounting / Finance"
                        title="OR management"
                        description="Find issued receipts, review cancellations, and correct an OR by cancelling or deleting its record."
                    />
                    <section className="overflow-hidden rounded-xl border bg-card">
                        <div className="grid gap-3 border-b p-4 sm:grid-cols-2 lg:grid-cols-[minmax(220px,1fr)_180px_220px]">
                            <div className="relative">
                                <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    className="pl-9"
                                    aria-label="Search official receipts"
                                    placeholder="Search OR, student, or description"
                                    defaultValue={filters.search}
                                    onChange={(event) =>
                                        applyFilter(
                                            'search',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-1">
                                <Label
                                    htmlFor="or-status-filter"
                                    className="text-xs"
                                >
                                    Status
                                </Label>
                                <select
                                    id="or-status-filter"
                                    className="h-10 rounded-md border bg-background px-3 text-sm"
                                    value={filters.status}
                                    onChange={(event) =>
                                        applyFilter(
                                            'status',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="all">All statuses</option>
                                    <option value="issued">Issued</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div className="grid gap-1">
                                <Label
                                    htmlFor="or-cashier-filter"
                                    className="text-xs"
                                >
                                    Cashier
                                </Label>
                                <select
                                    id="or-cashier-filter"
                                    className="h-10 rounded-md border bg-background px-3 text-sm"
                                    value={filters.cashier}
                                    onChange={(event) =>
                                        applyFilter(
                                            'cashier',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="all">All cashiers</option>
                                    {cashiers.map((cashier) => (
                                        <option
                                            key={cashier.id}
                                            value={cashier.id}
                                        >
                                            {cashier.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                        {payments.data.length === 0 ? (
                            <div className="p-8">
                                <EmptyState
                                    title="No receipts found"
                                    description="Try a different search or filter. Payments will appear here when recorded."
                                />
                            </div>
                        ) : (
                            <div className="divide-y">
                                {payments.data.map((payment) => (
                                    <article
                                        key={payment.id}
                                        className="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5"
                                    >
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-mono font-semibold">
                                                    OR {payment.receiptNo}
                                                </p>
                                                <span
                                                    className={`rounded-full px-2.5 py-1 text-xs font-medium capitalize ${payment.status === 'issued' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700'}`}
                                                >
                                                    {payment.status}
                                                </span>
                                            </div>
                                            <p className="mt-1 font-medium">
                                                {payment.student}{' '}
                                                <span className="font-normal text-muted-foreground">
                                                    ({payment.studentNumber})
                                                </span>
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {payment.description} ·{' '}
                                                {payment.method.replace(
                                                    '_',
                                                    ' ',
                                                )}{' '}
                                                · {payment.receivedOn} ·
                                                Cashier: {payment.cashier}
                                            </p>
                                            {payment.cancellationReason && (
                                                <p className="mt-1 text-sm text-rose-700">
                                                    Cancellation reason:{' '}
                                                    {payment.cancellationReason}
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2 sm:justify-end">
                                            <span
                                                className={`mr-2 font-semibold ${payment.status === 'issued' ? 'text-emerald-700' : 'text-muted-foreground line-through'}`}
                                            >
                                                {peso(payment.amount)}
                                            </span>
                                            <a
                                                className="mr-2 text-sm font-medium text-primary underline-offset-4 hover:underline"
                                                href={`/accounting/receipts/${payment.id}`}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                View / print OR
                                            </a>
                                            {payment.status === 'issued' && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        form.reset();
                                                        setAction({
                                                            payment,
                                                            type: 'cancel',
                                                        });
                                                    }}
                                                >
                                                    <Ban className="mr-1.5 size-4" />
                                                    Cancel
                                                </Button>
                                            )}
                                            <Button
                                                size="sm"
                                                variant="destructive"
                                                onClick={() => {
                                                    form.reset();
                                                    setAction({
                                                        payment,
                                                        type: 'delete',
                                                    });
                                                }}
                                            >
                                                <Trash2 className="mr-1.5 size-4" />
                                                Delete
                                            </Button>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        )}
                        <footer className="flex flex-wrap items-center justify-between gap-3 border-t p-4">
                            <p className="text-sm text-muted-foreground">
                                Showing {payments.data.length} of{' '}
                                {payments.total} receipts · Page{' '}
                                {payments.current_page} of {payments.last_page}
                            </p>
                            <div className="flex gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={!payments.prev_page_url}
                                    onClick={() =>
                                        payments.prev_page_url &&
                                        router.get(
                                            payments.prev_page_url,
                                            {},
                                            {
                                                preserveState: true,
                                                preserveScroll: true,
                                            },
                                        )
                                    }
                                >
                                    Previous
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={!payments.next_page_url}
                                    onClick={() =>
                                        payments.next_page_url &&
                                        router.get(
                                            payments.next_page_url,
                                            {},
                                            {
                                                preserveState: true,
                                                preserveScroll: true,
                                            },
                                        )
                                    }
                                >
                                    Next
                                </Button>
                            </div>
                        </footer>
                    </section>
                    <Dialog
                        open={action !== null}
                        onOpenChange={(open) => {
                            if (!open) setAction(null);
                        }}
                    >
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>
                                    {action?.type === 'delete'
                                        ? 'Permanently delete this OR?'
                                        : 'Cancel this OR?'}
                                </DialogTitle>
                                <DialogDescription>
                                    {action?.type === 'delete'
                                        ? 'This removes the receipt and payment from the ledger. Its OR number returns to the available serials for the booklet. The audit log keeps the deletion record.'
                                        : 'This marks the OR as cancelled and keeps it in the records. Its serial stays used and the payment no longer counts toward the student balance.'}
                                </DialogDescription>
                            </DialogHeader>
                            {action && (
                                <div className="rounded-lg border bg-muted/20 p-4 text-sm">
                                    <p className="text-muted-foreground">
                                        OR number
                                    </p>
                                    <p className="font-mono font-semibold">
                                        {action.payment.receiptNo}
                                    </p>
                                    <p className="mt-3 text-muted-foreground">
                                        Student
                                    </p>
                                    <p className="font-medium">
                                        {action.payment.student} (
                                        {action.payment.studentNumber})
                                    </p>
                                </div>
                            )}
                            <form
                                id="or-management-action"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    if (!action) return;
                                    const options = {
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            setAction(null);
                                            form.reset();
                                        },
                                    };
                                    if (action.type === 'cancel')
                                        form.patch(
                                            `/accounting/payments/${action.payment.id}/cancel`,
                                            options,
                                        );
                                    else
                                        form.delete(
                                            `/accounting/payments/${action.payment.id}`,
                                            options,
                                        );
                                }}
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="or-action-reason">
                                        Reason (required)
                                    </Label>
                                    <Input
                                        id="or-action-reason"
                                        required
                                        minLength={5}
                                        maxLength={255}
                                        value={form.data.reason}
                                        onChange={(event) =>
                                            form.setData(
                                                'reason',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Explain why this OR is being changed"
                                    />
                                    <InputError message={form.errors.reason} />
                                </div>
                            </form>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setAction(null)}
                                >
                                    Go back
                                </Button>
                                <Button
                                    type="submit"
                                    form="or-management-action"
                                    variant={
                                        action?.type === 'delete'
                                            ? 'destructive'
                                            : 'default'
                                    }
                                    disabled={form.processing}
                                >
                                    {form.processing
                                        ? 'Saving...'
                                        : action?.type === 'delete'
                                          ? 'Delete OR'
                                          : 'Cancel OR'}
                                </Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                </div>
            </DashboardLayout>
        </>
    );
}
