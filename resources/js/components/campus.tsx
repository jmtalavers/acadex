import { Link, router } from '@inertiajs/react';
import { Bell, Inbox, Search } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';

export function PageHeader({
    eyebrow = 'Acadex',
    title,
    description,
    actions,
}: {
    eyebrow?: string;
    title: string;
    description?: string;
    actions?: ReactNode;
}) {
    return (
        <header className="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p className="mb-2 text-xs font-semibold tracking-[0.18em] text-primary uppercase">
                    {eyebrow}
                </p>
                <h1 className="text-3xl font-semibold tracking-tight">
                    {title}
                </h1>
                {description && (
                    <p className="mt-2 max-w-2xl text-sm leading-6 text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {actions}
        </header>
    );
}
export function StatCard({
    title,
    value,
    description,
    icon: Icon,
    tone = 'neutral',
}: {
    title: string;
    value: number | string;
    description?: string;
    icon?: LucideIcon;
    tone?: 'neutral' | 'info' | 'success' | 'warning' | 'danger';
}) {
    const tones = {
        neutral: {
            card: 'border-border bg-card',
            value: 'text-foreground',
            icon: 'text-muted-foreground',
        },
        info: {
            card: 'border-blue-200 bg-blue-50/70 dark:border-blue-900 dark:bg-blue-950/30',
            value: 'text-blue-900 dark:text-blue-100',
            icon: 'text-blue-700 dark:text-blue-300',
        },
        success: {
            card: 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-900 dark:bg-emerald-950/30',
            value: 'text-emerald-900 dark:text-emerald-100',
            icon: 'text-emerald-700 dark:text-emerald-300',
        },
        warning: {
            card: 'border-amber-200 bg-amber-50/70 dark:border-amber-900 dark:bg-amber-950/30',
            value: 'text-amber-950 dark:text-amber-100',
            icon: 'text-amber-700 dark:text-amber-300',
        },
        danger: {
            card: 'border-rose-200 bg-rose-50/70 dark:border-rose-900 dark:bg-rose-950/30',
            value: 'text-rose-900 dark:text-rose-100',
            icon: 'text-rose-700 dark:text-rose-300',
        },
    }[tone];

    return (
        <section className={`rounded-xl border p-5 shadow-sm ${tones.card}`}>
            <div className="flex items-center justify-between">
                <h2 className="text-sm text-muted-foreground">{title}</h2>
                {Icon && <Icon className={`size-4 ${tones.icon}`} />}
            </div>
            <p
                className={`mt-4 text-3xl font-semibold tabular-nums ${tones.value}`}
            >
                {value}
            </p>
            {description && (
                <p className="mt-2 text-xs text-muted-foreground">
                    {description}
                </p>
            )}
        </section>
    );
}
export function StatusBadge({
    active,
    label,
}: {
    active: boolean;
    label?: string;
}) {
    return (
        <Badge
            variant="outline"
            className={
                active
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'
                    : 'border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200'
            }
        >
            <span className="mr-1 size-1.5 rounded-full bg-current" />
            {label ?? (active ? 'Active' : 'Inactive')}
        </Badge>
    );
}
export function EmptyState({
    title,
    description,
    action,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="px-6 py-12 text-center">
            <Inbox className="mx-auto mb-3 size-7 text-muted-foreground" />
            <h3 className="font-medium">{title}</h3>
            {description && (
                <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
            )}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}
export function LoadingSkeleton() {
    return (
        <div role="status" aria-label="Loading content" className="space-y-4">
            <Skeleton className="h-8 w-48" />
            <Skeleton className="h-40 w-full" />
            <span className="sr-only">Loading…</span>
        </div>
    );
}
export type Column<T> = {
    key: string;
    label: string;
    render: (row: T) => ReactNode;
};
export function DataTable<T extends { id: number }>({
    caption,
    rows,
    columns,
    empty = 'No records found',
}: {
    caption: string;
    rows: T[];
    columns: Column<T>[];
    empty?: string;
}) {
    if (!rows.length)
        return (
            <EmptyState
                title={empty}
                description="Try adjusting your filters, or add a record when available."
            />
        );
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
                <caption className="sr-only">{caption}</caption>
                <thead className="border-y bg-muted/40 text-xs text-muted-foreground">
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.key}
                                scope="col"
                                className="px-5 py-3 font-medium"
                            >
                                {column.label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {rows.map((row) => (
                        <tr
                            key={row.id}
                            className="transition-colors hover:bg-muted/30"
                        >
                            {columns.map((column) => (
                                <td
                                    key={column.key}
                                    className="px-5 py-4 align-top"
                                >
                                    {column.render(row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
export type Paginated<T> = {
    data: T[];
    total: number;
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
export function Pagination({
    page,
}: {
    page: Omit<Paginated<unknown>, 'data'>;
}) {
    return (
        <nav
            aria-label="Pagination"
            className="flex flex-wrap items-center justify-between gap-3 border-t p-5 text-sm"
        >
            <span className="text-muted-foreground">
                {page.total} records · Page {page.current_page} of{' '}
                {page.last_page}
            </span>
            <div className="flex gap-2">
                {page.prev_page_url ? (
                    <Button variant="outline" asChild>
                        <Link href={page.prev_page_url} preserveScroll>
                            Previous
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" disabled>
                        Previous
                    </Button>
                )}
                {page.next_page_url ? (
                    <Button variant="outline" asChild>
                        <Link href={page.next_page_url} preserveScroll>
                            Next
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" disabled>
                        Next
                    </Button>
                )}
            </div>
        </nav>
    );
}
export function SearchInput({
    value,
    onChange,
    placeholder = 'Search records…',
}: {
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
}) {
    return (
        <div className="relative min-w-48 flex-1">
            <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input
                type="search"
                aria-label={placeholder}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder={placeholder}
                className="pl-9"
            />
        </div>
    );
}
export function FilterDropdown({
    label,
    value,
    onChange,
    options,
    disabled,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string }[];
    disabled?: boolean;
}) {
    return (
        <select
            aria-label={label}
            value={value}
            onChange={(event) => onChange(event.target.value)}
            disabled={disabled}
            className="h-9 max-w-full rounded-md border bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50"
        >
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}
export function AcademicTermSelector({
    terms,
    value,
    onChange,
}: {
    terms: { value: string; label: string }[];
    value: string;
    onChange: (value: string) => void;
}) {
    return (
        <FilterDropdown
            label="Academic term"
            value={value}
            onChange={onChange}
            disabled={!terms.length}
            options={
                terms.length
                    ? [{ value: '', label: 'All terms' }, ...terms]
                    : [{ value: '', label: 'No academic terms' }]
            }
        />
    );
}
export function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    onConfirm,
    processing = false,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
    onConfirm: () => void;
    processing?: boolean;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                        disabled={processing}
                    >
                        Cancel
                    </Button>
                    <Button onClick={onConfirm} disabled={processing}>
                        {processing ? 'Saving…' : 'Confirm change'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
export function NotificationDropdown({
    available = true,
    notifications = [],
    unreadCount = 0,
}: {
    available?: boolean;
    notifications?: {
        id: string;
        title: string;
        message: string;
        href: string;
        read: boolean;
    }[];
    unreadCount?: number;
}) {
    const [busy, setBusy] = useState(false);
    useEffect(() => {
        const timer = window.setInterval(
            () =>
                router.reload({
                    only: ['notifications', 'unreadNotificationCount'],
                }),
            30_000,
        );
        return () => window.clearInterval(timer);
    }, []);
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Notifications"
                    className="relative"
                >
                    <Bell className="size-4" />
                    {unreadCount > 0 && (
                        <span className="absolute -top-1 -right-1 flex min-h-4 min-w-4 items-center justify-center rounded-full bg-blue-600 px-1 text-[10px] leading-none font-semibold text-white ring-2 ring-background">
                            {unreadCount > 99 ? '99+' : unreadCount}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="max-h-[min(32rem,calc(100vh-6rem))] w-80 overflow-y-auto"
            >
                <DropdownMenuLabel className="flex items-center justify-between">
                    Notifications
                    {unreadCount > 0 && (
                        <span className="rounded-full bg-blue-100 px-2 py-0.5 text-xs text-blue-800">
                            {unreadCount}
                        </span>
                    )}
                </DropdownMenuLabel>
                {available && unreadCount > 0 && (
                    <div className="flex justify-end px-3 pb-2">
                        <button
                            type="button"
                            disabled={busy}
                            onClick={() => {
                                setBusy(true);
                                router.post(
                                    '/notifications/read-all',
                                    {},
                                    {
                                        preserveScroll: true,
                                        onFinish: () => setBusy(false),
                                    },
                                );
                            }}
                            className="text-xs font-medium text-primary hover:underline disabled:opacity-50"
                        >
                            Mark all as read
                        </button>
                    </div>
                )}
                {available ? (
                    notifications.length ? (
                        notifications.map((notification) => (
                            <button
                                key={notification.id}
                                type="button"
                                disabled={busy}
                                onClick={() => {
                                    setBusy(true);
                                    router.post(
                                        `/notifications/${notification.id}/read`,
                                        {},
                                        { onFinish: () => setBusy(false) },
                                    );
                                }}
                                className={`block w-full rounded px-3 py-2 text-left hover:bg-muted ${notification.read ? 'opacity-70' : 'bg-blue-50'}`}
                            >
                                <span className="block text-sm font-medium">
                                    {notification.title}
                                </span>
                                <span className="mt-1 block text-xs text-muted-foreground">
                                    {notification.message}
                                </span>
                            </button>
                        ))
                    ) : (
                        <p className="p-4 text-sm text-muted-foreground">
                            No notifications yet.
                        </p>
                    )
                ) : (
                    <p className="p-4 text-sm text-muted-foreground">
                        Notifications will appear here.
                    </p>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
