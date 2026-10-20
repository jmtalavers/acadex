import { Head, router, useForm } from '@inertiajs/react';
import {
    Ban,
    CalendarDays,
    CheckCircle2,
    FileText,
    Pencil,
    Trash2,
    UsersRound,
} from 'lucide-react';
import { useState } from 'react';
import { PageHeader, StatCard, EmptyState } from '@/components/campus';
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

type Fee = {
    id: number;
    code: string;
    name: string;
    amount: string;
    term: string | null;
    termId: number | null;
    dueOn: string | null;
    active: boolean;
};
type Charge = {
    id: number;
    student: string;
    studentNumber: string;
    programId: number;
    program: string;
    feeItemId: number | null;
    feeCode: string | null;
    feeName: string;
    description: string;
    term: string | null;
    amount: string;
    paid: string;
    dueOn: string | null;
    status: string;
};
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
    cashierId: number;
    cashier: string;
    cancellationReason: string | null;
};
type Student = { id: number; name: string; number: string };
type Program = { id: number; label: string };
type ReceiptBooklet = {
    id: number;
    code: string;
    prefix: string;
    nextNumber: number;
    endNumber: number;
    padding: number;
    availableNumbers: number[];
};
type ReceiptBookletRecord = ReceiptBooklet & {
    cashierId: number;
    cashier: string;
    startNumber: number;
    status: 'active' | 'exhausted' | 'closed';
};
type Cashier = { id: number; name: string };
type Summary = {
    outstanding: string;
    overdue: string;
    collectedThisMonth: string;
    openCharges: number;
};

