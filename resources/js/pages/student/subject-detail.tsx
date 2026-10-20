import { Head, router, useForm, usePage } from '@inertiajs/react';
import { BookOpen, MessageCircle, Send } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import InputError from '@/components/input-error';
import DashboardLayout from '@/layouts/dashboard-layout';
import AnnouncementImageCarousel, {
    type AnnouncementImage,
} from '@/components/announcement-image-carousel';

type Comment = {
    id: number;
    parent_id: number | null;
    is_faculty: boolean;
    name: string;
    body: string;
    created_at: string | null;
    own: boolean;
};
type Announcement = {
    id: number;
    title: string;
    body: string;
    post_type: string;
    resource_url: string | null;
    images: AnnouncementImage[];
    published_at: string | null;
    teacher: string;
    reaction_counts: Record<string, number>;
    my_reaction: string | null;
    comments: Comment[];
};
type Subject = {
    offering_id: number;
    code: string | null;
    title: string | null;
    section: string;
    term: string | null;
    teacher: string;
    schedule: string | null;
    room: string | null;
};
type Attendance = {
    total: number;
    present: number;
    absent: number;
    late: number;
    excused: number;
    records: {
        id: number;
        date: string | null;
        status: string;
        note: string | null;
        correctionRequest: {
            id: number;
            status: string;
            requestedStatus: string;
            reason: string;
            reviewNote: string | null;
        } | null;
    }[];
};

