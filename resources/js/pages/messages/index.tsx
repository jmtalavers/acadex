import { Head, router } from "@inertiajs/react";
import { MessageCircle, Send } from "lucide-react";
import { FormEvent, useEffect, useRef, useState } from "react";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/textarea";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { usePage } from "@inertiajs/react";
import DashboardLayout from "@/layouts/dashboard-layout";

type Contact = {
    kind: "faculty" | "student" | "peer";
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

export default function Messages({
    contacts,
    conversations,
    selected,
}: {
    contacts: Contact[];
    conversations: Conversation[];
    selected: (Conversation & { messages: Message[] }) | null;
}) {
    const [body, setBody] = useState("");
    const messageListRef = useRef<HTMLDivElement>(null);
    const { auth } = usePage().props;
    const contactGroups = [
        {
            label: "Classmates and students",
            contacts: contacts.filter((contact) => contact.kind === "peer"),
        },
        {
            label: "Faculty and class contacts",
            contacts: contacts.filter((contact) => contact.kind !== "peer"),
        },
    ].filter((group) => group.contacts.length > 0);

    useEffect(() => {
        if (!selected) return;
        const timer = window.setInterval(() => {
            if (!document.hidden)
                router.reload({
                    only: ["conversations", "selected"],
                    preserveUrl: true,
                });
        }, 3000);
        return () => window.clearInterval(timer);
    }, [selected?.id]);

    const newestMessageId = selected?.messages.at(-1)?.id;
    useEffect(() => {
        if (newestMessageId !== undefined) {
            messageListRef.current?.scrollTo({
                top: messageListRef.current.scrollHeight,
                behavior: "smooth",
            });
        }
    }, [newestMessageId]);

    function send(event: FormEvent) {
        event.preventDefault();
        if (!selected || !body.trim()) return;
        const sentBody = body;
        setBody("");
        router.post(
            `/messages/${selected.id}`,
            { body: sentBody },
            {
                preserveScroll: true,
                onError: () => setBody((current) => current || sentBody),
            },
        );
    }

    return (
        <>
            <Head title="Messages" />
            <main className="mx-auto max-w-7xl space-y-6 p-5 md:p-8">
                <header>
                    <p className="text-sm font-semibold uppercase tracking-wide text-blue-700">
                        Private messages
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold">Messages</h1>
                    <p className="mt-2 text-muted-foreground">
                        Chat privately with classmates, other students, and your
                        assigned faculty.
                    </p>
                </header>
                <section className="grid min-h-[620px] overflow-hidden rounded-2xl border bg-white shadow-sm md:grid-cols-[320px_1fr]">
                    <aside className="border-b md:border-r md:border-b-0">
                        <div className="border-b p-4">
                            <h2 className="font-semibold">Conversations</h2>
                        </div>
                        <div className="max-h-60 overflow-y-auto md:max-h-[420px]">
                            {conversations.map((item) => (
                                <button
                                    key={item.id}
                                    onClick={() =>
                                        router.get(
                                            "/messages",
                                            { conversation: item.id },
                                            {
                                                preserveState: true,
                                                preserveScroll: true,
                                            },
                                        )
                                    }
                                    className={`flex w-full items-center gap-3 border-b p-4 text-left hover:bg-blue-50 ${selected?.id === item.id ? "bg-blue-50" : ""}`}
                                >
                                    <Avatar className="size-11 border">
                                        <AvatarImage
                                            src={item.photo_url ?? undefined}
                                            alt=""
                                        />
                                        <AvatarFallback>
                                            {item.name
                                                ?.split(/\s+/)
                                                .map((part) => part[0])
                                                .join("")
                                                .slice(0, 2)
                                                .toUpperCase()}
                                        </AvatarFallback>
                                    </Avatar>
                                    <span className="min-w-0 flex-1">
                                        <span className="flex items-center justify-between gap-2">
                                            <span className="truncate font-medium">
                                                {item.name ?? "User"}
                                            </span>
                                            <span className="flex shrink-0 items-center gap-2">
                                                {item.last_message_at && (
                                                    <span className="text-[11px] text-muted-foreground">
                                                        {item.last_message_at}
                                                    </span>
                                                )}
                                                {item.unread_count > 0 && (
                                                    <span className="rounded-full bg-blue-600 px-2 py-0.5 text-xs text-white">
                                                        {item.unread_count}
                                                    </span>
                                                )}
                                            </span>
                                        </span>
                                        <span className="mt-1 block truncate text-xs text-muted-foreground">
                                            {item.course} · {item.section}
                                        </span>
                                        <span className="mt-2 block truncate text-sm text-muted-foreground">
                                            {item.last_message ??
                                                "Conversation started"}
                                        </span>
                                    </span>
                                </button>
                            ))}
                            {conversations.length === 0 && (
                                <p className="p-4 text-sm text-muted-foreground">
                                    No conversations yet.
                                </p>
                            )}
                        </div>
                        <div className="border-t p-4">
                            <h2 className="mb-2 font-semibold">
                                Start a conversation
                            </h2>
                            <div className="space-y-2">
                                {contactGroups.map((group) => (
                                    <div key={group.label}>
                                        <p className="pt-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                            {group.label}
                                        </p>
                                        {group.contacts.map(
                                            (contact, index) => (
                                                <form
                                                    key={`${contact.kind}-${contact.recipient_student_id ?? contact.offering_id}-${contact.student_id}-${index}`}
                                                    onSubmit={(event) => {
                                                        event.preventDefault();
                                                        const payload =
                                                            contact.kind ===
                                                            "peer"
                                                                ? {
                                                                      recipient_student_id:
                                                                          contact.recipient_student_id,
                                                                  }
                                                                : {
                                                                      course_offering_id:
                                                                          contact.offering_id,
                                                                      student_id:
                                                                          contact.student_id,
                                                                  };
                                                        router.post(
                                                            "/messages",
                                                            payload,
                                                        );
                                                    }}
                                                >
                                                    <button className="flex w-full items-center gap-3 rounded-lg border p-3 text-left hover:border-blue-300 hover:bg-blue-50">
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
                                                                    ?.split(
                                                                        /\s+/,
                                                                    )
                                                                    .map(
                                                                        (
                                                                            part,
                                                                        ) =>
                                                                            part[0],
                                                                    )
                                                                    .join("")
                                                                    .slice(0, 2)
                                                                    .toUpperCase()}
                                                            </AvatarFallback>
                                                        </Avatar>
                                                        <span className="min-w-0">
                                                            <span className="block truncate text-sm font-medium">
                                                                {contact.name ??
                                                                    "Student"}
                                                            </span>
                                                            <span className="block truncate text-xs text-muted-foreground">
                                                                {contact.course}{" "}
                                                                ·{" "}
                                                                {
                                                                    contact.section
                                                                }
                                                            </span>
                                                        </span>
                                                    </button>
                                                </form>
                                            ),
                                        )}
                                    </div>
                                ))}
                                {contacts.length === 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        No active class contacts are available.
                                    </p>
                                )}
                            </div>
                        </div>
                    </aside>
                    <div className="flex min-h-[480px] flex-col">
                        {selected ? (
                            <>
                                <div className="flex items-center gap-3 border-b p-4">
                                    <Avatar className="size-10 border">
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
                                                .join("")
                                                .slice(0, 2)
                                                .toUpperCase()}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div>
                                        <h2 className="font-semibold">
                                            {selected.name}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {selected.course} ·{" "}
                                            {selected.section}
                                        </p>
                                    </div>
                                </div>
                                <div
                                    ref={messageListRef}
                                    className="flex-1 space-y-3 overflow-y-auto bg-slate-50/70 p-4 md:p-6"
                                >
                                    {selected.messages.map((message) => (
                                        <div
                                            key={message.id}
                                            className={`flex items-end gap-2 ${message.mine ? "justify-end" : "justify-start"}`}
                                        >
                                            <Avatar
                                                className={`size-8 border ${message.mine ? "order-2" : ""}`}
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
                                                <AvatarFallback>
                                                    {(message.mine
                                                        ? auth.user.name
                                                        : message.sender
                                                    )
                                                        ?.split(/\s+/)
                                                        .map((part) => part[0])
                                                        .join("")
                                                        .slice(0, 2)
                                                        .toUpperCase()}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div
                                                className={`max-w-[80%] rounded-2xl px-4 py-3 shadow-sm ${message.mine ? "bg-blue-600 text-white" : "border bg-white"}`}
                                            >
                                                <p className="whitespace-pre-wrap break-words text-sm">
                                                    {message.body}
                                                </p>
                                                <p
                                                    className={`mt-1 text-[11px] ${message.mine ? "text-blue-100" : "text-muted-foreground"}`}
                                                >
                                                    {message.mine
                                                        ? "You"
                                                        : message.sender}{" "}
                                                    · {message.created_at}
                                                </p>
                                                {message.mine &&
                                                    message.id ===
                                                        selected.messages.at(-1)
                                                            ?.id && (
                                                        <p className="mt-1 text-right text-[10px] font-medium text-blue-100">
                                                            {message.seen
                                                                ? "Seen"
                                                                : "Sent"}
                                                        </p>
                                                    )}
                                            </div>
                                        </div>
                                    ))}
                                    {selected.messages.length === 0 && (
                                        <p className="pt-12 text-center text-sm text-muted-foreground">
                                            Send a message to start the
                                            conversation.
                                        </p>
                                    )}
                                </div>
                                <form
                                    onSubmit={send}
                                    className="flex items-end gap-2 border-t p-3 md:p-4"
                                >
                                    <Textarea
                                        value={body}
                                        onChange={(event) =>
                                            setBody(event.target.value)
                                        }
                                        placeholder="Write a message…"
                                        maxLength={5000}
                                        rows={2}
                                        className="resize-none"
                                    />
                                    <Button
                                        type="submit"
                                        disabled={!body.trim()}
                                        aria-label="Send message"
                                    >
                                        <Send className="mr-2 size-4" />
                                        Send
                                    </Button>
                                </form>
                            </>
                        ) : (
                            <div className="flex flex-1 flex-col items-center justify-center p-8 text-center text-muted-foreground">
                                <MessageCircle className="mb-3 size-10 text-blue-300" />
                                <p className="font-medium">
                                    Choose or start a conversation
                                </p>
                                <p className="mt-1 text-sm">
                                    Select a class contact on the left to send a
                                    private message.
                                </p>
                            </div>
                        )}
                    </div>
                </section>
            </main>
        </>
    );
}

Messages.layout = (page: React.ReactNode) => (
    <DashboardLayout
        breadcrumbs={[
            { title: "Dashboard", href: "/dashboard" },
            { title: "Messages", href: "/messages" },
        ]}
    >
        {page}
    </DashboardLayout>
);
