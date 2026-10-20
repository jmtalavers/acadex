import { useEffect, useRef, useState, type FormEvent } from 'react';
import { MessageCircle, Minus, Plus, Send, X } from 'lucide-react';
import { router, usePage } from '@inertiajs/react';
import { Textarea } from '@/components/ui/textarea';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';

type Contact = {
    kind: 'faculty' | 'student' | 'peer';
    offering_id: number | null;
    student_id: number | null;
    recipient_student_id: number | null;
    name: string | null;
    photo_url: string | null;
    course: string;
    section: string;
};
type Conversation = {
    id: number;
    name: string | null;
    photo_url: string | null;
    course: string;
    section: string;
    last_message: string | null;
    last_message_at: string | null;
    unread_count: number;
};
type Message = {
    id: number;
    body: string;
    sender_id: number;
    sender: string | null;
    photo_url: string | null;
    mine: boolean;
    seen: boolean;
    created_at: string | null;
};
type ChatData = {
    contacts: Contact[];
    conversations: Conversation[];
    selected: (Conversation & { messages: Message[] }) | null;
};

async function requestChat(url: string, options?: RequestInit) {
    const xsrf = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
        ?.slice('XSRF-TOKEN='.length);
    const headers = new Headers({
        Accept: 'application/json',
        'Content-Type': 'application/json',
    });
    if (xsrf) headers.set('X-XSRF-TOKEN', decodeURIComponent(xsrf));
    new Headers(options?.headers).forEach((value, key) =>
        headers.set(key, value),
    );

    return fetch(url, {
        credentials: 'same-origin',
        headers,
        ...options,
    });
}

