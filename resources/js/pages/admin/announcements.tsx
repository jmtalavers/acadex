import { Head, router, useForm } from '@inertiajs/react';
import {
    CalendarClock,
    Eye,
    Image as ImageIcon,
    Pencil,
    Plus,
    Send,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    ConfirmDialog,
    DataTable,
    FilterDropdown,
    PageHeader,
    Pagination,
    SearchInput,
} from '@/components/campus';
import type { Paginated } from '@/components/campus';
import AnnouncementImageCarousel, {
    type AnnouncementImage,
} from '@/components/announcement-image-carousel';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Badge } from '@/components/ui/badge';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { toast } from 'sonner';

type CampusPost = {
    id: number;
    title: string;
    body: string;
    category: string;
    published_at: string | null;
    starts_at: string | null;
    ends_at: string | null;
    ends_at_label: string | null;
    scheduled: boolean;
    status: 'live' | 'scheduled' | 'ended';
    images: AnnouncementImage[];
};
type Filters = { search: string; status: string; category: string };
type FormData = {
    title: string;
    body: string;
    category: string;
    starts_at: string;
    ends_at: string;
    images: File[];
};

function localDateTime(date: Date): string {
    return new Date(date.getTime() - date.getTimezoneOffset() * 60_000)
        .toISOString()
        .slice(0, 16);
}

function AnnouncementForm({
    post,
    cancel,
}: {
    post?: CampusPost;
    cancel?: () => void;
}) {
    const minimumDateTime = localDateTime(
        new Date(Math.floor(Date.now() / 60_000) * 60_000 + 60_000),
    );
    const form = useForm<FormData>({
        title: post?.title ?? '',
        body: post?.body ?? '',
        category: post?.category ?? 'Acadex',
        starts_at:
            post?.starts_at ?? localDateTime(new Date(Date.now() + 5 * 60_000)),
        ends_at:
            post?.ends_at ??
            (post
                ? ''
                : localDateTime(new Date(Date.now() + 24 * 60 * 60_000))),
        images: [],
    });
    const submit = () => {
        const url = post
            ? `/admin/announcements/${post.id}`
            : '/admin/announcements';
        if (post)
            form.transform((data) => ({ ...data, _method: 'put' as const }));
        form.post(url, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                form.reset();
                cancel?.();
            },
        });
    };
    const errors = Object.values(form.errors);

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                submit();
            }}
            className="grid gap-4 md:grid-cols-2"
        >
            <label className="grid gap-2 text-sm font-medium">
                Title
                <Input
                    value={form.data.title}
                    maxLength={180}
                    onChange={(event) =>
                        form.setData('title', event.target.value)
                    }
                    required
                />
                {form.errors.title && (
                    <span className="text-destructive">
                        {form.errors.title}
                    </span>
                )}
            </label>
            <label className="grid gap-2 text-sm font-medium">
                Category
                <Input
                    value={form.data.category}
                    maxLength={40}
                    onChange={(event) =>
                        form.setData('category', event.target.value)
                    }
                    required
                />
                {form.errors.category && (
                    <span className="text-destructive">
                        {form.errors.category}
                    </span>
                )}
            </label>
            <label className="grid gap-2 text-sm font-medium md:col-span-2">
                Announcement details
                <Textarea
                    value={form.data.body}
                    maxLength={10000}
                    rows={5}
                    onChange={(event) =>
                        form.setData('body', event.target.value)
                    }
                    required
                />
                {form.errors.body && (
                    <span className="text-destructive">{form.errors.body}</span>
                )}
            </label>
            <label className="grid gap-2 text-sm font-medium">
                Start date and time
                <Input
                    type="datetime-local"
                    min={post ? undefined : minimumDateTime}
                    value={form.data.starts_at}
                    onChange={(event) =>
                        form.setData('starts_at', event.target.value)
                    }
                    required
                />
                {form.errors.starts_at && (
                    <span className="text-destructive">
                        {form.errors.starts_at}
                    </span>
                )}
                <span className="text-xs font-normal text-muted-foreground">
                    Past dates and times aren’t allowed.
                </span>
            </label>
            <label className="grid gap-2 text-sm font-medium">
                End date and time
                {post && !post.ends_at ? ' (optional for older posts)' : ''}
                <Input
                    type="datetime-local"
                    min={
                        post
                            ? undefined
                            : form.data.starts_at || minimumDateTime
                    }
                    value={form.data.ends_at}
                    onChange={(event) =>
                        form.setData('ends_at', event.target.value)
                    }
                    required={!post}
                />
                {form.errors.ends_at && (
                    <span className="text-destructive">
                        {form.errors.ends_at}
                    </span>
                )}
                <span className="text-xs font-normal text-muted-foreground">
                    Must be after the start date and time.
                </span>
            </label>
            <label className="grid gap-2 text-sm font-medium">
                Photos (up to 5, JPG/PNG/WebP; 5 MB each)
                <Input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    onChange={(event) =>
                        form.setData(
                            'images',
                            Array.from(event.target.files ?? []).slice(0, 5),
                        )
                    }
                />
                {form.errors.images && (
                    <span className="text-destructive">
                        {form.errors.images}
                    </span>
                )}
            </label>
            {errors
                .filter((_, index) => index > 0)
                .map((error) => (
                    <p
                        key={error}
                        className="text-sm text-destructive md:col-span-2"
                    >
                        {error}
                    </p>
                ))}
            <div className="flex justify-end gap-2 md:col-span-2">
                {cancel && (
                    <Button type="button" variant="outline" onClick={cancel}>
                        Cancel
                    </Button>
                )}
                <Button
                    type="submit"
                    disabled={
                        form.processing ||
                        form.data.title.trim() === '' ||
                        form.data.body.trim().length < 3
                    }
                >
                    <Send className="mr-2 size-4" />
                    {post ? 'Save changes' : 'Publish to Acadex'}
                </Button>
            </div>
        </form>
    );
}

