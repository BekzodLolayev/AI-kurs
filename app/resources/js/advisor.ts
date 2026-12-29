import { reactive, watch } from 'vue';
import { t } from '@/lang';

export interface Source {
    title: string;
    url: string;
}

export interface Message {
    from: 'me' | 'advisor' | 'problem';
    text: string;
    /** Tayyor javobning bezakli ko'rinishi: serverda tozalangan. */
    html?: string;
    sources?: Source[];
}

type Event =
    | { type: 'text'; text: string }
    | { type: 'done'; html: string; sources: Source[] }
    | { type: 'error'; message: string };

const STORAGE = 'maslahatchi';

/** Suhbat sahifadan sahifaga o'tganda ham, til almashganda ham saqlanadi va brauzer yopilganda o'chadi. */
export const chat = reactive({ owner: '', conversation: '', messages: [] as Message[], isBusy: false });

function newId(): string {
    const b = crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const hex = [...b].map((n) => n.toString(16).padStart(2, '0')).join('');
    return hex.replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
}

export function restart() {
    chat.conversation = newId();
    chat.messages = [];
}

/** Hisob almashgan bo'lsa, oldingi odamning suhbati ochilmaydi. */
export function openFor(owner: string) {
    if (chat.owner === owner) return;
    chat.owner = owner;
    try {
        const saved = JSON.parse(sessionStorage.getItem(STORAGE) ?? 'null');
        if (saved?.owner === owner && Array.isArray(saved.messages)) {
            chat.conversation = saved.conversation;
            chat.messages = saved.messages;
            return;
        }
    } catch {
        // Xotira yopiq yoki buzilgan: yangi suhbat boshlanadi.
    }
    restart();
}

watch(
    () => [chat.isBusy, chat.conversation],
    () => {
        if (chat.isBusy) return;
        try {
            sessionStorage.setItem(STORAGE, JSON.stringify({ owner: chat.owner, conversation: chat.conversation, messages: chat.messages }));
        } catch {
            // Saqlanmasa ham suhbat shu sahifada davom etadi.
        }
    },
);

async function* events(body: ReadableStream<Uint8Array>): AsyncGenerator<Event> {
    const reader = body.pipeThrough(new TextDecoderStream() as ReadableWritablePair<string, Uint8Array>).getReader();
    let left = '';
    for (;;) {
        const { done, value } = await reader.read();
        if (done) return;
        const lines = (left + value).split('\n');
        left = lines.pop()!;
        for (const line of lines) if (line) yield JSON.parse(line);
    }
}

async function send(question: string): Promise<Response> {
    const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '';
    return fetch('/maslahatchi', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token) },
        body: JSON.stringify({ question, conversation: chat.conversation }),
    });
}

export async function ask(question: string) {
    const { conversation } = chat;
    // Javob kelguncha suhbat yangilangan yoki hisob almashgan bo'lsa, javob boshqa suhbatga tushmaydi.
    const isSame = () => chat.conversation === conversation;
    const problem = (text: string) => isSame() && chat.messages.push({ from: 'problem', text });

    chat.messages.push({ from: 'me', text: question });
    chat.isBusy = true;
    let answer: Message | undefined;

    try {
        const response = await send(question);
        if (response.status === 419) return problem(t('advisor.expired'));
        if (!response.ok || !response.body || !response.headers.get('Content-Type')?.includes('ndjson')) {
            const data = await response.json().catch(() => null);
            // 429: maslahatchining chegarasi o'z xabari bilan keladi, brauzer tezligi chegarasi esa inglizcha.
            const isOurs = response.status === 429 && !response.headers.has('Retry-After');
            return problem(isOurs && data?.message ? data.message : t(response.status === 429 ? 'advisor.slow' : 'advisor.failed'));
        }

        let isFinished = false;
        for await (const event of events(response.body)) {
            if (!isSame()) return;
            if (event.type === 'text') {
                if (!answer) {
                    chat.messages.push({ from: 'advisor', text: '' });
                    answer = chat.messages[chat.messages.length - 1];
                }
                answer.text += event.text;
            } else if (event.type === 'done') {
                isFinished = true;
                if (answer) Object.assign(answer, { html: event.html, sources: event.sources });
            } else {
                isFinished = true;
                problem(event.message);
            }
        }
        if (!isFinished) problem(t('advisor.failed'));
    } catch {
        problem(t('advisor.failed'));
    } finally {
        chat.isBusy = false;
    }
}
