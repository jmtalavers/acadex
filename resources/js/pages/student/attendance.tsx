import { Head, Link, router } from '@inertiajs/react';
import { BrowserMultiFormatReader } from '@zxing/browser';
import { BarcodeFormat } from '@zxing/library';
import {
    ArrowRight,
    CalendarCheck2,
    Camera,
    Download,
    QrCode,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { QRCodeCanvas } from 'qrcode.react';
import { EmptyState, PageHeader } from '@/components/campus';
import { Button } from '@/components/ui/button';
import DashboardLayout from '@/layouts/dashboard-layout';

type AttendanceSubject = {
    offeringId: number;
    course: string;
    section: string;
    term: string | null;
    qrCheckInOpen: boolean;
    qrCheckInCompleted: boolean;
    total: number;
    present: number;
    late: number;
    absent: number;
    excused: number;
    records: {
        id: number;
        date: string;
        status: string;
        correctionStatus: string | null;
    }[];
};
const statusStyle: Record<string, string> = {
    present: 'bg-emerald-50 text-emerald-700',
    late: 'bg-amber-50 text-amber-800',
    absent: 'bg-rose-50 text-rose-700',
    excused: 'bg-slate-100 text-slate-700',
};

export default function Attendance({
    subjects,
    attendanceQrCode,
}: {
    subjects: AttendanceSubject[];
    attendanceQrCode: string;
}) {
    const qrCanvas = useRef<HTMLCanvasElement>(null);
    const scanVideoRef = useRef<HTMLVideoElement>(null);
    const scannedQrCodes = useRef(new Set<string>());
    const [openOfferingIds, setOpenOfferingIds] = useState(
        () =>
            new Set(
                subjects
                    .filter((subject) => subject.qrCheckInOpen)
                    .map((subject) => subject.offeringId),
            ),
    );
    const [scanningOffering, setScanningOffering] = useState<number | null>(
        null,
    );
    const [checkInErrors, setCheckInErrors] = useState<Record<number, string>>(
        {},
    );
    const [checkInMessages, setCheckInMessages] = useState<
        Record<number, string>
    >({});
    useEffect(() => {
        let active = true;
        const refresh = async () => {
            try {
                const response = await fetch(
                    '/student/attendance/open-sessions',
                    {
                        cache: 'no-store',
                        headers: { Accept: 'application/json' },
                    },
                );
                if (!response.ok) return;
                const data = (await response.json()) as {
                    offering_ids: number[];
                };
                if (active) setOpenOfferingIds(new Set(data.offering_ids));
            } catch {
                // Keep the last known state while offline.
            }
        };
        void refresh();
        const timer = window.setInterval(() => void refresh(), 5000);
        return () => {
            active = false;
            window.clearInterval(timer);
        };
    }, []);
    useEffect(() => {
        if (scanningOffering === null) return;
        let active = true;
        let stopCamera = () => {};
        const startCamera = async () => {
            try {
                const video = scanVideoRef.current;
                if (!video) return;
                const reader = new BrowserMultiFormatReader();
                reader.possibleFormats = [BarcodeFormat.QR_CODE];
                const controls = await reader.decodeFromVideoDevice(
                    undefined,
                    video,
                    (result) => {
                        const code = result?.getText().trim().toLowerCase();
                        if (
                            !code ||
                            !/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/.test(
                                code,
                            ) ||
                            scannedQrCodes.current.has(code)
                        )
                            return;
                        scannedQrCodes.current.add(code);
                        stopCamera();
                        setScanningOffering(null);
                        router.post(
                            `/student/subjects/${scanningOffering}/attendance/check-in`,
                            { qr_code: code },
                            {
                                preserveScroll: true,
                                onSuccess: () =>
                                    setCheckInMessages((current) => ({
                                        ...current,
                                        [scanningOffering]:
                                            'Attendance recorded using your student QR.',
                                    })),
                                onError: (errors) => {
                                    setCheckInErrors((current) => ({
                                        ...current,
                                        [scanningOffering]:
                                            errors.qr_code ??
                                            'Could not check in. Scan your own student QR and try again.',
                                    }));
                                    scannedQrCodes.current.delete(code);
                                },
                            },
                        );
                    },
                );
                if (!active) controls.stop();
                else stopCamera = () => controls.stop();
            } catch (error) {
                setCheckInErrors((current) => ({
                    ...current,
                    [scanningOffering]:
                        error instanceof Error
                            ? error.message
                            : 'Allow camera access to scan your QR.',
                }));
                setScanningOffering(null);
            }
        };
        void startCamera();
        return () => {
            active = false;
            stopCamera();
        };
    }, [scanningOffering]);
    const totalMeetings = subjects.reduce(
        (sum, subject) => sum + subject.total,
        0,
    );
    const totalAbsent = subjects.reduce(
        (sum, subject) => sum + subject.absent,
        0,
    );
    const totalLate = subjects.reduce((sum, subject) => sum + subject.late, 0);

    return (
        <>
            <Head title="My attendance" />
            <DashboardLayout
                breadcrumbs={[
                    { title: 'Student dashboard', href: '/student' },
                    { title: 'My attendance', href: '/student/attendance' },
                ]}
            >
                <div className="space-y-6">
                    <PageHeader
                        eyebrow="Student portal"
                        title="My attendance"
                        description="Check your attendance history and totals for each enrolled subject."
                    />
                    <section className="flex flex-col items-center gap-5 rounded-2xl border border-blue-100 bg-white p-5 sm:flex-row sm:items-center">
                        <div className="rounded-2xl border bg-white p-3 shadow-sm">
                            <QRCodeCanvas
                                value={attendanceQrCode}
                                size={220}
                                level="M"
                                includeMargin
                                aria-label="Your personal attendance QR code"
                                ref={qrCanvas}
                            />
                        </div>
                        <div>
                            <div className="flex items-center gap-2 text-blue-700">
                                <QrCode className="size-5" />
                                <p className="text-sm font-semibold tracking-wide uppercase">
                                    Your student attendance QR
                                </p>
                            </div>
                            <h2 className="mt-2 text-xl font-semibold">
                                One QR for all your subjects
                            </h2>
                            <p className="mt-2 max-w-xl text-sm text-muted-foreground">
                                This is your one reusable QR for every subject.
                                Show it to your faculty or scan it from another
                                screen when the attendance window is open. The
                                system verifies your enrollment automatically.
                            </p>
                            <p className="mt-2 text-xs text-muted-foreground">
                                Keep your QR private. It is linked to your
                                student account.
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                className="mt-3"
                                onClick={() => {
                                    const canvas = qrCanvas.current;
                                    if (!canvas) return;
                                    const link = document.createElement('a');
                                    link.download =
                                        'acadex-student-attendance-qr.png';
                                    link.href = canvas.toDataURL('image/png');
                                    link.click();
                                }}
                            >
                                <Download className="mr-2 size-4" /> Download my
                                QR
                            </Button>
                        </div>
                    </section>
                    <section className="grid gap-3 sm:grid-cols-3">
                        <div className="rounded-xl border bg-card p-4">
                            <p className="text-sm text-muted-foreground">
                                Recorded class meetings
                            </p>
                            <p className="mt-1 text-2xl font-semibold">
                                {totalMeetings}
                            </p>
                        </div>
                        <div className="rounded-xl border bg-card p-4">
                            <p className="text-sm text-muted-foreground">
                                Absences
                            </p>
                            <p className="mt-1 text-2xl font-semibold text-rose-700">
                                {totalAbsent}
                            </p>
                        </div>
                        <div className="rounded-xl border bg-card p-4">
                            <p className="text-sm text-muted-foreground">
                                Late arrivals
                            </p>
                            <p className="mt-1 text-2xl font-semibold text-amber-700">
                                {totalLate}
                            </p>
                        </div>
                    </section>
                    {subjects.length === 0 ? (
                        <div className="rounded-2xl border bg-card p-8">
                            <EmptyState
                                title="No enrolled subjects"
                                description="Your attendance summaries will appear here when you have active or completed subject enrollments."
                            />
                        </div>
                    ) : (
                        <section className="grid gap-4 xl:grid-cols-2">
                            {subjects.map((subject) => (
                                <article
                                    key={subject.offeringId}
                                    className="overflow-hidden rounded-2xl border bg-card"
                                >
                                    <header className="flex items-start justify-between gap-4 border-b p-5">
                                        <div>
                                            <p className="text-xs font-semibold tracking-wide text-primary uppercase">
                                                {subject.section} ·{' '}
                                                {subject.term ??
                                                    'Subject attendance'}
                                            </p>
                                            <h2 className="mt-1 font-semibold">
                                                {subject.course}
                                            </h2>
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {subject.total} class{' '}
                                                {subject.total === 1
                                                    ? 'meeting'
                                                    : 'meetings'}{' '}
                                                recorded
                                            </p>
                                        </div>
                                        <CalendarCheck2 className="size-5 text-primary" />
                                    </header>
                                    <div className="grid grid-cols-4 gap-2 p-4">
                                        {[
                                            [
                                                'Present',
                                                subject.present,
                                                'text-emerald-700',
                                            ],
                                            [
                                                'Late',
                                                subject.late,
                                                'text-amber-700',
                                            ],
                                            [
                                                'Absent',
                                                subject.absent,
                                                'text-rose-700',
                                            ],
                                            [
                                                'Excused',
                                                subject.excused,
                                                'text-slate-600',
                                            ],
                                        ].map(([label, count, color]) => (
                                            <div
                                                key={String(label)}
                                                className="rounded-lg bg-muted/40 p-2 text-center"
                                            >
                                                <p className="text-xs text-muted-foreground">
                                                    {label}
                                                </p>
                                                <p
                                                    className={`mt-1 font-semibold ${color}`}
                                                >
                                                    {count}
                                                </p>
                                            </div>
                                        ))}
                                    </div>
                                    <div className="divide-y border-t">
                                        {subject.records.length === 0 ? (
                                            <p className="p-4 text-sm text-muted-foreground">
                                                No attendance has been recorded
                                                for this subject.
                                            </p>
                                        ) : (
                                            subject.records.map((record) => (
                                                <div
                                                    key={record.id}
                                                    className="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                                                >
                                                    <span>
                                                        {record.date}
                                                        {record.correctionStatus ===
                                                            'pending' && (
                                                            <span className="ml-2 text-xs text-amber-700">
                                                                Correction
                                                                pending
                                                            </span>
                                                        )}
                                                    </span>
                                                    <span
                                                        className={`rounded-full px-2.5 py-1 text-xs font-medium capitalize ${statusStyle[record.status] ?? 'bg-slate-100 text-slate-700'}`}
                                                    >
                                                        {record.status}
                                                    </span>
                                                </div>
                                            ))
                                        )}
                                    </div>
                                    {openOfferingIds.has(subject.offeringId) &&
                                        !subject.qrCheckInCompleted && (
                                            <div className="border-t bg-blue-50/60 p-4">
                                                <p className="text-sm font-medium text-blue-900">
                                                    Attendance is open for this
                                                    subject.
                                                </p>
                                                <p className="mt-1 text-xs text-blue-800">
                                                    Scan your own reusable
                                                    student QR to check in. You
                                                    can scan a printout or show
                                                    it on another device.
                                                </p>
                                                <Button
                                                    className="mt-3"
                                                    onClick={() => {
                                                        scannedQrCodes.current.clear();
                                                        setCheckInErrors(
                                                            (current) => ({
                                                                ...current,
                                                                [subject.offeringId]:
                                                                    '',
                                                            }),
                                                        );
                                                        setCheckInMessages(
                                                            (current) => ({
                                                                ...current,
                                                                [subject.offeringId]:
                                                                    '',
                                                            }),
                                                        );
                                                        setScanningOffering(
                                                            subject.offeringId,
                                                        );
                                                    }}
                                                >
                                                    <Camera className="mr-2 size-4" />{' '}
                                                    Scan my attendance QR
                                                </Button>
                                                {scanningOffering ===
                                                    subject.offeringId && (
                                                    <div className="mt-3 max-w-lg space-y-2">
                                                        <div className="relative overflow-hidden rounded-xl bg-slate-950">
                                                            <video
                                                                ref={
                                                                    scanVideoRef
                                                                }
                                                                className="aspect-video w-full object-cover"
                                                                aria-label="Camera view for scanning your student attendance QR"
                                                            />
                                                            <div className="pointer-events-none absolute inset-0 grid place-items-center">
                                                                <div className="aspect-square size-[min(68vw,15rem)] rounded-2xl border-2 border-white shadow-[0_0_0_999px_rgba(15,23,42,0.35)]" />
                                                            </div>
                                                        </div>
                                                        <p className="text-sm font-medium text-slate-700">
                                                            Fit the entire QR
                                                            code inside the box
                                                            and hold your camera
                                                            steady.
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            Move closer if the
                                                            QR looks small. Move
                                                            back if any part is
                                                            cut off.
                                                        </p>
                                                        <Button
                                                            variant="outline"
                                                            onClick={() =>
                                                                setScanningOffering(
                                                                    null,
                                                                )
                                                            }
                                                        >
                                                            Close camera
                                                        </Button>
                                                    </div>
                                                )}
                                                {checkInErrors[
                                                    subject.offeringId
                                                ] && (
                                                    <p
                                                        role="alert"
                                                        className="mt-2 text-sm text-rose-700"
                                                    >
                                                        {
                                                            checkInErrors[
                                                                subject
                                                                    .offeringId
                                                            ]
                                                        }
                                                    </p>
                                                )}
                                                {checkInMessages[
                                                    subject.offeringId
                                                ] && (
                                                    <p
                                                        role="status"
                                                        className="mt-2 text-sm text-emerald-700"
                                                    >
                                                        {
                                                            checkInMessages[
                                                                subject
                                                                    .offeringId
                                                            ]
                                                        }
                                                    </p>
                                                )}
                                            </div>
                                        )}
                                    <footer className="flex justify-end border-t p-4">
                                        <Link
                                            href={`/student/subjects/${subject.offeringId}`}
                                            className="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline"
                                        >
                                            View subject and request correction
                                            <ArrowRight className="size-4" />
                                        </Link>
                                    </footer>
                                </article>
                            ))}
                        </section>
                    )}
                </div>
            </DashboardLayout>
        </>
    );
}
