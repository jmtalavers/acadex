import { Head, router } from '@inertiajs/react';
import { MessageCircle, Pencil, Send } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Textarea } from '@/components/ui/textarea';
import AnnouncementImageCarousel, { type AnnouncementImage } from '@/components/announcement-image-carousel';
type Student = {
    id: number;
    student_id: number;
    student_number: string | null;
    name: string | null;
    attendance_eligible: boolean;
    attendance: 'present' | 'absent' | 'late' | 'excused';
    attendance_note: string | null;
};
type Announcement = {
    id: number;
    title: string;
    body: string;
    post_type: string;
    resource_url: string | null;
    images: AnnouncementImage[];
    published_at: string | null;
    own: boolean;
    comments: {
        id: number;
        parent_id: number | null;
        is_faculty: boolean;
        name: string;
        body: string;
        created_at: string | null;
    }[];
    reaction_counts: Record<string, number>;
};
export default function ClassRoster({
    class: classInfo,
    students,
    announcements,
    attendanceDate,
}: {
    class: { id: number; course: string; section: string; term: string | null };
    students: Student[];
    announcements: Announcement[];
    attendanceDate: string;
}) {
    const [announcement, setAnnouncement] = useState({
        post_type: 'announcement',
        title: '',
        body: '',
        resource_url: '',
        images: [] as File[],
    });
    const [editingDraft, setEditingDraft] = useState<{
        id: number;
        post_type: string;
        title: string;
        body: string;
        resource_url: string;
        images: File[];
    } | null>(null);
    const [replyDrafts, setReplyDrafts] = useState<Record<number, string>>({});
    const [attendance, setAttendance] = useState<Record<number, string>>(() =>
        Object.fromEntries(
            students
                .filter((student) => student.attendance_eligible)
                .map((student) => [student.id, student.attendance]),
        ),
    );
    return (
        <>
            <Head title="Class roster" />
            <main className="mx-auto max-w-6xl space-y-6 p-6">
                <header>
                    <p className="text-sm font-semibold text-blue-700">
                        FACULTY PORTAL · {classInfo.section}
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold">
                        {classInfo.course}
                    </h1>
                    <p className="mt-2 text-muted-foreground">
                        {classInfo.term} · Use the separate Grading module to
                        encode and review grades.
                    </p>
                </header>
                <section className="rounded-2xl border border-blue-100 bg-white p-5 md:p-6">
                    <h2 className="text-lg font-semibold">
                        Post a subject announcement
                    </h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Enrolled students can read and comment on your class
                        update.
                    </p>
                    <div className="mt-4 grid gap-3">
                        <label className="grid gap-2 text-sm font-medium">
                            Post type
                            <select
                                aria-label="Post type"
                                className="h-10 rounded-md border border-input bg-white px-3 font-normal"
                                value={announcement.post_type}
                                onChange={(event) =>
                                    setAnnouncement((current) => ({
                                        ...current,
                                        post_type: event.target.value,
                                    }))
                                }
                            >
                                <option value="announcement">
                                    Announcement
                                </option>
                                <option value="lesson">
                                    Lesson / learning material
                                </option>
                                <option value="activity">
                                    Activity / assignment
                                </option>
                            </select>
                        </label>
                        <Input
                            aria-label="Announcement title"
                            placeholder="Announcement title"
                            maxLength={180}
                            value={announcement.title}
                            onChange={(event) =>
                                setAnnouncement((current) => ({
                                    ...current,
                                    title: event.target.value,
                                }))
                            }
                        />
                        <Textarea
                            aria-label="Announcement details"
                            placeholder="Write your announcement…"
                            maxLength={10000}
                            value={announcement.body}
                            onChange={(event) =>
                                setAnnouncement((current) => ({
                                    ...current,
                                    body: event.target.value,
                                }))
                            }
                        />
                        <Input
                            aria-label="Learning material link"
                            type="url"
                            placeholder="Optional learning material link (https://…)"
                            value={announcement.resource_url}
                            onChange={(event) =>
                                setAnnouncement((current) => ({
                                    ...current,
                                    resource_url: event.target.value,
                                }))
                            }
                        />
                        <label className="grid gap-2 text-sm font-medium">Photos (up to 5, JPG/PNG/WebP; 5 MB each)<Input aria-label="Announcement photos" type="file" accept="image/jpeg,image/png,image/webp" multiple onChange={(event) => setAnnouncement((current) => ({ ...current, images: Array.from(event.target.files ?? []).slice(0, 5) }))} /></label>
                        <div className="flex justify-end">
                            <Button
                                disabled={
                                    !announcement.title.trim() ||
                                    announcement.body.trim().length < 3
                                }
                                onClick={() =>
                                    router.post(
                                        `/faculty/classes/${classInfo.id}/announcements`,
                                        announcement,
                                        {
                                            preserveScroll: true,
                                            forceFormData: true,
                                            onSuccess: () =>
                                                setAnnouncement({
                                                    post_type: 'announcement',
                                                    title: '',
                                                    body: '',
                                                    resource_url: '',
                                                    images: [],
                                                }),
                                        },
                                    )
                                }
                            >
                                Publish to students
                            </Button>
                        </div>
                    </div>
                </section>
                <section className="rounded-2xl border bg-white p-5 md:p-6">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 className="text-lg font-semibold">
                                Class attendance
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Record attendance for enrolled students. You can
                                update it for this date.
                            </p>
                        </div>
                        <span className="rounded-full bg-blue-50 px-3 py-1 text-sm font-medium text-blue-800">
                            {new Date(
                                `${attendanceDate}T00:00:00`,
                            ).toLocaleDateString()}
                        </span>
                    </div>
                    {students.filter((student) => student.attendance_eligible)
                        .length === 0 ? (
                        <p className="mt-4 text-sm text-muted-foreground">
                            No enrolled students to mark.
                        </p>
                    ) : (
                        <>
                            <div className="mt-4 space-y-3">
                                {students
                                    .filter(
                                        (student) =>
                                            student.attendance_eligible,
                                    )
                                    .map((student) => (
                                        <div
                                            key={student.id}
                                            className="grid gap-3 rounded-xl border p-3 sm:grid-cols-[1fr_180px] sm:items-center"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {student.name}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {student.student_number}
                                                </p>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    className="mt-2"
                                                    onClick={() => router.post('/messages', { course_offering_id: classInfo.id, student_id: student.student_id })}
                                                >
                                                    <MessageCircle className="mr-2 size-4" />
                                                    Message student
                                                </Button>
                                            </div>
                                            <label className="grid gap-1 text-xs font-medium text-muted-foreground">
                                                Status
                                                <select
                                                    aria-label={`Attendance for ${student.name}`}
                                                    className="h-10 rounded-md border border-input bg-white px-3 text-sm font-normal text-foreground"
                                                    value={
                                                        attendance[
                                                            student.id
                                                        ] ?? 'present'
                                                    }
                                                    onChange={(event) =>
                                                        setAttendance(
                                                            (current) => ({
                                                                ...current,
                                                                [student.id]:
                                                                    event.target
                                                                        .value,
                                                            }),
                                                        )
                                                    }
                                                >
                                                    <option value="present">
                                                        Present
                                                    </option>
                                                    <option value="absent">
                                                        Absent
                                                    </option>
                                                    <option value="late">
                                                        Late
                                                    </option>
                                                    <option value="excused">
                                                        Excused
                                                    </option>
                                                </select>
                                            </label>
                                        </div>
                                    ))}
                            </div>
                            <div className="mt-4 flex justify-end">
                                <Button
                                    onClick={() =>
                                        router.post(
                                            `/faculty/classes/${classInfo.id}/attendance`,
                                            {
                                                attendance_date: attendanceDate,
                                                attendance,
                                            },
                                        )
                                    }
                                >
                                    Save attendance
                                </Button>
                            </div>
                        </>
                    )}
                </section>
                <section
                    className="space-y-4"
                    aria-label="Your subject posts and conversations"
                >
                    <div>
                        <h2 className="text-2xl font-semibold">
                            Your posts &amp; conversations
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Review student questions and reactions on your
                            asynchronous class posts.
                        </p>
                    </div>
                    {announcements.length === 0 ? (
                        <div className="rounded-2xl border bg-white p-6 text-sm text-muted-foreground">
                            Your published posts and student conversations will
                            appear here.
                        </div>
                    ) : (
                        announcements.map((post) => (
                            <article
                                key={post.id}
                                className="overflow-hidden rounded-2xl border bg-white shadow-sm"
                            >
                                <div className="p-5 md:p-6">
                                    <div className="flex flex-wrap justify-between gap-2">
                                        <div>
                                            <p className="text-xs font-semibold tracking-wide text-blue-700 uppercase">
                                                {post.post_type}
                                            </p>
                                            <h3 className="mt-1 text-xl font-semibold">
                                                {post.title}
                                            </h3>
                                            {post.own && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    className="mt-1"
                                                    onClick={() =>
                                                        setEditingDraft({
                                                            id: post.id,
                                                            post_type:
                                                                post.post_type,
                                                            title: post.title,
                                                            body: post.body,
                                                            resource_url:
                                                                post.resource_url ??
                                                                '',
                                                            images: [],
                                                        })
                                                    }
                                                >
                                                    <Pencil className="mr-2 size-4" />
                                                    Edit post
                                                </Button>
                                            )}
                                        </div>
                                        <time className="text-sm text-muted-foreground">
                                            {post.published_at}
                                        </time>
                                    </div>
                                    {editingDraft?.id === post.id ? (
                                        <div className="mt-3 grid gap-2">
                                            <Input
                                                aria-label="Edit announcement title"
                                                maxLength={180}
                                                value={editingDraft.title}
                                                onChange={(event) =>
                                                    setEditingDraft({
                                                        ...editingDraft,
                                                        title: event.target
                                                            .value,
                                                    })
                                                }
                                            />
                                            <Textarea
                                                aria-label="Edit announcement details"
                                                maxLength={10000}
                                                value={editingDraft.body}
                                                onChange={(event) =>
                                                    setEditingDraft({
                                                        ...editingDraft,
                                                        body: event.target
                                                            .value,
                                                    })
                                                }
                                            />
                                            <Input
                                                aria-label="Edit learning material link"
                                                type="url"
                                                placeholder="Optional learning material link"
                                                value={
                                                    editingDraft.resource_url
                                                }
                                                onChange={(event) =>
                                                    setEditingDraft({
                                                        ...editingDraft,
                                                        resource_url:
                                                            event.target.value,
                                                    })
                                                }
                                            />
                                            <label className="grid gap-2 text-sm font-medium">Add photos (up to 5, JPG/PNG/WebP; 5 MB each)<Input aria-label="Add photos to announcement" type="file" accept="image/jpeg,image/png,image/webp" multiple onChange={(event) => setEditingDraft({ ...editingDraft, images: Array.from(event.target.files ?? []).slice(0, 5) })} /></label>
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setEditingDraft(null)
                                                    }
                                                >
                                                    Cancel
                                                </Button>
                                                <Button
                                                    type="button"
                                                    disabled={
                                                        !editingDraft.title.trim() ||
                                                        editingDraft.body.trim()
                                                            .length < 3
                                                    }
                                                    onClick={() =>
                                                        router.post(
                                                            `/faculty/classes/${classInfo.id}/announcements/${post.id}`,
                                                            { ...editingDraft, _method: 'put' },
                                                            {
                                                                preserveScroll: true,
                                                                forceFormData: true,
                                                                onSuccess: () =>
                                                                    setEditingDraft(
                                                                        null,
                                                                    ),
                                                            },
                                                        )
                                                    }
                                                >
                                                    Save changes
                                                </Button>
                                            </div>
                                        </div>
                                    ) : (
                                        <p className="mt-3 leading-7 whitespace-pre-wrap text-slate-700">
                                            {post.body}
                                        </p>
                                    )}
                                    {editingDraft?.id !== post.id && <AnnouncementImageCarousel images={post.images} />}
                                    {editingDraft?.id !== post.id &&
                                        post.resource_url && (
                                            <a
                                                className="mt-3 inline-block text-sm font-medium text-blue-700 underline"
                                                href={post.resource_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                Open learning material
                                            </a>
                                        )}
                                    <div className="mt-4 flex flex-wrap gap-2 text-sm text-muted-foreground">
                                        <span>
                                            👍 {post.reaction_counts.like ?? 0}
                                        </span>
                                        <span>
                                            ❤️ {post.reaction_counts.heart ?? 0}
                                        </span>
                                        <span>
                                            🎉{' '}
                                            {post.reaction_counts.celebrate ??
                                                0}
                                        </span>
                                        <span>
                                            · {post.comments.length} comments
                                        </span>
                                    </div>
                                </div>
                                <div className="border-t bg-slate-50/70 p-5">
                                    <h4 className="font-semibold">
                                        Conversation
                                    </h4>
                                    {post.comments.length ? (
                                        <div className="mt-3 space-y-3">
                                            {post.comments.map((comment) => (
                                                <div
                                                    key={comment.id}
                                                    className={`rounded-xl border bg-white p-4 ${comment.parent_id ? 'ml-6 border-blue-100 bg-blue-50/40' : ''}`}
                                                >
                                                    <div className="flex justify-between gap-3">
                                                        <span className="text-sm font-semibold">
                                                            {comment.name}
                                                            {comment.is_faculty && (
                                                                <span className="ml-2 rounded-full bg-blue-50 px-2 py-0.5 text-xs text-blue-700">
                                                                    Faculty
                                                                </span>
                                                            )}
                                                        </span>
                                                        <time className="text-xs text-muted-foreground">
                                                            {comment.created_at}
                                                        </time>
                                                    </div>
                                                    <p className="mt-2 text-sm leading-6 whitespace-pre-wrap text-slate-700">
                                                        {comment.body}
                                                    </p>
                                                    {comment.parent_id ===
                                                        null &&
                                                        !comment.is_faculty && (
                                                            <div className="mt-3 flex gap-2">
                                                                <Textarea
                                                                    aria-label={`Reply to ${comment.name}`}
                                                                    maxLength={
                                                                        2000
                                                                    }
                                                                    rows={2}
                                                                    placeholder="Reply to this student…"
                                                                    value={
                                                                        replyDrafts[
                                                                            comment
                                                                                .id
                                                                        ] ?? ''
                                                                    }
                                                                    onChange={(
                                                                        event,
                                                                    ) =>
                                                                        setReplyDrafts(
                                                                            (
                                                                                current,
                                                                            ) => ({
                                                                                ...current,
                                                                                [comment.id]:
                                                                                    event
                                                                                        .target
                                                                                        .value,
                                                                            }),
                                                                        )
                                                                    }
                                                                />
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    className="self-end"
                                                                    disabled={
                                                                        !replyDrafts[
                                                                            comment
                                                                                .id
                                                                        ]?.trim()
                                                                    }
                                                                    onClick={() =>
                                                                        router.post(
                                                                            `/faculty/classes/${classInfo.id}/comments/${comment.id}/reply`,
                                                                            {
                                                                                body: replyDrafts[
                                                                                    comment
                                                                                        .id
                                                                                ],
                                                                            },
                                                                            {
                                                                                preserveScroll: true,
                                                                                onSuccess:
                                                                                    () =>
                                                                                        setReplyDrafts(
                                                                                            (
                                                                                                current,
                                                                                            ) => ({
                                                                                                ...current,
                                                                                                [comment.id]:
                                                                                                    '',
                                                                                            }),
                                                                                        ),
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    <Send className="size-4" />
                                                                    <span className="sr-only">
                                                                        Send
                                                                        reply
                                                                    </span>
                                                                </Button>
                                                            </div>
                                                        )}
                                                </div>
                                            ))}
                                        </div>
                                    ) : (
                                        <p className="mt-2 text-sm text-muted-foreground">
                                            No comments yet.
                                        </p>
                                    )}
                                </div>
                            </article>
                        ))
                    )}
                </section>
            </main>
        </>
    );
}
ClassRoster.layout = (page: React.ReactNode) => (
    <DashboardLayout breadcrumbs={[{ title: 'Faculty dashboard', href: '/dashboard' }, { title: 'My classes', href: '/faculty/classes' }, { title: 'Class roster', href: '/faculty/classes' }]}>{page}</DashboardLayout>
);
