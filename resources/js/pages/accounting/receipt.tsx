import { Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

type Receipt = {
    number: string;
    date: string;
    student: string;
    studentNumber: string;
    description: string;
    amount: string;
    method: string;
    reference: string | null;
    recordedBy: string;
    status: string;
    cancellationReason: string | null;
    cancelledBy: string | null;
    cancelledAt: string | null;
};
const peso = (amount: string | number) =>
    `\u20B1${Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

export default function OfficialReceipt({
    schoolName,
    receipt,
}: {
    schoolName: string;
    receipt: Receipt;
}) {
    return (
        <main className="min-h-screen bg-slate-100 p-4 text-slate-900 sm:p-10 print:min-h-0 print:bg-white print:p-0">
            <Head title={`Official Receipt ${receipt.number}`} />
            <div className="mx-auto max-w-3xl">
                <div className="mb-4 flex justify-end print:hidden">
                    <Button onClick={() => window.print()}>
                        Print / Save as PDF
                    </Button>
                </div>
                <article className="border border-slate-300 bg-white p-8 shadow-sm sm:p-12 print:border-2 print:p-10 print:shadow-none">
                    {receipt.status === 'cancelled' && (
                        <aside className="mb-6 border-2 border-rose-600 bg-rose-50 p-4 text-rose-800 print:bg-white">
                            <p className="text-lg font-black tracking-widest uppercase">
                                Cancelled - Not valid for payment
                            </p>
                            <p className="mt-1 text-sm">
                                {receipt.cancellationReason}{' '}
                                {receipt.cancelledBy &&
                                    `Cancelled by ${receipt.cancelledBy}`}
                                {receipt.cancelledAt &&
                                    ` on ${receipt.cancelledAt}`}
                            </p>
                        </aside>
                    )}
                    <header className="flex flex-wrap items-start justify-between gap-4 border-b-2 border-slate-900 pb-6">
                        <div>
                            <p className="text-2xl font-bold">{schoolName}</p>
                            <p className="mt-2 text-sm text-slate-500">
                                Student Finance Office
                            </p>
                        </div>
                        <div className="text-right">
                            <h1 className="text-xl font-bold tracking-wide uppercase">
                                Official Receipt
                            </h1>
                            <p className="mt-2 font-mono text-lg font-semibold">
                                {receipt.number}
                            </p>
                            <p className="mt-1 text-sm text-slate-600">
                                Date: {receipt.date}
                            </p>
                        </div>
                    </header>
                    <section className="grid gap-5 border-b py-6 sm:grid-cols-2">
                        <div>
                            <p className="text-xs font-semibold tracking-wide text-slate-500 uppercase">
                                Received from
                            </p>
                            <p className="mt-1 text-lg font-semibold">
                                {receipt.student}
                            </p>
                            <p className="text-sm text-slate-600">
                                Student no. {receipt.studentNumber}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold tracking-wide text-slate-500 uppercase">
                                Payment method
                            </p>
                            <p className="mt-1 capitalize">
                                {receipt.method.replace('_', ' ')}
                            </p>
                            {receipt.reference && (
                                <p className="mt-1 text-sm text-slate-600">
                                    Payment reference: {receipt.reference}
                                </p>
                            )}
                        </div>
                    </section>
                    <section className="py-7">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b text-xs tracking-wide text-slate-500 uppercase">
                                    <th className="py-3">Description</th>
                                    <th className="py-3 text-right">
                                        Amount received
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td className="py-5 font-medium">
                                        {receipt.description}
                                    </td>
                                    <td className="py-5 text-right font-semibold">
                                        {peso(receipt.amount)}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr className="border-t-2 border-slate-900 text-base font-bold">
                                    <td className="py-4">Total paid</td>
                                    <td className="py-4 text-right">
                                        {peso(receipt.amount)}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </section>
                    <footer className="mt-8 flex flex-wrap items-end justify-between gap-6 border-t pt-5 text-sm">
                        <div>
                            <p className="text-slate-500">Recorded by</p>
                            <p className="mt-1 font-medium">
                                {receipt.recordedBy}
                            </p>
                        </div>
                        <p className="text-right text-xs text-slate-500">
                            Computer-generated payment receipt
                        </p>
                    </footer>
                </article>
            </div>
        </main>
    );
}