export default function SubjectDetail({
    subject,
    announcements,
    attendance,
}: {
    subject: Subject;
    announcements: Announcement[];
    attendance: Attendance;
}) {
    const [drafts, setDrafts] = useState<Record<number, string>>({});
    const [correctionRecord, setCorrectionRecord] = useState<number | null>(
        null,
    );
    const correctionForm = useForm({ requested_status: 'present', reason: '' });
    const { flash } = usePage().props as { flash?: { success?: string } };

    useEffect(() => {
        const timer = window.setInterval(() => {
            router.reload({ only: ['announcements'] });
        }, 30_000);

        return () => window.clearInterval(timer);
    }, []);

    function postComment(announcementId: number) {
        const body = drafts[announcementId]?.trim();
        if (!body) return;
        router.post(
            `/student/announcements/${announcementId}/comments`,
            { body },
            {
                preserveScroll: true,
                onSuccess: () =>
                    setDrafts((current) => ({
                        ...current,
                        [announcementId]: '',
                    })),
            },
        );
    }

    return (
        <>
            <Head
                title={`${subject.code ?? 'Subject'} · ${subject.title ?? ''}`}
            />
            <main className="mx-auto w-full max-w-5xl space-y-7 p-5 md:p-8">
                <header className="rounded-3xl border border-blue-100 bg-gradient-to-r from-sky-50 via-white to-indigo-50 p-7 md:p-9">
                    <div className="flex items-start gap-4">
                        <div className="rounded-2xl bg-white p-3 text-blue-700 shadow-sm">
                            <BookOpen className="size-6" />
                        </div>
                        <div>
                            <p className="text-sm font-semibold tracking-wide text-blue-700">
                                {subject.code} · {subject.section}
                            </p>
                            <h1 className="mt-1 text-3xl font-semibold tracking-tight">
                                {subject.title}
                            </h1>
                            <p className="mt-3 text-sm text-slate-600">
                                {subject.term} · {subject.teacher}
                                {subject.schedule
                                    ? ` · ${subject.schedule}`
                                    : ''}
                                {subject.room ? ` · ${subject.room}` : ''}
                            </p>
                        </div>
                        {subject.teacher !== 'To be assigned' && (
                            <Button
                                className="ml-auto shrink-0"
                                onClick={() =>
                                    router.post('/messages', {
                                        course_offering_id: subject.offering_id,
                                    })
                                }
                            >
                                <MessageCircle className="mr-2 size-4" />
                                Message faculty
                            </Button>
                        )}
                    </div>
                </header>
                <section
                    aria-label="My attendance"
                    className="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm md:p-6"
                >
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p className="text-xs font-semibold tracking-wide text-blue-700">
                                MY RECORD
                            </p>
                            <h2 className="mt-1 text-xl font-semibold">
                                Attendance
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Your attendance for this subject, recorded by
                                your faculty.
                            </p>
                        </div>
                        <span className="rounded-full bg-slate-100 px-3 py-1 text-sm">
                            {attendance.total} class{' '}
                            {attendance.total === 1 ? 'record' : 'records'}
                        </span>
                    </div>
                    <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {(
                            [
                                ['Present', attendance.present],
                                ['Late', attendance.late],
                                ['Absent', attendance.absent],
                                ['Excused', attendance.excused],
                            ] as const
                        ).map(([label, count]) => (
                            <div
                                key={label}
                                className="rounded-xl bg-slate-50 px-4 py-3"
                            >
                                <p className="text-xs text-muted-foreground">
                                    {label}
                                </p>
                                <p className="mt-1 text-xl font-semibold">
                                    {count}
                                </p>
                            </div>
                        ))}
                    </div>
                    {attendance.records.length > 0 && (
                        <div className="mt-4 divide-y rounded-xl border">
                            {attendance.records.map((record) => (
                                <div
                                    key={record.id}
                                    className="space-y-3 px-4 py-3 text-sm"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <span>
                                            {record.date}
                                            {record.note
                                                ? ` · ${record.note}`
                                                : ''}
                                        </span>
                                        <span className="flex items-center gap-3">
                                            <span className="font-medium capitalize">
                                                {record.status}
                                            </span>
                                            {!record.correctionRequest ||
                                            record.correctionRequest.status !==
                                                'pending' ? (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setCorrectionRecord(
                                                            correctionRecord ===
                                                                record.id
                                                                ? null
                                                                : record.id,
                                                        );
                                                        correctionForm.setData({
                                                            requested_status:
                                                                record.status,
                                                            reason: '',
                                                        });
                                                        correctionForm.clearErrors();
                                                    }}
                                                >
                                                    Request correction
                                                </Button>
                                            ) : (
                                                <span className="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">
                                                    Correction pending
                                                </span>
                                            )}
                                        </span>
                                    </div>
                                    {record.correctionRequest && (
                                        <p className="rounded-md bg-slate-50 p-2 text-xs text-muted-foreground">
                                            Last request:{' '}
                                            {
                                                record.correctionRequest
                                                    .requestedStatus
                                            }{' '}
                                            — {record.correctionRequest.status}.{' '}
                                            {record.correctionRequest
                                                .reviewNote ?? ''}
                                        </p>
                                    )}
                                    {correctionRecord === record.id && (
                                        <form
                                            className="grid gap-3 rounded-xl border bg-slate-50 p-3 sm:grid-cols-[180px_1fr_auto] sm:items-end"
                                            onSubmit={(event) => {
                                                event.preventDefault();
                                                correctionForm.post(
                                                    `/student/attendance/${record.id}/correction-requests`,
                                                    {
                                                        preserveScroll: true,
                                                        onSuccess: () => {
                                                            setCorrectionRecord(
                                                                null,
                                                            );
                                                            correctionForm.reset();
                                                        },
                                                    },
                                                );
                                            }}
                                        >
                                            <label className="grid gap-1 text-xs font-medium text-muted-foreground">
                                                Correct status
                                                <select
                                                    className="h-10 rounded-md border bg-white px-3 text-sm font-normal text-foreground"
                                                    value={
                                                        correctionForm.data
                                                            .requested_status
                                                    }
                                                    onChange={(event) =>
                                                        correctionForm.setData(
                                                            'requested_status',
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    {[
                                                        'present',
                                                        'late',
                                                        'absent',
                                                        'excused',
                                                    ].map((status) => (
                                                        <option
                                                            key={status}
                                                            value={status}
                                                        >
                                                            {status
                                                                .charAt(0)
                                                                .toUpperCase() +
                                                                status.slice(1)}
                                                        </option>
                                                    ))}
                                                </select>
                                                <InputError
                                                    message={
                                                        correctionForm.errors
                                                            .requested_status
                                                    }
                                                />
                                            </label>
                                            <div className="grid gap-1">
                                                <label
                                                    htmlFor={`attendance-correction-${record.id}`}
                                                    className="text-xs font-medium text-muted-foreground"
                                                >
                                                    Why does this record need
                                                    correction?
                                                </label>
                                                <Input
                                                    id={`attendance-correction-${record.id}`}
                                                    required
                                                    minLength={5}
                                                    maxLength={1000}
                                                    value={
                                                        correctionForm.data
                                                            .reason
                                                    }
                                                    onChange={(event) =>
                                                        correctionForm.setData(
                                                            'reason',
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="Add a short explanation"
                                                />
                                                <InputError
                                                    message={
                                                        correctionForm.errors
                                                            .reason
                                                    }
                                                />
                                            </div>
                                            <Button
                                                disabled={
                                                    correctionForm.processing
                                                }
                                            >
                                                {correctionForm.processing
                                                    ? 'Sending…'
                                                    : 'Send request'}
                                            </Button>
                                        </form>
                                    )}{' '}
                                </div>
                            ))}
                        </div>
                    )}
                </section>
                {flash?.success && (
                    <div
                        role="status"
                        className="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800"
                    >
                        {flash.success}
                    </div>
                )}
                <div className="flex items-end justify-between gap-4">
                    <div>
                        <p className="text-sm font-semibold text-blue-700">
                            CLASS UPDATES
                        </p>
                        <h2 className="mt-1 text-2xl font-semibold">
                            Teacher announcements
                        </h2>
                    </div>
                    <div className="text-right">
                        <span className="block rounded-full bg-blue-50 px-3 py-1 text-sm font-medium text-blue-700">
                            {announcements.length} posts
                        </span>
                        <span className="mt-1 block text-xs text-muted-foreground">
                            Updates automatically
                        </span>
                    </div>
                </div>
                {announcements.length === 0 ? (
                    <section className="rounded-2xl border bg-white px-6 py-12 text-center">
                        <MessageCircle className="mx-auto size-9 text-blue-500" />
                        <h3 className="mt-3 font-semibold">
                            No announcements yet
                        </h3>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Your teacher’s posts for this subject will appear
                            here.
                        </p>
                    </section>
                ) : (
                    <section className="space-y-5">
                        {announcements.map((post) => (
                            <article
                                key={post.id}
                                className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                            >
                                <div className="p-5 md:p-7">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p className="text-xs font-semibold tracking-wide text-blue-700 uppercase">
                                                {post.post_type.replaceAll(
                                                    '_',
                                                    ' ',
                                                )}
                                            </p>
                                            <h3 className="mt-2 text-xl font-semibold">
                                                {post.title}
                                            </h3>
                                        </div>
                                        <time className="text-sm text-muted-foreground">
                                            {post.published_at}
                                        </time>
                                    </div>
                                    <p className="mt-4 leading-7 whitespace-pre-wrap text-slate-700">
                                        {post.body}
                                    </p>
                                    <AnnouncementImageCarousel
                                        images={post.images}
                                    />
                                    <p className="mt-5 text-sm font-medium text-slate-600">
                                        Posted by {post.teacher}
                                    </p>
                                    <div
                                        className="mt-4 flex flex-wrap gap-2"
                                        aria-label="Post reactions"
                                    >
                                        {(
                                            [
                                                'like',
                                                'heart',
                                                'celebrate',
                                            ] as const
                                        ).map((reaction) => {
                                            const label =
                                                reaction === 'like'
                                                    ? '👍 Like'
                                                    : reaction === 'heart'
                                                      ? '❤️ Love'
                                                      : '🎉 Celebrate';
                                            return (
                                                <Button
                                                    key={reaction}
                                                    type="button"
                                                    size="sm"
                                                    variant={
                                                        post.my_reaction ===
                                                        reaction
                                                            ? 'default'
                                                            : 'outline'
                                                    }
                                                    aria-pressed={
                                                        post.my_reaction ===
                                                        reaction
                                                    }
                                                    onClick={() =>
                                                        router.post(
                                                            `/student/announcements/${post.id}/reaction`,
                                                            { reaction },
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    {label} ·{' '}
                                                    {post.reaction_counts[
                                                        reaction
                                                    ] ?? 0}
                                                </Button>
                                            );
                                        })}
                                    </div>
                                    {post.resource_url && (
                                        <a
                                            href={post.resource_url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="mt-4 inline-flex rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-medium text-blue-800 hover:bg-blue-100"
                                        >
                                            Open learning material
                                        </a>
                                    )}
                                </div>
                                <div className="border-t bg-slate-50/70 p-5 md:px-7">
                                    <h4 className="flex items-center gap-2 text-sm font-semibold">
                                        <MessageCircle className="size-4 text-blue-700" />
                                        {post.comments.length} comments
                                    </h4>
                                    {post.comments.length > 0 && (
                                        <div className="mt-4 space-y-3">
                                            {post.comments.map((comment) => (
                                                <div
                                                    key={comment.id}
                                                    className={`rounded-xl border bg-white p-4 ${comment.parent_id ? 'ml-6 border-blue-100 bg-blue-50/50' : ''}`}
                                                >
                                                    <div className="flex items-start justify-between gap-3">
                                                        <div>
                                                            <p className="text-sm font-semibold">
                                                                {comment.name}
                                                                {comment.is_faculty ? (
                                                                    <span className="ml-2 rounded-full bg-blue-50 px-2 py-0.5 text-xs text-blue-700">
                                                                        Faculty
                                                                        reply
                                                                    </span>
                                                                ) : null}
                                                                {comment.own ? (
                                                                    <span className="ml-2 font-normal text-blue-700">
                                                                        You
                                                                    </span>
                                                                ) : null}
                                                            </p>
                                                            <p className="mt-1 text-xs text-muted-foreground">
                                                                {
                                                                    comment.created_at
                                                                }
                                                            </p>
                                                        </div>
                                                        {comment.own && (
                                                            <button
                                                                type="button"
                                                                className="text-xs font-medium text-slate-500 hover:text-red-600"
                                                                onClick={() =>
                                                                    router.delete(
                                                                        `/student/comments/${comment.id}`,
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                Delete
                                                            </button>
                                                        )}
                                                    </div>
                                                    <p className="mt-3 text-sm leading-6 whitespace-pre-wrap text-slate-700">
                                                        {comment.body}
                                                    </p>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                    <div className="mt-4 space-y-2">
                                        <label
                                            htmlFor={`comment-${post.id}`}
                                            className="text-sm font-medium"
                                        >
                                            Add a comment
                                        </label>
                                        <Textarea
                                            id={`comment-${post.id}`}
                                            value={drafts[post.id] ?? ''}
                                            maxLength={2000}
                                            placeholder="Ask a question or reply to your teacher…"
                                            onChange={(event) =>
                                                setDrafts((current) => ({
                                                    ...current,
                                                    [post.id]:
                                                        event.target.value,
                                                }))
                                            }
                                        />
                                        <div className="flex justify-end">
                                            <Button
                                                disabled={
                                                    !drafts[post.id]?.trim()
                                                }
                                                onClick={() =>
                                                    postComment(post.id)
                                                }
                                            >
                                                <Send className="size-4" />
                                                Post comment
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        ))}
                    </section>
                )}
            </main>
        </>
    );
}
SubjectDetail.layout = (page: React.ReactNode) => (
    <DashboardLayout
        breadcrumbs={[
            { title: 'Student portal', href: '/dashboard' },
            { title: 'My subjects', href: '/student/subjects' },
            { title: 'Subject details', href: '/student/subjects' },
        ]}
    >
        {page}
    </DashboardLayout>
);