const peso = (amount: string | number) =>
    `PHP ${Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
const bookletNumber = (booklet?: ReceiptBooklet) =>
    booklet
        ? `${booklet.prefix}${String(booklet.nextNumber).padStart(booklet.padding, '0')}`
        : '';
const availableBookletNumbers = (booklet?: ReceiptBooklet) =>
    booklet?.availableNumbers.map(
        (serial) =>
            `${booklet.prefix}${String(serial).padStart(booklet.padding, '0')}`,
    ) ?? [];
const suggestedBookletNumber = (booklet?: ReceiptBooklet) => {
    if (!booklet) return '';
    if (booklet.nextNumber <= booklet.endNumber) return bookletNumber(booklet);
    return availableBookletNumbers(booklet)[0] ?? '';
};

function RecordPagination({
    id,
    total,
    page,
    pageSize,
    onPageChange,
    onPageSizeChange,
}: {
    id: string;
    total: number;
    page: number;
    pageSize: number;
    onPageChange: (page: number) => void;
    onPageSizeChange: (pageSize: number) => void;
}) {
    const pageCount = Math.max(1, Math.ceil(total / pageSize));
    const currentPage = Math.min(page, pageCount);
    const firstRecord = total === 0 ? 0 : (currentPage - 1) * pageSize + 1;
    const lastRecord = Math.min(currentPage * pageSize, total);
    return (
        <div className="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 text-sm">
            <p className="text-muted-foreground">
                Showing {firstRecord}-{lastRecord} of {total}
            </p>
            <div className="flex items-center gap-2">
                <Label
                    className="text-xs text-muted-foreground"
                    htmlFor={`${id}-records-per-page`}
                >
                    Per page
                </Label>
                <select
                    id={`${id}-records-per-page`}
                    className="h-9 rounded-md border bg-background px-2 text-sm"
                    value={pageSize}
                    onChange={(event) => {
                        onPageSizeChange(Number(event.target.value));
                        onPageChange(1);
                    }}
                >
                    {[10, 25, 50].map((size) => (
                        <option key={size} value={size}>
                            {size}
                        </option>
                    ))}
                </select>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={currentPage <= 1}
                    onClick={() => onPageChange(currentPage - 1)}
                >
                    Previous
                </Button>
                <span className="min-w-16 text-center text-xs text-muted-foreground">
                    Page {currentPage} of {pageCount}
                </span>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={currentPage >= pageCount}
                    onClick={() => onPageChange(currentPage + 1)}
                >
                    Next
                </Button>
            </div>
        </div>
    );
}

function PaymentRow({
    charge,
    myBooklets,
}: {
    charge: Charge;
    myBooklets: ReceiptBooklet[];
}) {
    const [open, setOpen] = useState(false);
    const payment = useForm({
        amount: '',
        method: 'cash',
        reference: '',
        receipt_booklet_id: myBooklets[0] ? String(myBooklets[0].id) : '',
        official_receipt_no: suggestedBookletNumber(myBooklets[0]),
        received_on: new Date().toISOString().slice(0, 10),
    });
    const balance = Number(charge.amount) - Number(charge.paid);
    return (
        <>
            <tr className="border-b last:border-0">
                <td className="px-4 py-3">
                    <p className="font-medium">{charge.student}</p>
                    <p className="text-xs text-muted-foreground">
                        {charge.studentNumber}
                    </p>
                </td>
                <td className="px-4 py-3">
                    <p>{charge.description}</p>
                    <p className="text-xs text-muted-foreground">
                        {charge.term ?? 'No term'}
                        {charge.dueOn ? `  |  Due ${charge.dueOn}` : ''}
                    </p>
                </td>
                <td className="px-4 py-3 text-right">{peso(charge.amount)}</td>
                <td className="px-4 py-3 text-right">{peso(charge.paid)}</td>
                <td
                    className={`px-4 py-3 text-right font-semibold ${balance <= 0 ? 'text-emerald-700 dark:text-emerald-400' : charge.status === 'overdue' ? 'text-rose-700 dark:text-rose-400' : 'text-amber-800 dark:text-amber-300'}`}
                >
                    {peso(balance)}
                </td>
                <td className="px-4 py-3">
                    <span
                        className={`rounded-full px-2.5 py-1 text-xs font-medium capitalize ${charge.status === 'paid' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : charge.status === 'partial' ? 'bg-amber-50 text-amber-800 dark:bg-amber-950 dark:text-amber-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950 dark:text-rose-300'}`}
                    >
                        {charge.status}
                    </span>
                </td>
                <td className="px-4 py-3 text-right">
                    {balance > 0 && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setOpen(!open)}
                        >
                            {open ? 'Close' : 'Record payment'}
                        </Button>
                    )}
                </td>
            </tr>
            {open && (
                <tr className="border-b bg-muted/20">
                    <td colSpan={7} className="min-w-0 p-4">
                        <form
                            className="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3"
                            onSubmit={(event) => {
                                event.preventDefault();
                                payment.post(
                                    `/accounting/charges/${charge.id}/payments`,
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            payment.reset(
                                                'amount',
                                                'reference',
                                                'official_receipt_no',
                                            );
                                            setOpen(false);
                                        },
                                    },
                                );
                            }}
                        >
                            <div className="grid min-w-0 gap-2">
                                <Label>
                                    Payment amount (balance {peso(balance)})
                                </Label>
                                <Input
                                    type="number"
                                    className="w-full"
                                    min="0.01"
                                    max={balance.toFixed(2)}
                                    step="0.01"
                                    required
                                    value={payment.data.amount}
                                    onChange={(event) =>
                                        payment.setData(
                                            'amount',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={payment.errors.amount} />
                            </div>
                            <div className="grid min-w-0 gap-2">
                                <Label>Method</Label>
                                <select
                                    className="h-10 w-full min-w-0 rounded-md border bg-background px-3"
                                    value={payment.data.method}
                                    onChange={(event) =>
                                        payment.setData(
                                            'method',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {[
                                        'cash',
                                        'bank_transfer',
                                        'gcash',
                                        'card',
                                        'check',
                                        'other',
                                    ].map((method) => (
                                        <option key={method} value={method}>
                                            {method.replace('_', ' ')}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid min-w-0 gap-2">
                                <Label>Reference / receipt no.</Label>
                                <Input
                                    value={payment.data.reference}
                                    className="w-full"
                                    onChange={(event) =>
                                        payment.setData(
                                            'reference',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Optional"
                                />
                                <InputError
                                    message={payment.errors.reference}
                                />
                            </div>
                            <div className="grid min-w-0 gap-2">
                                <Label>OR booklet</Label>
                                <select
                                    required
                                    className="h-10 w-full min-w-0 rounded-md border bg-background px-3"
                                    value={payment.data.receipt_booklet_id}
                                    onChange={(event) => {
                                        const selected = myBooklets.find(
                                            (booklet) =>
                                                String(booklet.id) ===
                                                event.target.value,
                                        );
                                        payment.setData((data) => ({
                                            ...data,
                                            receipt_booklet_id:
                                                event.target.value,
                                            official_receipt_no:
                                                suggestedBookletNumber(
                                                    selected,
                                                ),
                                        }));
                                    }}
                                >
                                    <option value="">
                                        Select assigned booklet
                                    </option>
                                    {myBooklets.map((booklet) => (
                                        <option
                                            key={booklet.id}
                                            value={booklet.id}
                                        >
                                            {booklet.code} | Next{' '}
                                            {suggestedBookletNumber(booklet)}
                                            {booklet.availableNumbers.length >
                                                0 &&
                                                ` | ${booklet.availableNumbers.length} returned`}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    message={payment.errors.receipt_booklet_id}
                                />
                            </div>
                            <div className="grid min-w-0 gap-2">
                                <Label htmlFor="payment-official-receipt">
                                    Official Receipt number
                                </Label>
                                <Input
                                    id="payment-official-receipt"
                                    className="w-full"
                                    value={payment.data.official_receipt_no}
                                    onChange={(event) =>
                                        payment.setData(
                                            'official_receipt_no',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Enter the next or returned OR number"
                                    maxLength={40}
                                />
                                <InputError
                                    message={payment.errors.official_receipt_no}
                                />
                                {myBooklets.find(
                                    (booklet) =>
                                        String(booklet.id) ===
                                        payment.data.receipt_booklet_id,
                                )?.availableNumbers.length ? (
                                    <p className="text-xs text-muted-foreground">
                                        Returned serials available:{' '}
                                        {availableBookletNumbers(
                                            myBooklets.find(
                                                (booklet) =>
                                                    String(booklet.id) ===
                                                    payment.data
                                                        .receipt_booklet_id,
                                            ),
                                        ).join(', ')}
                                    </p>
                                ) : null}
                            </div>
                            <div className="grid min-w-0 gap-2">
                                <Label>Date received</Label>
                                <Input
                                    type="date"
                                    className="w-full"
                                    max={new Date().toISOString().slice(0, 10)}
                                    required
                                    value={payment.data.received_on}
                                    onChange={(event) =>
                                        payment.setData(
                                            'received_on',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={payment.errors.received_on}
                                />
                            </div>
                            <Button
                                className="w-full sm:col-span-2 sm:w-auto sm:justify-self-end xl:col-span-3"
                                disabled={
                                    payment.processing ||
                                    myBooklets.length === 0
                                }
                            >
                                Record payment &amp; issue OR
                            </Button>
                        </form>
                    </td>
                </tr>
            )}
        </>
    );
}

export default function Ledger({
    summary,
    fees,
    charges,
    students,
    terms,
    programs,
    payments,
    booklets,
    myBooklets,
    cashiers,
}: {
    summary: Summary;
    fees: Fee[];
    charges: Charge[];
    students: Student[];
    terms: { id: number; name: string }[];
    programs: Program[];
    payments: Payment[];
    booklets: ReceiptBookletRecord[];
    myBooklets: ReceiptBooklet[];
    cashiers: Cashier[];
}) {
    const feeForm = useForm({
        code: '',
        name: '',
        amount: '',
        academic_term_id: '',
        due_on: '',
    });
    const editFeeForm = useForm({
        code: '',
        name: '',
        amount: '',
        academic_term_id: '',
        due_on: '',
    });
    const bookletForm = useForm({
        booklet_code: '',
        cashier_id: cashiers[0] ? String(cashiers[0].id) : '',
        prefix: '',
        start_number: '',
        end_number: '',
        number_padding: '6',
    });
    const receiptActionForm = useForm({ reason: '' });
    const chargeForm = useForm({ student_id: '', fee_item_id: '', due_on: '' });
    const bulkForm = useForm({ program_id: '', fee_item_id: '', due_on: '' });
    const [bulkReviewOpen, setBulkReviewOpen] = useState(false);
    const [activeTab, setActiveTab] = useState<
        'ledger' | 'billing' | 'booklets' | 'records'
    >('ledger');
    const [ledgerQuery, setLedgerQuery] = useState('');
    const [ledgerCategory, setLedgerCategory] = useState('all');
    const [ledgerProgram, setLedgerProgram] = useState('all');
    const [ledgerFee, setLedgerFee] = useState('all');
    const [editingFee, setEditingFee] = useState<Fee | null>(null);
    const [receiptAction, setReceiptAction] = useState<{
        payment: Payment;
        action: 'cancel' | 'delete';
    } | null>(null);
    const [feeScheduleStatus, setFeeScheduleStatus] = useState<
        'active' | 'inactive'
    >('active');
    const [chargePage, setChargePage] = useState(1);
    const [chargePageSize, setChargePageSize] = useState(10);
    const [feePage, setFeePage] = useState(1);
    const [feePageSize, setFeePageSize] = useState(10);
    const [paymentPage, setPaymentPage] = useState(1);
    const [paymentPageSize, setPaymentPageSize] = useState(10);
    const [paymentCashier, setPaymentCashier] = useState('all');
    const selectedProgram = programs.find(
        (program) => String(program.id) === bulkForm.data.program_id,
    );
    const selectedFee = fees.find(
        (fee) => String(fee.id) === bulkForm.data.fee_item_id && fee.active,
    );
    const selectedDueDate = bulkForm.data.due_on || selectedFee?.dueOn;
    const ledgerPrograms = [
        ...new Map(
            charges.map((charge) => [charge.programId, charge.program]),
        ).entries(),
    ].sort((a, b) => a[1].localeCompare(b[1]));
    const ledgerFees = [
        ...new Map(
            charges
                .filter((charge) => charge.feeItemId !== null)
                .map((charge) => [
                    charge.feeItemId!,
                    { code: charge.feeCode ?? '', name: charge.feeName },
                ]),
        ).entries(),
    ].sort((a, b) => a[1].name.localeCompare(b[1].name));
    const visibleFeeSchedules = fees.filter(
        (fee) => fee.active === (feeScheduleStatus === 'active'),
    );
    const filteredCharges = charges.filter((charge) => {
        const query = ledgerQuery.trim().toLowerCase();
        const matchesQuery =
            !query ||
            [
                charge.student,
                charge.studentNumber,
                charge.description,
                charge.term ?? '',
            ].some((value) => value.toLowerCase().includes(query));
        const matchesCategory =
            ledgerCategory === 'all' ||
            (ledgerCategory === 'outstanding' && charge.status !== 'paid') ||
            charge.status === ledgerCategory;
        const matchesProgram =
            ledgerProgram === 'all' ||
            String(charge.programId) === ledgerProgram;
        const matchesFee =
            ledgerFee === 'all' || String(charge.feeItemId) === ledgerFee;
        return matchesQuery && matchesCategory && matchesProgram && matchesFee;
    });
    const currentChargePage = Math.min(
        chargePage,
        Math.max(1, Math.ceil(filteredCharges.length / chargePageSize)),
    );
    const pagedCharges = filteredCharges.slice(
        (currentChargePage - 1) * chargePageSize,
        currentChargePage * chargePageSize,
    );
    const currentFeePage = Math.min(
        feePage,
        Math.max(1, Math.ceil(visibleFeeSchedules.length / feePageSize)),
    );
    const pagedFeeSchedules = visibleFeeSchedules.slice(
        (currentFeePage - 1) * feePageSize,
        currentFeePage * feePageSize,
    );
    const paymentCashiers = [
        ...new Map(
            payments.map((payment) => [payment.cashierId, payment.cashier]),
        ).entries(),
    ].sort((a, b) => a[1].localeCompare(b[1]));
    const filteredPayments = payments.filter(
        (payment) =>
            paymentCashier === 'all' ||
            String(payment.cashierId) === paymentCashier,
    );
    const currentFilteredPaymentPage = Math.min(
        paymentPage,
        Math.max(1, Math.ceil(filteredPayments.length / paymentPageSize)),
    );
    const pagedPayments = filteredPayments.slice(
        (currentFilteredPaymentPage - 1) * paymentPageSize,
        currentFilteredPaymentPage * paymentPageSize,
    );
    return (
        <>
            <Head title="Finance ledger" />
            <DashboardLayout
                breadcrumbs={[
                    { title: 'Accounting dashboard', href: '/accounting' },
                    { title: 'Finance ledger', href: '/accounting/ledger' },
                ]}
            >
                <div className="space-y-6">
                    <PageHeader
                        eyebrow="Accounting / Finance"
                        title="Finance ledger"
                        description="Review student balances first, then switch tabs for billing, OR booklets, fee schedules, and payment records."
                    />
                    <section className="order-1 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <StatCard
                            title="Outstanding balance"
                            value={peso(summary.outstanding)}
                            description="Across all student ledgers"
                            tone={
                                Number(summary.outstanding) > 0
                                    ? 'danger'
                                    : 'success'
                            }
                        />
                        <StatCard
                            title="Overdue balance"
                            value={peso(summary.overdue)}
                            description="Past-due charges still unpaid"
                            tone={
                                Number(summary.overdue) > 0
                                    ? 'danger'
                                    : 'success'
                            }
                        />
                        <StatCard
                            title="Collected this month"
                            value={peso(summary.collectedThisMonth)}
                            description="Payments received this month"
                            tone="success"
                        />
                        <StatCard
                            title="Open student bills"
                            value={summary.openCharges}
                            description="Unpaid or partly paid charges"
                            tone={
                                summary.openCharges > 0 ? 'warning' : 'success'
                            }
                        />
                    </section>
                    <nav
                        aria-label="Finance ledger sections"
                        className="flex flex-wrap gap-2 rounded-xl border bg-card p-2"
                    >
                        {[
                            ['ledger', 'Student ledger'],
                            ['billing', 'Billing & bulk billing'],
                            ['booklets', 'OR booklets'],
                            ['records', 'Fee schedules & payments'],
                        ].map(([tab, label]) => (
                            <button
                                key={tab}
                                type="button"
                                aria-pressed={activeTab === tab}
                                onClick={() =>
                                    setActiveTab(tab as typeof activeTab)
                                }
                                className={`rounded-lg px-4 py-2.5 text-sm font-medium transition-colors ${activeTab === tab ? 'bg-primary text-primary-foreground shadow-sm' : 'text-muted-foreground hover:bg-muted hover:text-foreground'}`}
                            >
                                {label}
                            </button>
                        ))}
                    </nav>
                    {activeTab === 'billing' && (
                        <section className="grid items-start gap-5 lg:grid-cols-2">
                            <article className="rounded-xl border bg-card p-5">
                                <h2 className="text-lg font-semibold">
                                    Create fee schedule
                                </h2>
                                <p className="mt-1 mb-4 text-sm text-muted-foreground">
                                    Add a reusable fee. The amount is copied to
                                    each bill when issued.
                                </p>
                                <form
                                    className="grid gap-3 sm:grid-cols-2"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        feeForm.post('/accounting/fees', {
                                            preserveScroll: true,
                                            onSuccess: () => feeForm.reset(),
                                        });
                                    }}
                                >
                                    <div className="grid gap-2">
                                        <Label>Fee code</Label>
                                        <Input
                                            required
                                            value={feeForm.data.code}
                                            onChange={(event) =>
                                                feeForm.setData(
                                                    'code',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="TUITION-1ST"
                                        />
                                        <InputError
                                            message={feeForm.errors.code}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Fee name</Label>
                                        <Input
                                            required
                                            value={feeForm.data.name}
                                            onChange={(event) =>
                                                feeForm.setData(
                                                    'name',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Tuition fee"
                                        />
                                        <InputError
                                            message={feeForm.errors.name}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Amount (PHP)</Label>
                                        <Input
                                            type="number"
                                            min="0.01"
                                            step="0.01"
                                            required
                                            value={feeForm.data.amount}
                                            onChange={(event) =>
                                                feeForm.setData(
                                                    'amount',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={feeForm.errors.amount}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Academic term</Label>
                                        <select
                                            className="h-10 rounded-md border bg-background px-3"
                                            value={
                                                feeForm.data.academic_term_id
                                            }
                                            onChange={(event) =>
                                                feeForm.setData(
                                                    'academic_term_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                General fee
                                            </option>
                                            {terms.map((term) => (
                                                <option
                                                    key={term.id}
                                                    value={term.id}
                                                >
                                                    {term.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={
                                                feeForm.errors.academic_term_id
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Default due date</Label>
                                        <Input
                                            type="date"
                                            min={new Date()
                                                .toISOString()
                                                .slice(0, 10)}
                                            value={feeForm.data.due_on}
                                            onChange={(event) =>
                                                feeForm.setData(
                                                    'due_on',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={feeForm.errors.due_on}
                                        />
                                    </div>
                                    <div className="flex items-end">
                                        <Button disabled={feeForm.processing}>
                                            Save fee schedule
                                        </Button>
                                    </div>
                                </form>
                            </article>
                            <article className="rounded-xl border bg-card p-5">
                                <h2 className="text-lg font-semibold">
                                    Issue a student bill
                                </h2>
                                <p className="mt-1 mb-4 text-sm text-muted-foreground">
                                    Choose an active student and fee. You can
                                    adjust the due date for this bill.
                                </p>
                                <form
                                    className="grid gap-3 sm:grid-cols-2"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        chargeForm.post('/accounting/charges', {
                                            preserveScroll: true,
                                            onSuccess: () => chargeForm.reset(),
                                        });
                                    }}
                                >
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label>Student</Label>
                                        <select
                                            required
                                            className="h-10 rounded-md border bg-background px-3"
                                            value={chargeForm.data.student_id}
                                            onChange={(event) =>
                                                chargeForm.setData(
                                                    'student_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Select active student
                                            </option>
                                            {students.map((student) => (
                                                <option
                                                    key={student.id}
                                                    value={student.id}
                                                >
                                                    {student.number} |{' '}
                                                    {student.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={
                                                chargeForm.errors.student_id
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label>Fee schedule</Label>
                                        <select
                                            required
                                            className="h-10 rounded-md border bg-background px-3"
                                            value={chargeForm.data.fee_item_id}
                                            onChange={(event) =>
                                                chargeForm.setData(
                                                    'fee_item_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">Select fee</option>
                                            {fees
                                                .filter((fee) => fee.active)
                                                .map((fee) => (
                                                    <option
                                                        key={fee.id}
                                                        value={fee.id}
                                                    >
                                                        {fee.code} | {fee.name}{' '}
                                                        - {peso(fee.amount)}
                                                        {fee.term
                                                            ? `  |  ${fee.term}`
                                                            : ''}
                                                    </option>
                                                ))}
                                        </select>
                                        <InputError
                                            message={
                                                chargeForm.errors.fee_item_id
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>
                                            Due date (optional override)
                                        </Label>
                                        <Input
                                            type="date"
                                            min={new Date()
                                                .toISOString()
                                                .slice(0, 10)}
                                            value={chargeForm.data.due_on}
                                            onChange={(event) =>
                                                chargeForm.setData(
                                                    'due_on',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={chargeForm.errors.due_on}
                                        />
                                    </div>
                                    <div className="flex items-end">
                                        <Button
                                            disabled={
                                                chargeForm.processing ||
                                                fees.every((fee) => !fee.active)
                                            }
                                        >
                                            Issue bill
                                        </Button>
                                    </div>
                                </form>
                            </article>
                        </section>
                    )}
                    {activeTab === 'booklets' && (
                        <section className="grid items-start gap-5 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
                            <article className="rounded-xl border bg-card p-5">
                                <h2 className="text-lg font-semibold">
                                    Issue OR booklet
                                </h2>
                                <p className="mt-1 mb-4 text-sm text-muted-foreground">
                                    Record the printed booklet serial range and
                                    assign it to the cashier who will use it.
                                </p>
                                <form
                                    className="grid gap-3 sm:grid-cols-2"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        bookletForm.post(
                                            '/accounting/receipt-booklets',
                                            {
                                                preserveScroll: true,
                                                onSuccess: () =>
                                                    bookletForm.reset(
                                                        'booklet_code',
                                                        'prefix',
                                                        'start_number',
                                                        'end_number',
                                                    ),
                                            },
                                        );
                                    }}
                                >
                                    <div className="grid gap-2">
                                        <Label>Booklet reference</Label>
                                        <Input
                                            required
                                            maxLength={50}
                                            value={
                                                bookletForm.data.booklet_code
                                            }
                                            onChange={(event) =>
                                                bookletForm.setData(
                                                    'booklet_code',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="e.g. OR-2026-001"
                                        />
                                        <InputError
                                            message={
                                                bookletForm.errors.booklet_code
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Assign to cashier</Label>
                                        <select
                                            required
                                            className="h-10 rounded-md border bg-background px-3"
                                            value={bookletForm.data.cashier_id}
                                            onChange={(event) =>
                                                bookletForm.setData(
                                                    'cashier_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Select cashier
                                            </option>
                                            {cashiers.map((cashier) => (
                                                <option
                                                    key={cashier.id}
                                                    value={cashier.id}
                                                >
                                                    {cashier.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={
                                                bookletForm.errors.cashier_id
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>OR prefix (optional)</Label>
                                        <Input
                                            maxLength={30}
                                            value={bookletForm.data.prefix}
                                            onChange={(event) =>
                                                bookletForm.setData(
                                                    'prefix',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="e.g. OR-26-"
                                        />
                                        <InputError
                                            message={bookletForm.errors.prefix}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Digits to pad</Label>
                                        <Input
                                            type="number"
                                            min="1"
                                            max="12"
                                            required
                                            value={
                                                bookletForm.data.number_padding
                                            }
                                            onChange={(event) =>
                                                bookletForm.setData(
                                                    'number_padding',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                bookletForm.errors
                                                    .number_padding
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>First serial number</Label>
                                        <Input
                                            type="number"
                                            min="1"
                                            required
                                            value={
                                                bookletForm.data.start_number
                                            }
                                            onChange={(event) =>
                                                bookletForm.setData(
                                                    'start_number',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="1001"
                                        />
                                        <InputError
                                            message={
                                                bookletForm.errors.start_number
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Last serial number</Label>
                                        <Input
                                            type="number"
                                            min="1"
                                            required
                                            value={bookletForm.data.end_number}
                                            onChange={(event) =>
                                                bookletForm.setData(
                                                    'end_number',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="1050"
                                        />
                                        <InputError
                                            message={
                                                bookletForm.errors.end_number
                                            }
                                        />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Button
                                            disabled={
                                                bookletForm.processing ||
                                                cashiers.length === 0
                                            }
                                        >
                                            Issue booklet to cashier
                                        </Button>
                                        {cashiers.length === 0 && (
                                            <p className="mt-2 text-sm text-amber-700">
                                                Create an active Accounting
                                                Staff account before assigning a
                                                booklet.
                                            </p>
                                        )}
                                    </div>
                                </form>
                            </article>
                            <article className="overflow-hidden rounded-xl border bg-card">
                                <div className="border-b p-5">
                                    <h2 className="font-semibold">
                                        OR booklets
                                    </h2>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        Track issued serial ranges and close
                                        booklets that should no longer be used.
                                    </p>
                                </div>
                                {booklets.length === 0 ? (
                                    <div className="p-5">
                                        <EmptyState
                                            title="No OR booklets issued"
                                            description="Add a booklet and assign it to a cashier to enable payment recording."
                                        />
                                    </div>
                                ) : (
                                    <div className="divide-y">
                                        {booklets.map((booklet) => (
                                            <div
                                                key={booklet.id}
                                                className="flex flex-wrap items-center justify-between gap-3 p-4"
                                            >
                                                <div className="min-w-0">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <p className="font-medium">
                                                            {booklet.code}
                                                        </p>
                                                        <span
                                                            className={`rounded-full px-2 py-0.5 text-xs font-medium capitalize ${booklet.status === 'active' ? 'bg-emerald-50 text-emerald-700' : booklet.status === 'exhausted' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-700'}`}
                                                        >
                                                            {booklet.status}
                                                        </span>
                                                    </div>
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        Cashier:{' '}
                                                        {booklet.cashier} |
                                                        Range: {booklet.prefix}
                                                        {String(
                                                            booklet.startNumber,
                                                        ).padStart(
                                                            booklet.padding,
                                                            '0',
                                                        )}
                                                        –{booklet.prefix}
                                                        {String(
                                                            booklet.endNumber,
                                                        ).padStart(
                                                            booklet.padding,
                                                            '0',
                                                        )}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        Next OR:{' '}
                                                        {booklet.status !==
                                                        'active'
                                                            ? '—'
                                                            : booklet.nextNumber <=
                                                                booklet.endNumber
                                                              ? bookletNumber(
                                                                    booklet,
                                                                )
                                                              : 'No new serials'}
                                                        {booklet
                                                            .availableNumbers
                                                            .length > 0 && (
                                                            <>
                                                                {' '}
                                                                | Returned:{' '}
                                                                {booklet.availableNumbers
                                                                    .map(
                                                                        (
                                                                            serial,
                                                                        ) =>
                                                                            `${booklet.prefix}${String(serial).padStart(booklet.padding, '0')}`,
                                                                    )
                                                                    .join(', ')}
                                                            </>
                                                        )}
                                                    </p>
                                                </div>
                                                {booklet.status ===
                                                    'active' && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.patch(
                                                                `/accounting/receipt-booklets/${booklet.id}/close`,
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Close booklet
                                                    </Button>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </article>
                        </section>
                    )}
                    {activeTab === 'billing' && (
                        <section className="overflow-hidden rounded-2xl border bg-card shadow-sm">
                            <header className="flex flex-wrap items-start gap-4 border-b bg-muted/20 p-5 sm:p-6">
                                <div className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                    <UsersRound className="size-5" />
                                </div>
                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h2 className="text-lg font-semibold">
                                            Bulk billing
                                        </h2>
                                        <span className="rounded-full border bg-background px-2.5 py-0.5 text-xs font-medium text-muted-foreground">
                                            By program
                                        </span>
                                    </div>
                                    <p className="mt-1 max-w-2xl text-sm leading-6 text-muted-foreground">
                                        Issue one fee to eligible students in a
                                        program. Existing bills are
                                        automatically skipped, so repeating the
                                        action won’t create duplicates.
                                    </p>
                                </div>
                            </header>
                            <div className="grid gap-6 p-5 sm:p-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(260px,0.8fr)]">
                                <form
                                    className="grid content-start gap-4 sm:grid-cols-2"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        setBulkReviewOpen(true);
                                    }}
                                >
                                    <div className="grid gap-2">
                                        <Label htmlFor="bulk-program">
                                            1. Choose program
                                        </Label>
                                        <select
                                            id="bulk-program"
                                            required
                                            className="h-11 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                            value={bulkForm.data.program_id}
                                            onChange={(event) =>
                                                bulkForm.setData((data) => ({
                                                    ...data,
                                                    program_id:
                                                        event.target.value,
                                                }))
                                            }
                                        >
                                            <option value="">
                                                Select a program
                                            </option>
                                            {programs.map((program) => (
                                                <option
                                                    key={program.id}
                                                    value={program.id}
                                                >
                                                    {program.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={bulkForm.errors.program_id}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="bulk-fee">
                                            2. Choose fee
                                        </Label>
                                        <select
                                            id="bulk-fee"
                                            required
                                            className="h-11 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                            value={bulkForm.data.fee_item_id}
                                            onChange={(event) =>
                                                bulkForm.setData((data) => ({
                                                    ...data,
                                                    fee_item_id:
                                                        event.target.value,
                                                    due_on: '',
                                                }))
                                            }
                                        >
                                            <option value="">
                                                Select a fee schedule
                                            </option>
                                            {fees
                                                .filter((fee) => fee.active)
                                                .map((fee) => (
                                                    <option
                                                        key={fee.id}
                                                        value={fee.id}
                                                    >
                                                        {fee.code} · {fee.name}{' '}
                                                        — {peso(fee.amount)}
                                                        {fee.term
                                                            ? ` · ${fee.term}`
                                                            : ''}
                                                    </option>
                                                ))}
                                        </select>
                                        <InputError
                                            message={
                                                bulkForm.errors.fee_item_id
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="bulk-due-date">
                                            3. Due date{' '}
                                            <span className="font-normal text-muted-foreground">
                                                (optional override)
                                            </span>
                                        </Label>
                                        <Input
                                            id="bulk-due-date"
                                            type="date"
                                            value={bulkForm.data.due_on}
                                            onChange={(event) =>
                                                bulkForm.setData(
                                                    'due_on',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            {selectedFee?.dueOn &&
                                            !bulkForm.data.due_on
                                                ? `Uses the fee schedule date: ${selectedFee.dueOn}.`
                                                : 'If left blank, the fee schedule’s due date will be used.'}
                                        </p>
                                        <InputError
                                            message={bulkForm.errors.due_on}
                                        />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Button
                                            type="submit"
                                            className="w-full sm:w-auto"
                                            disabled={
                                                !programs.length ||
                                                !fees.some((fee) => fee.active)
                                            }
                                        >
                                            Review bulk bill
                                        </Button>
                                    </div>
                                </form>
                                <aside className="rounded-xl border bg-muted/20 p-4 sm:p-5">
                                    <div className="flex items-center gap-2 font-medium">
                                        <FileText className="size-4 text-primary" />
                                        Billing summary
                                    </div>
                                    {selectedProgram && selectedFee ? (
                                        <div className="mt-4 space-y-3 text-sm">
                                            <div>
                                                <p className="text-xs text-muted-foreground">
                                                    Program
                                                </p>
                                                <p className="mt-0.5 font-medium">
                                                    {selectedProgram.label}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-xs text-muted-foreground">
                                                    Fee being issued
                                                </p>
                                                <p className="mt-0.5 font-medium">
                                                    {selectedFee.name}
                                                </p>
                                                <p className="text-base font-semibold text-primary">
                                                    {peso(selectedFee.amount)}{' '}
                                                    <span className="text-xs font-normal text-muted-foreground">
                                                        per student
                                                    </span>
                                                </p>
                                            </div>
                                            <div className="flex items-start gap-2 rounded-lg border bg-background p-3 text-xs leading-5 text-muted-foreground">
                                                <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                                                <span>
                                                    {selectedFee.term
                                                        ? `Only active students enrolled in ${selectedFee.term} are included.`
                                                        : 'Active students with an enrollment are included.'}{' '}
                                                    Students who already have
                                                    this bill are skipped.
                                                </span>
                                            </div>
                                            <div className="flex items-center gap-2 text-xs text-muted-foreground">
                                                <CalendarDays className="size-4" />
                                                {selectedDueDate
                                                    ? `Due ${selectedDueDate}`
                                                    : 'No due date set'}
                                            </div>
                                        </div>
                                    ) : (
                                        <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                            Choose a program and fee to review
                                            the billing scope before issuing
                                            bills.
                                        </p>
                                    )}
                                    {!programs.length && (
                                        <p className="mt-3 text-xs text-amber-700">
                                            No active programs are available.
                                        </p>
                                    )}
                                    {!fees.some((fee) => fee.active) && (
                                        <p className="mt-3 text-xs text-amber-700">
                                            Create or activate a fee schedule
                                            first.
                                        </p>
                                    )}
                                </aside>
                            </div>
                            <Dialog
                                open={bulkReviewOpen}
                                onOpenChange={setBulkReviewOpen}
                            >
                                <DialogContent>
                                    <DialogHeader>
                                        <DialogTitle>
                                            Confirm bulk billing
                                        </DialogTitle>
                                        <DialogDescription>
                                            Review the selected program and fee
                                            before creating student bills.
                                        </DialogDescription>
                                    </DialogHeader>
                                    <div className="space-y-3 rounded-lg border bg-muted/20 p-4 text-sm">
                                        <div className="flex justify-between gap-4">
                                            <span className="text-muted-foreground">
                                                Program
                                            </span>
                                            <span className="text-right font-medium">
                                                {selectedProgram?.label}
                                            </span>
                                        </div>
                                        <div className="flex justify-between gap-4">
                                            <span className="text-muted-foreground">
                                                Fee
                                            </span>
                                            <span className="text-right font-medium">
                                                {selectedFee?.name} ·{' '}
                                                {peso(
                                                    selectedFee?.amount ?? '0',
                                                )}
                                            </span>
                                        </div>
                                        <div className="flex justify-between gap-4">
                                            <span className="text-muted-foreground">
                                                Due date
                                            </span>
                                            <span className="text-right font-medium">
                                                {selectedDueDate ?? 'None'}
                                            </span>
                                        </div>
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        Only eligible active students will be
                                        billed. Previously issued bills will be
                                        skipped.
                                    </p>
                                    <DialogFooter>
                                        <Button
                                            variant="outline"
                                            onClick={() =>
                                                setBulkReviewOpen(false)
                                            }
                                        >
                                            Go back
                                        </Button>
                                        <Button
                                            disabled={
                                                bulkForm.processing ||
                                                !selectedFee ||
                                                !selectedProgram
                                            }
                                            onClick={() =>
                                                bulkForm.post(
                                                    '/accounting/charges/bulk',
                                                    {
                                                        preserveScroll: true,
                                                        onSuccess: () => {
                                                            bulkForm.reset();
                                                            setBulkReviewOpen(
                                                                false,
                                                            );
                                                        },
                                                    },
                                                )
                                            }
                                        >
                                            {bulkForm.processing
                                                ? 'Issuing bills…'
                                                : 'Confirm and issue bills'}
                                        </Button>
                                    </DialogFooter>
                                </DialogContent>
                            </Dialog>
                        </section>
                    )}
                    {activeTab === 'ledger' && (
                        <section className="overflow-hidden rounded-xl border bg-card">
                            <div className="space-y-4 border-b p-5">
                                <div>
                                    <h2 className="text-lg font-semibold">
                                        Student ledger
                                    </h2>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        Record partial or full payments. Saved
                                        payments cannot be edited or deleted.
                                    </p>
                                </div>
                                {charges.length > 0 && (
                                    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                        <div className="grid gap-2">
                                            <Label htmlFor="ledger-search">
                                                Search ledger
                                            </Label>
                                            <Input
                                                id="ledger-search"
                                                type="search"
                                                placeholder="Student name, ID, bill, or term"
                                                value={ledgerQuery}
                                                onChange={(event) =>
                                                    setLedgerQuery(
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="ledger-category">
                                                Filter by category
                                            </Label>
                                            <select
                                                id="ledger-category"
                                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                                value={ledgerCategory}
                                                onChange={(event) =>
                                                    setLedgerCategory(
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="all">
                                                    All bills
                                                </option>
                                                <option value="outstanding">
                                                    Outstanding
                                                </option>
                                                <option value="unpaid">
                                                    Unpaid
                                                </option>
                                                <option value="partial">
                                                    Partially paid
                                                </option>
                                                <option value="overdue">
                                                    Overdue
                                                </option>
                                                <option value="paid">
                                                    Paid
                                                </option>
                                            </select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="ledger-program">
                                                Filter by program
                                            </Label>
                                            <select
                                                id="ledger-program"
                                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                                value={ledgerProgram}
                                                onChange={(event) =>
                                                    setLedgerProgram(
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="all">
                                                    All programs
                                                </option>
                                                {ledgerPrograms.map(
                                                    ([id, label]) => (
                                                        <option
                                                            key={id}
                                                            value={id}
                                                        >
                                                            {label}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="ledger-fee">
                                                Filter by fee name or code
                                            </Label>
                                            <select
                                                id="ledger-fee"
                                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                                value={ledgerFee}
                                                onChange={(event) =>
                                                    setLedgerFee(
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="all">
                                                    All fees
                                                </option>
                                                {ledgerFees.map(([id, fee]) => (
                                                    <option key={id} value={id}>
                                                        {fee.name} ({fee.code})
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                )}
                            </div>
                            {charges.length === 0 ? (
                                <div className="p-5">
                                    <EmptyState
                                        title="No student bills yet"
                                        description="Create a fee schedule, then issue it to a student to start the ledger."
                                    />
                                </div>
                            ) : filteredCharges.length === 0 ? (
                                <div className="p-6 text-center text-sm text-muted-foreground">
                                    No bills match these filters. Try another
                                    category or search.
                                </div>
                            ) : (
                                <>
                                    <div className="overflow-x-auto">
                                        <table className="w-full min-w-[900px] text-left text-sm">
                                            <thead className="bg-muted/40 text-xs text-muted-foreground">
                                                <tr>
                                                    {[
                                                        'Student',
                                                        'Charge',
                                                        'Billed',
                                                        'Paid',
                                                        'Balance',
                                                        'Status',
                                                        'Action',
                                                    ].map((heading) => (
                                                        <th
                                                            key={heading}
                                                            className={`px-4 py-3 ${['Billed', 'Paid', 'Balance', 'Action'].includes(heading) ? 'text-right' : ''}`}
                                                        >
                                                            {heading}
                                                        </th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {pagedCharges.map((charge) => (
                                                    <PaymentRow
                                                        key={charge.id}
                                                        charge={charge}
                                                        myBooklets={myBooklets}
                                                    />
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <RecordPagination
                                        id="student-ledger"
                                        total={filteredCharges.length}
                                        page={currentChargePage}
                                        pageSize={chargePageSize}
                                        onPageChange={setChargePage}
                                        onPageSizeChange={setChargePageSize}
                                    />
                                </>
                            )}
                        </section>
                    )}
                    {activeTab === 'records' && (
                        <section className="grid gap-5 lg:grid-cols-2">
                            <article className="overflow-hidden rounded-xl border bg-card">
                                <div className="space-y-4 border-b p-5">
                                    <div>
                                        <h2 className="font-semibold">
                                            Fee schedules
                                        </h2>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            The amount on an issued bill stays
                                            fixed for audit accuracy.
                                        </p>
                                    </div>
                                    <div
                                        className="flex flex-wrap gap-2"
                                        role="tablist"
                                        aria-label="Fee schedule status"
                                    >
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={
                                                feeScheduleStatus === 'active'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            role="tab"
                                            aria-selected={
                                                feeScheduleStatus === 'active'
                                            }
                                            onClick={() =>
                                                setFeeScheduleStatus('active')
                                            }
                                        >
                                            Active (
                                            {
                                                fees.filter((fee) => fee.active)
                                                    .length
                                            }
                                            )
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={
                                                feeScheduleStatus === 'inactive'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            role="tab"
                                            aria-selected={
                                                feeScheduleStatus === 'inactive'
                                            }
                                            onClick={() =>
                                                setFeeScheduleStatus('inactive')
                                            }
                                        >
                                            Deactivated (
                                            {
                                                fees.filter(
                                                    (fee) => !fee.active,
                                                ).length
                                            }
                                            )
                                        </Button>
                                    </div>
                                </div>
                                {visibleFeeSchedules.length ? (
                                    <>
                                        <div className="divide-y">
                                            {pagedFeeSchedules.map((fee) => (
                                                <div
                                                    key={fee.id}
                                                    className="flex flex-wrap items-center justify-between gap-3 p-4"
                                                >
                                                    <div>
                                                        <p className="font-medium">
                                                            {fee.code} |{' '}
                                                            {fee.name}
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            {fee.term ??
                                                                'General'}
                                                            {fee.dueOn
                                                                ? `  |  Due ${fee.dueOn}`
                                                                : ''}
                                                        </p>
                                                    </div>
                                                    <div className="flex items-center gap-2">
                                                        <span className="mr-2 font-semibold">
                                                            {peso(fee.amount)}
                                                        </span>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => {
                                                                setEditingFee(
                                                                    fee,
                                                                );
                                                                editFeeForm.setData(
                                                                    {
                                                                        code: fee.code,
                                                                        name: fee.name,
                                                                        amount: fee.amount,
                                                                        academic_term_id:
                                                                            fee.termId
                                                                                ? String(
                                                                                      fee.termId,
                                                                                  )
                                                                                : '',
                                                                        due_on:
                                                                            fee.dueOn ??
                                                                            '',
                                                                    },
                                                                );
                                                                editFeeForm.clearErrors();
                                                            }}
                                                        >
                                                            <Pencil className="mr-1.5 size-4" />
                                                            Edit
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                router.patch(
                                                                    `/accounting/fees/${fee.id}`,
                                                                    {},
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            {fee.active
                                                                ? 'Deactivate'
                                                                : 'Activate'}
                                                        </Button>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                        <RecordPagination
                                            id="fee-schedules"
                                            total={visibleFeeSchedules.length}
                                            page={currentFeePage}
                                            pageSize={feePageSize}
                                            onPageChange={setFeePage}
                                            onPageSizeChange={setFeePageSize}
                                        />
                                    </>
                                ) : (
                                    <div className="p-4">
                                        <EmptyState
                                            title={
                                                feeScheduleStatus === 'active'
                                                    ? 'No active fee schedules'
                                                    : 'No deactivated fee schedules'
                                            }
                                            description={
                                                feeScheduleStatus === 'active'
                                                    ? 'Create a fee schedule or activate one from the Deactivated tab.'
                                                    : 'Deactivated fee schedules will appear here.'
                                            }
                                        />
                                    </div>
                                )}
                            </article>
                            <article className="overflow-hidden rounded-xl border bg-card">
                                <div className="flex flex-wrap items-end justify-between gap-3 border-b p-5">
                                    <div>
                                        <h2 className="font-semibold">
                                            Official receipts and recent
                                            payments
                                        </h2>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            Each payment uses the next serial
                                            from the cashier's assigned booklet.
                                        </p>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="receipt-cashier-filter">
                                            Filter by cashier
                                        </Label>
                                        <select
                                            id="receipt-cashier-filter"
                                            className="h-9 rounded-md border bg-background px-2 text-sm"
                                            value={paymentCashier}
                                            onChange={(event) => {
                                                setPaymentCashier(
                                                    event.target.value,
                                                );
                                                setPaymentPage(1);
                                            }}
                                        >
                                            <option value="all">
                                                All cashiers
                                            </option>
                                            {paymentCashiers.map(
                                                ([id, name]) => (
                                                    <option key={id} value={id}>
                                                        {name}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                    </div>
                                </div>
                                {payments.length === 0 ? (
                                    <div className="p-5">
                                        <EmptyState
                                            title="No payments recorded"
                                            description="Payments and their ORs will appear here after a cashier records them."
                                        />
                                    </div>
                                ) : filteredPayments.length === 0 ? (
                                    <p className="p-5 text-sm text-muted-foreground">
                                        No payment records for this cashier.
                                    </p>
                                ) : (
                                    <>
                                        <div className="divide-y">
                                            {pagedPayments.map((payment) => (
                                                <div
                                                    key={payment.id}
                                                    className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                                                >
                                                    <div className="min-w-0">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <p className="font-medium">
                                                                {
                                                                    payment.student
                                                                }{' '}
                                                                <span className="font-normal text-muted-foreground">
                                                                    {' '}
                                                                    |{' '}
                                                                    {
                                                                        payment.description
                                                                    }
                                                                </span>
                                                            </p>
                                                            <span
                                                                className={`rounded-full px-2 py-0.5 text-xs font-medium ${payment.status === 'cancelled' ? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'}`}
                                                            >
                                                                {payment.status ===
                                                                'cancelled'
                                                                    ? 'Cancelled'
                                                                    : 'Issued'}
                                                            </span>
                                                        </div>
                                                        <p className="mt-1 text-xs text-muted-foreground">
                                                            OR{' '}
                                                            {payment.receiptNo}{' '}
                                                            |{' '}
                                                            {
                                                                payment.studentNumber
                                                            }{' '}
                                                            |{' '}
                                                            {payment.method.replace(
                                                                '_',
                                                                ' ',
                                                            )}{' '}
                                                            |{' '}
                                                            {payment.receivedOn}{' '}
                                                            | Cashier:{' '}
                                                            {payment.cashier}
                                                        </p>
                                                        {payment.cancellationReason && (
                                                            <p className="mt-1 text-xs text-rose-700 dark:text-rose-300">
                                                                Cancellation
                                                                reason:{' '}
                                                                {
                                                                    payment.cancellationReason
                                                                }
                                                            </p>
                                                        )}
                                                    </div>
                                                    <div className="flex flex-wrap items-center gap-2 sm:justify-end">
                                                        <span
                                                            className={`mr-2 font-semibold ${payment.status === 'cancelled' ? 'text-muted-foreground line-through' : 'text-emerald-700 dark:text-emerald-400'}`}
                                                        >
                                                            {peso(
                                                                payment.amount,
                                                            )}
                                                        </span>
                                                        <a
                                                            className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                                                            href={`/accounting/receipts/${payment.id}`}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                        >
                                                            View OR
                                                        </a>
                                                        {payment.status ===
                                                            'issued' && (
                                                            <Button
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() => {
                                                                    receiptActionForm.reset();
                                                                    setReceiptAction(
                                                                        {
                                                                            payment,
                                                                            action: 'cancel',
                                                                        },
                                                                    );
                                                                }}
                                                            >
                                                                <Ban className="mr-1.5 size-4" />
                                                                Cancel OR
                                                            </Button>
                                                        )}
                                                        <Button
                                                            size="sm"
                                                            variant="destructive"
                                                            onClick={() => {
                                                                receiptActionForm.reset();
                                                                setReceiptAction(
                                                                    {
                                                                        payment,
                                                                        action: 'delete',
                                                                    },
                                                                );
                                                            }}
                                                        >
                                                            <Trash2 className="mr-1.5 size-4" />
                                                            Delete OR
                                                        </Button>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                        <RecordPagination
                                            id="recent-payments"
                                            total={filteredPayments.length}
                                            page={currentFilteredPaymentPage}
                                            pageSize={paymentPageSize}
                                            onPageChange={setPaymentPage}
                                            onPageSizeChange={
                                                setPaymentPageSize
                                            }
                                        />
                                    </>
                                )}
                            </article>
                        </section>
                    )}
                    <Dialog
                        open={receiptAction !== null}
                        onOpenChange={(open) => {
                            if (!open) setReceiptAction(null);
                        }}
                    >
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>
                                    {receiptAction?.action === 'delete'
                                        ? 'Permanently delete this OR?'
                                        : 'Cancel this OR?'}
                                </DialogTitle>
                                <DialogDescription>
                                    {receiptAction?.action === 'delete'
                                        ? 'This permanently removes the receipt and payment from the ledger, which updates the student balance. If this is the latest OR in its booklet, that serial becomes available again. An audit entry retains the OR number and reason.'
                                        : 'This marks the OR as cancelled and keeps it visible in the records. Its amount will no longer count toward the student balance.'}
                                </DialogDescription>
                            </DialogHeader>
                            {receiptAction && (
                                <div className="space-y-3 rounded-lg border bg-muted/20 p-4 text-sm">
                                    <p>
                                        <span className="text-muted-foreground">
                                            Official Receipt
                                        </span>
                                        <br />
                                        <span className="font-mono font-semibold">
                                            {receiptAction.payment.receiptNo}
                                        </span>
                                    </p>
                                    <p>
                                        <span className="text-muted-foreground">
                                            Student
                                        </span>
                                        <br />
                                        <span className="font-medium">
                                            {receiptAction.payment.student} (
                                            {
                                                receiptAction.payment
                                                    .studentNumber
                                            }
                                            )
                                        </span>
                                    </p>
                                    <p>
                                        <span className="text-muted-foreground">
                                            Amount
                                        </span>
                                        <br />
                                        <span className="font-semibold">
                                            {peso(receiptAction.payment.amount)}
                                        </span>
                                    </p>
                                </div>
                            )}
                            <form
                                id="receipt-action-form"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    if (!receiptAction) return;
                                    const options = {
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            setReceiptAction(null);
                                            receiptActionForm.reset();
                                        },
                                    };
                                    if (receiptAction.action === 'cancel')
                                        receiptActionForm.patch(
                                            `/accounting/payments/${receiptAction.payment.id}/cancel`,
                                            options,
                                        );
                                    else
                                        receiptActionForm.delete(
                                            `/accounting/payments/${receiptAction.payment.id}`,
                                            options,
                                        );
                                }}
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="receipt-action-reason">
                                        Reason (required)
                                    </Label>
                                    <Input
                                        id="receipt-action-reason"
                                        required
                                        minLength={5}
                                        maxLength={255}
                                        value={receiptActionForm.data.reason}
                                        onChange={(event) =>
                                            receiptActionForm.setData(
                                                'reason',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Explain why this OR is being changed"
                                    />
                                    <InputError
                                        message={
                                            receiptActionForm.errors.reason
                                        }
                                    />
                                </div>
                            </form>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setReceiptAction(null)}
                                >
                                    Go back
                                </Button>
                                <Button
                                    type="submit"
                                    form="receipt-action-form"
                                    variant={
                                        receiptAction?.action === 'delete'
                                            ? 'destructive'
                                            : 'default'
                                    }
                                    disabled={receiptActionForm.processing}
                                >
                                    {receiptActionForm.processing
                                        ? 'Saving...'
                                        : receiptAction?.action === 'delete'
                                          ? 'Permanently delete OR'
                                          : 'Cancel OR'}
                                </Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                    <Dialog
                        open={editingFee !== null}
                        onOpenChange={(open) => {
                            if (!open) setEditingFee(null);
                        }}
                    >
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Edit fee schedule</DialogTitle>
                                <DialogDescription>
                                    Changes apply to future bills. Existing
                                    student bills keep their original details.
                                </DialogDescription>
                            </DialogHeader>
                            <form
                                id="edit-fee-form"
                                className="grid gap-4 sm:grid-cols-2"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    if (!editingFee) return;
                                    editFeeForm.put(
                                        `/accounting/fees/${editingFee.id}`,
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => {
                                                setEditingFee(null);
                                                editFeeForm.reset();
                                            },
                                        },
                                    );
                                }}
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="edit-fee-code">
                                        Fee code
                                    </Label>
                                    <Input
                                        id="edit-fee-code"
                                        required
                                        value={editFeeForm.data.code}
                                        onChange={(event) =>
                                            editFeeForm.setData(
                                                'code',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={editFeeForm.errors.code}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="edit-fee-name">
                                        Fee name
                                    </Label>
                                    <Input
                                        id="edit-fee-name"
                                        required
                                        value={editFeeForm.data.name}
                                        onChange={(event) =>
                                            editFeeForm.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={editFeeForm.errors.name}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="edit-fee-amount">
                                        Amount (PHP)
                                    </Label>
                                    <Input
                                        id="edit-fee-amount"
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        required
                                        value={editFeeForm.data.amount}
                                        onChange={(event) =>
                                            editFeeForm.setData(
                                                'amount',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={editFeeForm.errors.amount}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="edit-fee-term">
                                        Academic term
                                    </Label>
                                    <select
                                        id="edit-fee-term"
                                        className="h-10 rounded-md border bg-background px-3"
                                        value={
                                            editFeeForm.data.academic_term_id
                                        }
                                        onChange={(event) =>
                                            editFeeForm.setData(
                                                'academic_term_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">General fee</option>
                                        {terms.map((term) => (
                                            <option
                                                key={term.id}
                                                value={term.id}
                                            >
                                                {term.name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={
                                            editFeeForm.errors.academic_term_id
                                        }
                                    />
                                </div>
                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="edit-fee-due-date">
                                        Default due date
                                    </Label>
                                    <Input
                                        id="edit-fee-due-date"
                                        type="date"
                                        value={editFeeForm.data.due_on}
                                        onChange={(event) =>
                                            editFeeForm.setData(
                                                'due_on',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={editFeeForm.errors.due_on}
                                    />
                                </div>
                            </form>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setEditingFee(null)}
                                >
                                    Cancel
                                </Button>
                                <Button
                                    type="submit"
                                    form="edit-fee-form"
                                    disabled={editFeeForm.processing}
                                >
                                    {editFeeForm.processing
                                        ? 'Saving...'
                                        : 'Save changes'}
                                </Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                </div>
            </DashboardLayout>
        </>
    );
}
