import { useChat, type ChatPayload } from '@laravel/converse-react';
import {
    ArrowUp,
    Bot,
    History,
    MessageCircle,
    Minus,
    Plus,
    Square,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';

type Session = {
    chat: ChatPayload;
    history: { id: string; title: string; updated: string }[];
};

async function fetchSession(query: string): Promise<Session> {
    const response = await fetch('/dashboard/chat' + query, {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
    });
    if (!response.ok) throw new Error('Chat unavailable');
    return response.json();
}

export default function FloatingChat() {
    const [open, setOpen] = useState(false);
    const [session, setSession] = useState<Session>();
    const [history, setHistory] = useState<Session['history']>();
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);
    const [limit, setLimit] = useState(50);
    const launcher = useRef<HTMLButtonElement>(null);

    async function load(query = '', list = false, count = 50) {
        if (loading) return;
        setLoading(true);
        setFailed(false);
        try {
            const data = await fetchSession(query);
            if (list) setHistory(data.history);
            else {
                setSession(data);
                setLimit(count);
                setHistory(undefined);
            }
        } catch {
            setFailed(true);
        } finally {
            setLoading(false);
        }
    }

    function minimize() {
        setOpen(false);
        launcher.current?.focus();
    }

    return (
        <>
            <button
                ref={launcher}
                aria-label="Store assistant"
                aria-expanded={open}
                aria-controls="store-chat"
                className="fixed right-5 bottom-5 z-40 grid size-14 place-items-center rounded-full bg-primary text-primary-foreground shadow-lg transition-transform hover:scale-105"
                onClick={() => {
                    setOpen(!open);
                    if (!session && !open) void load();
                }}
            >
                {open ? <X /> : <MessageCircle />}
            </button>
            <section
                id="store-chat"
                aria-label="Store assistant"
                role="dialog"
                hidden={!open}
                onKeyDown={(e) => {
                    if (e.key === 'Escape') minimize();
                }}
                className="fixed inset-0 z-50 flex flex-col overflow-hidden border bg-background shadow-2xl motion-safe:animate-in motion-safe:slide-in-from-bottom-3 sm:inset-auto sm:right-5 sm:bottom-22 sm:h-[min(520px,calc(100dvh-7rem))] sm:w-[380px] sm:rounded-2xl"
            >
                <header className="flex items-center border-b p-3">
                    <Bot className="mr-2 size-5" />
                    <h2 className="grow text-sm font-semibold">
                        {history ? 'Chat history' : 'Store assistant'}
                    </h2>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={history ? 'Back to chat' : 'Chat history'}
                        onClick={() =>
                            history
                                ? setHistory(undefined)
                                : void load('', true)
                        }
                    >
                        {history ? <MessageCircle /> : <History />}
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="New chat"
                        onClick={() => void load('?new=1')}
                    >
                        <Plus />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Minimize"
                        onClick={minimize}
                    >
                        <Minus />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Close chat"
                        onClick={() => {
                            minimize();
                            setHistory(undefined);
                            setSession(undefined);
                        }}
                    >
                        <X />
                    </Button>
                </header>
                {loading && (
                    <p role="status" className="p-3 text-sm">
                        Loading…
                    </p>
                )}
                {failed && (
                    <p role="alert" className="p-3 text-sm">
                        Couldn’t load chat.{' '}
                        <button
                            className="underline"
                            onClick={() => void load()}
                        >
                            Retry
                        </button>
                    </p>
                )}
                {history && (
                    <div className="flex-1 overflow-auto p-3">
                        {!history.length && (
                            <p className="text-sm text-muted-foreground">
                                No conversations yet.
                            </p>
                        )}
                        {history.map((item) => (
                            <button
                                className="block w-full rounded-lg p-3 text-left text-sm hover:bg-muted"
                                key={item.id}
                                onClick={() => void load('?thread=' + item.id)}
                            >
                                <span className="block truncate font-medium">
                                    {item.title || 'Conversation'}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {new Date(item.updated).toLocaleString()}
                                </span>
                            </button>
                        ))}
                    </div>
                )}
                {session && (
                    <Conversation
                        key={session.chat.threadId + '-' + limit}
                        session={session}
                        visible={open && !history}
                        limit={limit}
                        older={() =>
                            void load(
                                '?thread=' +
                                    session.chat.threadId +
                                    '&limit=' +
                                    (limit + 50),
                                false,
                                limit + 50,
                            )
                        }
                    />
                )}
            </section>
        </>
    );
}