export function FloatingChat() {
    const page = usePage();
    const { auth } = page.props;
    const allowed =
        auth.permissions.includes('student-portal.view') ||
        auth.permissions.includes('faculty.view');
    const onFullInbox = page.url.startsWith('/messages');
    const [open, setOpen] = useState(false);
    const [minimized, setMinimized] = useState(false);
    const [data, setData] = useState<ChatData>({
        contacts: [],
        conversations: [],
        selected: null,
    });
    const [draft, setDraft] = useState('');
    const [loading, setLoading] = useState(false);
    const [starting, setStarting] = useState(false);
    const messageListRef = useRef<HTMLDivElement>(null);

    async function load(conversationId?: number, markRead = false) {
        const params = new URLSearchParams();
        if (conversationId) params.set('conversation', String(conversationId));
        if (markRead) params.set('mark_read', '1');
        const query = params.size ? `?${params}` : '';
        const response = await requestChat(`/messages/widget${query}`);
        if (response.ok) setData((await response.json()) as ChatData);
    }

    useEffect(() => {
        if (!allowed) return;
        void load();
    }, [allowed]);

    useEffect(() => {
        if (!open || minimized) return;
        const timer = window.setInterval(
            () => void load(data.selected?.id, true),
            2500,
        );
        return () => window.clearInterval(timer);
    }, [open, minimized, data.selected?.id]);

    const newestMessageId = data.selected?.messages.at(-1)?.id;
    useEffect(() => {
        if (newestMessageId !== undefined) {
            messageListRef.current?.scrollTo({
                top: messageListRef.current.scrollHeight,
                behavior: 'smooth',
            });
        }
    }, [newestMessageId]);

    if (!allowed || onFullInbox) return null;

    async function begin(contact: Contact) {
        setLoading(true);
        try {
            const payload =
                contact.kind === 'peer'
                    ? { recipient_student_id: contact.recipient_student_id }
                    : {
                          course_offering_id: contact.offering_id,
                          student_id: contact.student_id,
                      };
            const response = await requestChat('/messages', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (response.ok) {
                const result = (await response.json()) as {
                    conversation_id: number;
                };
                await load(result.conversation_id, true);
                setStarting(false);
                setOpen(true);
            }
        } finally {
            setLoading(false);
        }
    }

    async function send(event: FormEvent) {
        event.preventDefault();
        if (!draft.trim() || !data.selected) return;
        const sentBody = draft;
        const conversationId = data.selected.id;
        setDraft('');
        setLoading(true);
        let sent = false;
        try {
            const response = await requestChat(`/messages/${conversationId}`, {
                method: 'POST',
                body: JSON.stringify({ body: sentBody }),
            });
            if (response.ok) {
                sent = true;
                await load(conversationId, true);
            }
        } catch {
            // Keep a successfully submitted message cleared if only the refresh failed.
        } finally {
            if (!sent) setDraft(sentBody);
            setLoading(false);
        }
    }

    const unread = data.conversations.reduce(
        (total, conversation) => total + conversation.unread_count,
        0,
    );
    const selected = data.selected;

    return (
        <div className="fixed right-5 bottom-5 z-[60] flex flex-col items-end gap-3">
            {open && !minimized && (
                <section
                    className="flex h-[min(620px,calc(100dvh-7rem))] w-[min(390px,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border bg-white shadow-2xl"
                    aria-label="Private messages"
                >
                    <header className="flex items-center justify-between bg-blue-700 px-4 py-3 text-white">
                        <div>
                            <h2 className="font-semibold">Messages</h2>
                            <p className="text-xs text-blue-100">
                                Chat with classmates and faculty
                            </p>
                        </div>
                        <div className="flex gap-1">
                            <button
                                aria-label="Minimize chat"
                                onClick={() => setMinimized(true)}
                                className="rounded-lg p-2 hover:bg-blue-600"
                            >
                                <Minus className="size-4" />
                            </button>
                            <button
                                aria-label="Close chat"
                                onClick={() => setOpen(false)}
                                className="rounded-lg p-2 hover:bg-blue-600"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                    </header>
                    <div className="flex min-h-0 flex-1 flex-col">
                        <div className="flex gap-2 overflow-x-auto border-b p-2">
                            {data.conversations.map((conversation) => (
                                <button
                                    key={conversation.id}
                                    onClick={() => {
                                        setStarting(false);
                                        void load(conversation.id, true);
                                    }}
                                    className={`flex w-40 shrink-0 items-start gap-2 rounded-lg px-2 py-2 text-left text-xs ${selected?.id === conversation.id ? 'bg-blue-50 text-blue-800' : 'hover:bg-slate-50'}`}
                                >
                                    <Avatar className="mt-0.5 size-8">
                                        <AvatarImage
                                            src={
                                                conversation.photo_url ??
                                                undefined
                                            }
                                            alt=""
                                        />
                                        <AvatarFallback className="text-[10px]">
                                            {conversation.name
                                                ?.split(/\s+/)
                                                .map((part) => part[0])
                                                .join('')
                                                .slice(0, 2)
                                                .toUpperCase()}
                                        </AvatarFallback>
                                    </Avatar>
                                    <span className="min-w-0 flex-1">
                                        <span className="flex items-center justify-between gap-1">
                                            <span className="truncate font-semibold">
                                                {conversation.name}
                                            </span>
                                            {conversation.unread_count > 0 && (
                                                <span className="rounded-full bg-blue-600 px-1.5 text-[10px] text-white">
                                                    {conversation.unread_count}
                                                </span>
                                            )}
                                        </span>
                                        <span className="block truncate text-[10px] text-muted-foreground">
                                            {conversation.last_message_at ??
                                                conversation.course}
                                        </span>
                                        <span className="block truncate text-muted-foreground">
                                            {conversation.last_message ??
                                                'Conversation started'}
                                        </span>
                                    </span>
                                </button>
                            ))}
                            <button
                                onClick={() => setStarting(true)}
                                className="flex shrink-0 items-center gap-1 rounded-lg bg-slate-100 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-200"
                            >
                                <Plus className="size-3" />
                                New
                            </button>
                            {data.conversations.length === 0 && (
                                <span className="px-2 py-1 text-xs text-muted-foreground">
                                    No conversations yet
                                </span>
                            )}
                        </div>
                        {selected && !starting ? (
                            <>
                                <div className="flex items-center gap-3 border-b px-4 py-2">
                                    <Avatar className="size-9">
                                        <AvatarImage
                                            src={
                                                selected.photo_url ?? undefined
                                            }
                                            alt=""
                                        />
                                        <AvatarFallback>
                                            {selected.name
                                                ?.split(/\s+/)
                                                .map((part) => part[0])
                                                .join('')
                                                .slice(0, 2)
                                                .toUpperCase()}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">
                                            {selected.name}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {selected.course} ·{' '}
                                            {selected.section}
                                        </p>
                                    </div>
                                </div>
                                <div
                                    ref={messageListRef}
                                    className="flex-1 space-y-3 overflow-y-auto bg-slate-50 p-3"
                                >
                                    {selected.messages.map((message) => (
                                        <div
                                            key={message.id}
                                            className={`flex items-end gap-2 ${message.mine ? 'justify-end' : 'justify-start'}`}
                                        >
                                            <Avatar
                                                className={`size-7 border ${message.mine ? 'order-2' : ''}`}
                                            >
                                                <AvatarImage
                                                    src={
                                                        message.mine
                                                            ? auth.user.avatar
                                                            : (message.photo_url ??
                                                              undefined)
                                                    }
                                                    alt=""
                                                />
                                                <AvatarFallback className="text-[9px]">
                                                    {(message.mine
                                                        ? auth.user.name
                                                        : message.sender
                                                    )
                                                        ?.split(/\s+/)
                                                        .map((part) => part[0])
                                                        .join('')
                                                        .slice(0, 2)
                                                        .toUpperCase()}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div
                                                className={`max-w-[78%] rounded-2xl px-3 py-2 ${message.mine ? 'bg-blue-600 text-white' : 'border bg-white'}`}
                                            >
                                                <p className="text-sm break-words whitespace-pre-wrap">
                                                    {message.body}
                                                </p>
                                                <p
                                                    className={`mt-1 text-[10px] ${message.mine ? 'text-blue-100' : 'text-muted-foreground'}`}
                                                >
                                                    {message.mine
                                                        ? 'You'
                                                        : message.sender}{' '}
                                                    · {message.created_at}
                                                </p>
                                                {message.mine &&
                                                    message.id ===
                                                        selected.messages.at(-1)
                                                            ?.id && (
                                                        <p className="mt-1 text-right text-[10px] font-medium text-blue-100">
                                                            {message.seen
                                                                ? 'Seen'
                                                                : 'Sent'}
                                                        </p>
                                                    )}
                                            </div>
                                        </div>
                                    ))}
                                    {selected.messages.length === 0 && (
                                        <p className="pt-8 text-center text-xs text-muted-foreground">
                                            Send a message to start the
                                            conversation.
                                        </p>
                                    )}
                                </div>
                                <form
                                    onSubmit={send}
                                    className="flex items-end gap-2 border-t p-3"
                                >
                                    <Textarea
                                        value={draft}
                                        onChange={(event) =>
                                            setDraft(event.target.value)
                                        }
                                        rows={2}
                                        maxLength={5000}
                                        placeholder="Write a message..."
                                        className="min-h-10 resize-none text-sm"
                                    />
                                    <button
                                        disabled={loading || !draft.trim()}
                                        aria-label="Send message"
                                        className="rounded-lg bg-blue-700 p-3 text-white hover:bg-blue-800 disabled:opacity-50"
                                    >
                                        <Send className="size-4" />
                                    </button>
                                </form>
                            </>
                        ) : (
                            <div className="flex-1 overflow-y-auto p-3">
                                <p className="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                    Start a conversation
                                </p>
                                {[
                                    ...data.contacts.filter(
                                        (contact) => contact.kind === 'peer',
                                    ),
                                    ...data.contacts.filter(
                                        (contact) => contact.kind !== 'peer',
                                    ),
                                ].map((contact, index) => (
                                    <button
                                        disabled={loading}
                                        key={`${contact.kind}-${contact.recipient_student_id ?? contact.offering_id}-${contact.student_id}-${index}`}
                                        onClick={() => void begin(contact)}
                                        className="flex w-full items-center gap-3 rounded-lg p-3 text-left hover:bg-blue-50 disabled:opacity-50"
                                    >
                                        <Avatar className="size-10">
                                            <AvatarImage
                                                src={
                                                    contact.photo_url ??
                                                    undefined
                                                }
                                                alt=""
                                            />
                                            <AvatarFallback>
                                                {contact.name
                                                    ?.split(/\s+/)
                                                    .map((part) => part[0])
                                                    .join('')
                                                    .slice(0, 2)
                                                    .toUpperCase()}
                                            </AvatarFallback>
                                        </Avatar>
                                        <span className="min-w-0">
                                            <span className="block truncate text-sm font-medium">
                                                {contact.name ?? 'Student'}
                                            </span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {contact.kind === 'peer'
                                                    ? 'Classmate / student'
                                                    : contact.kind === 'faculty'
                                                      ? 'Faculty'
                                                      : 'Student'}{' '}
                                                ? {contact.course} ?{' '}
                                                {contact.section}
                                            </span>
                                        </span>
                                    </button>
                                ))}
                                {data.contacts.length === 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        No active class contacts are available.
                                    </p>
                                )}
                            </div>
                        )}
                    </div>
                    <footer className="border-t px-3 py-2 text-right">
                        <button
                            onClick={() => router.visit('/messages')}
                            className="text-xs font-medium text-blue-700 hover:underline"
                        >
                            Open full inbox
                        </button>
                    </footer>
                </section>
            )}
            {open && minimized && (
                <button
                    onClick={() => setMinimized(false)}
                    className="rounded-full border bg-white px-4 py-2 text-sm font-medium shadow-lg"
                >
                    Messages
                </button>
            )}
            {!open && (
                <button
                    onClick={() => {
                        setOpen(true);
                        setMinimized(false);
                        void load(selected?.id, true);
                    }}
                    aria-label="Open messages"
                    className="relative flex size-14 items-center justify-center rounded-full bg-blue-700 text-white shadow-xl transition hover:scale-105 hover:bg-blue-800"
                >
                    <MessageCircle className="size-6" />
                    {unread > 0 && (
                        <span className="absolute -top-1 -right-1 flex min-h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-xs font-bold text-white">
                            {unread > 99 ? '99+' : unread}
                        </span>
                    )}
                </button>
            )}
        </div>
    );
}