export default function CampusAnnouncements({
    announcements,
    filters,
    categories,
}: {
    announcements: Paginated<CampusPost>;
    filters: Filters;
    categories: string[];
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [category, setCategory] = useState(filters.category);
    const [creating, setCreating] = useState(false);
    const [selected, setSelected] = useState<CampusPost | null>(null);
    const [editing, setEditing] = useState(false);
    const [deleting, setDeleting] = useState<CampusPost | null>(null);
    const [deleteProcessing, setDeleteProcessing] = useState(false);
    const applyFilters = (event?: FormEvent) => {
        event?.preventDefault();
        router.get(
            '/admin/announcements',
            { search, status, category },
            { preserveState: true, preserveScroll: true },
        );
    };
    const statusLabel = (value: CampusPost['status']) =>
        value === 'live'
            ? 'Live'
            : value === 'scheduled'
              ? 'Scheduled'
              : 'Ended';
    const statusClass = (value: CampusPost['status']) =>
        value === 'live'
            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
            : value === 'scheduled'
              ? 'border-amber-200 bg-amber-50 text-amber-800'
              : 'border-slate-200 bg-slate-100 text-slate-700';
    const deleteAnnouncement = () => {
        if (!deleting) return;
        setDeleteProcessing(true);
        router.delete(`/admin/announcements/${deleting.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                if (selected?.id === deleting.id) setSelected(null);
                setDeleting(null);
                toast.success('Announcement deleted.');
            },
            onError: () =>
                toast.error(
                    'The announcement could not be deleted. Please try again.',
                ),
            onFinish: () => setDeleteProcessing(false),
        });
    };

    return (
        <>
            <Head title="Acadex announcements" />
            <DashboardLayout
                breadcrumbs={[
                    { title: 'Administration', href: '/admin' },
                    { title: 'Announcements', href: '/admin/announcements' },
                ]}
            >
                <PageHeader
                    eyebrow="Administration / Communication"
                    title="Acadex announcements"
                    description="Publish and manage notices for every active portal role. Search, filter, and review your scheduled and past announcements."
                    actions={
                        <Button onClick={() => setCreating(true)}>
                            <Plus className="mr-2 size-4" />
                            New announcement
                        </Button>
                    }
                />
                <section className="overflow-hidden rounded-2xl border bg-white shadow-sm">
                    <form
                        onSubmit={applyFilters}
                        className="flex flex-wrap items-end gap-3 border-b bg-slate-50/70 p-4 md:p-5"
                    >
                        <SearchInput
                            value={search}
                            onChange={setSearch}
                            placeholder="Search announcements…"
                        />
                        <FilterDropdown
                            label="Status"
                            value={status}
                            onChange={setStatus}
                            options={[
                                { value: 'all', label: 'All statuses' },
                                { value: 'live', label: 'Live' },
                                { value: 'scheduled', label: 'Scheduled' },
                                { value: 'ended', label: 'Ended' },
                            ]}
                        />
                        <FilterDropdown
                            label="Category"
                            value={category}
                            onChange={setCategory}
                            options={[
                                { value: '', label: 'All categories' },
                                ...categories.map((item) => ({
                                    value: item,
                                    label: item,
                                })),
                            ]}
                        />
                        <Button type="submit" variant="outline">
                            Apply
                        </Button>
                        {(filters.search ||
                            filters.category ||
                            filters.status !== 'all') && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={() => {
                                    setSearch('');
                                    setStatus('all');
                                    setCategory('');
                                    router.get('/admin/announcements');
                                }}
                            >
                                <X className="mr-2 size-4" />
                                Clear
                            </Button>
                        )}
                    </form>
                    <div className="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm text-muted-foreground">
                        <span>
                            {announcements.total}{' '}
                            {announcements.total === 1
                                ? 'announcement'
                                : 'announcements'}{' '}
                            found
                        </span>
                        <span>
                            Showing {announcements.data.length} on this page
                        </span>
                    </div>
                    <DataTable
                        caption="Acadex announcements"
                        rows={announcements.data}
                        empty="No announcements match these filters"
                        columns={[
                            {
                                key: 'announcement',
                                label: 'Announcement',
                                render: (post) => (
                                    <div className="max-w-xl">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-semibold text-slate-900">
                                                {post.title}
                                            </span>
                                            <Badge variant="outline">
                                                {post.category}
                                            </Badge>
                                        </div>
                                        <p className="mt-1 line-clamp-2 text-xs leading-5 text-muted-foreground">
                                            {post.body}
                                        </p>
                                    </div>
                                ),
                            },
                            {
                                key: 'status',
                                label: 'Status & schedule',
                                render: (post) => (
                                    <div className="min-w-44 space-y-1.5">
                                        <Badge
                                            variant="outline"
                                            className={statusClass(post.status)}
                                        >
                                            {statusLabel(post.status)}
                                        </Badge>
                                        <p className="flex items-center gap-1 text-xs text-muted-foreground">
                                            <CalendarClock className="size-3.5" />
                                            Starts{' '}
                                            {post.published_at ??
                                                'Not scheduled'}
                                        </p>
                                        {post.ends_at_label && (
                                            <p className="text-xs text-muted-foreground">
                                                Ends {post.ends_at_label}
                                            </p>
                                        )}
                                    </div>
                                ),
                            },
                            {
                                key: 'photos',
                                label: 'Photos',
                                render: (post) => (
                                    <span className="inline-flex items-center gap-1 text-sm text-muted-foreground">
                                        <ImageIcon className="size-4" />
                                        {post.images.length}
                                    </span>
                                ),
                            },
                            {
                                key: 'actions',
                                label: 'Actions',
                                render: (post) => (
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                setSelected(post);
                                                setEditing(false);
                                            }}
                                        >
                                            <Eye className="mr-1.5 size-4" />
                                            View
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => {
                                                setSelected(post);
                                                setEditing(true);
                                            }}
                                        >
                                            <Pencil className="mr-1.5 size-4" />
                                            Edit
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            className="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                            onClick={() => setDeleting(post)}
                                        >
                                            <Trash2 className="mr-1.5 size-4" />
                                            Delete
                                        </Button>
                                    </div>
                                ),
                            },
                        ]}
                    />
                    <Pagination page={announcements} />
                </section>
            </DashboardLayout>
            <Dialog open={creating} onOpenChange={setCreating}>
                <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>New Acadex announcement</DialogTitle>
                        <DialogDescription>
                            Share a notice with all active roles. Set when it
                            starts and ends; scheduled posts appear
                            automatically at the start time.
                        </DialogDescription>
                    </DialogHeader>
                    <AnnouncementForm cancel={() => setCreating(false)} />
                </DialogContent>
            </Dialog>
            <Dialog
                open={selected !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setSelected(null);
                        setEditing(false);
                    }
                }}
            >
                <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-3xl">
                    {selected && (
                        <>
                            <DialogHeader>
                                <DialogTitle>
                                    {editing
                                        ? `Edit: ${selected.title}`
                                        : selected.title}
                                </DialogTitle>
                                <DialogDescription>
                                    {selected.category} ·{' '}
                                    {statusLabel(selected.status)} · Starts{' '}
                                    {selected.published_at}
                                </DialogDescription>
                            </DialogHeader>
                            {editing ? (
                                <AnnouncementForm
                                    key={selected.id}
                                    post={selected}
                                    cancel={() => {
                                        setSelected(null);
                                        setEditing(false);
                                    }}
                                />
                            ) : (
                                <>
                                    <p className="leading-7 whitespace-pre-wrap text-slate-700">
                                        {selected.body}
                                    </p>
                                    <AnnouncementImageCarousel
                                        images={selected.images}
                                    />
                                    {selected.ends_at_label && (
                                        <p className="text-sm text-muted-foreground">
                                            Visible until{' '}
                                            {selected.ends_at_label}
                                        </p>
                                    )}
                                    <div className="flex justify-between gap-2">
                                        <Button
                                            variant="ghost"
                                            className="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                            onClick={() =>
                                                setDeleting(selected)
                                            }
                                        >
                                            <Trash2 className="mr-2 size-4" />
                                            Delete announcement
                                        </Button>
                                        <Button
                                            onClick={() => setEditing(true)}
                                        >
                                            <Pencil className="mr-2 size-4" />
                                            Edit announcement
                                        </Button>
                                    </div>
                                </>
                            )}
                        </>
                    )}
                </DialogContent>
            </Dialog>
            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => {
                    if (!open && !deleteProcessing) setDeleting(null);
                }}
                title="Delete this announcement?"
                description={
                    deleting
                        ? `“${deleting.title}” and its uploaded photos will be permanently removed from the portal. This action cannot be undone.`
                        : ''
                }
                processing={deleteProcessing}
                onConfirm={deleteAnnouncement}
            />
        </>
    );
}