function Conversation({
    session,
    visible,
    limit,
    older,
}: {
    session: Session;
    visible: boolean;
    limit: number;
    older: () => void;
}) {
    const { messages, send, streaming, error, cancel, clearError, can, retry } =
        useChat(session.chat);
    const [draft, setDraft] = useState('');
    const transcript = useRef<HTMLDivElement>(null);
    const input = useRef<HTMLInputElement>(null);
    const follow = useRef(limit === 50);
    useEffect(() => {
        if (visible) input.current?.focus();
    }, [visible]);
    useEffect(() => {
        const el = transcript.current;
        if (el && visible && follow.current) el.scrollTop = el.scrollHeight;
    }, [messages, visible, streaming]);

    return (
        <div hidden={!visible} className="flex min-h-0 flex-1 flex-col">
            <div
                ref={transcript}
                role="log"
                className="flex-1 space-y-4 overflow-y-auto p-4 text-sm"
                onScroll={(e) => {
                    const el = e.currentTarget;
                    follow.current =
                        el.scrollHeight - el.scrollTop - el.clientHeight < 60;
                }}
            >
                {messages.length >= limit && limit < 5000 && !streaming && (
                    <button onClick={older} className="underline">
                        Load earlier messages
                    </button>
                )}
                {!messages.length && (
                    <>
                        <p className="rounded-2xl rounded-bl-sm bg-muted p-3">
                            What would you like to know about your store?
                        </p>
                        {[
                            'What were net sales this month?',
                            'Which products have fewer than 10 units?',
                            'How many users are verified?',
                        ].map((question) => (
                            <button
                                key={question}
                                className="block rounded-xl border px-3 py-2 text-left text-xs hover:bg-muted"
                                onClick={() => {
                                    setDraft(question);
                                    input.current?.focus();
                                }}
                            >
                                {question}
                            </button>
                        ))}
                    </>
                )}
                {messages.map(
                    (message) =>
                        message.content && (
                            <div
                                key={message.key}
                                className={
                                    message.role === 'user'
                                        ? 'ml-auto w-fit max-w-[85%] text-right'
                                        : 'w-fit max-w-[90%]'
                                }
                            >
                                <p
                                    className={
                                        'rounded-2xl px-3 py-2 text-left break-words whitespace-pre-wrap ' +
                                        (message.role === 'user'
                                            ? 'rounded-br-sm bg-primary text-primary-foreground'
                                            : 'rounded-bl-sm bg-muted')
                                    }
                                >
                                    {message.content}
                                </p>
                                {message.createdAt && (
                                    <time
                                        className="text-xs text-muted-foreground"
                                        dateTime={message.createdAt}
                                    >
                                        {new Date(
                                            message.createdAt,
                                        ).toLocaleTimeString([], {
                                            hour: '2-digit',
                                            minute: '2-digit',
                                        })}
                                    </time>
                                )}
                            </div>
                        ),
                )}
                {streaming && (
                    <p className="animate-pulse text-xs text-muted-foreground">
                        Assistant is typing…
                    </p>
                )}
                {error && (
                    <p role="alert">
                        Couldn’t complete the reply.{' '}
                        {can.retry && (
                            <button
                                className="underline"
                                onClick={() => void retry()}
                            >
                                Retry
                            </button>
                        )}{' '}
                        <button className="underline" onClick={clearError}>
                            Dismiss
                        </button>
                    </p>
                )}
            </div>
            <form
                className="m-3 flex items-center gap-2 rounded-2xl border p-2 focus-within:ring-1"
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!draft.trim() || streaming) return;
                    follow.current = true;
                    const question = draft.trim();
                    setDraft('');
                    void send(question).then((ok) => {
                        if (!ok) setDraft((current) => current || question);
                    });
                }}
            >
                <input
                    ref={input}
                    aria-label="Ask about your store"
                    placeholder="Ask about your store…"
                    className="min-w-0 flex-1 px-2 text-sm outline-none"
                    value={draft}
                    onChange={(e) => setDraft(e.target.value)}
                />
                {streaming ? (
                    <Button
                        type="button"
                        size="icon"
                        aria-label="Stop reply"
                        onClick={() => void cancel()}
                    >
                        <Square />
                    </Button>
                ) : (
                    <Button
                        size="icon"
                        disabled={!draft.trim()}
                        aria-label="Send message"
                    >
                        <ArrowUp />
                    </Button>
                )}
            </form>
        </div>
    );
}
