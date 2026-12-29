import workerUrl from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?url';
import type { PDFDocumentProxy, PDFPageProxy } from 'pdfjs-dist/legacy/build/pdf.mjs';

/** Haqiqiy betlardan tashqari tomonlar: orqa muqova va bo'sh varaq. */
export const BACK = -1;
export const BLANK = -2;

export type Doc = PDFDocumentProxy;
export type Renderer = ReturnType<typeof renderer>;
export interface Section {
    title: string;
    page: number;
    depth: number;
}

type Lib = typeof import('pdfjs-dist/legacy/build/pdf.mjs');
let lib: Promise<Lib> | null = null;

/** pdf.js katta, shuning uchun faqat kitob bor sahifada yuklanadi. */
export function pdfjs(): Promise<Lib> {
    lib ??= import('pdfjs-dist/legacy/build/pdf.mjs').then((m) => {
        m.GlobalWorkerOptions.workerSrc = workerUrl;
        return m;
    });
    return lib;
}

export async function openPdf(src: string, onProgress?: (part: number) => void): Promise<Doc> {
    const m = await pdfjs();
    // Bu fayllarni build paytida vite.config.js nusxalaydi.
    const base = `/vendor/pdfjs/${m.version}/`;
    const task = m.getDocument({
        url: src,
        cMapUrl: `${base}cmaps/`,
        standardFontDataUrl: `${base}standard_fonts/`,
        wasmUrl: `${base}wasm/`,
        iccUrl: `${base}iccs/`,
        // Kitob butunlay emas, faqat ochilgan betlar yuklanadi.
        disableAutoFetch: true,
        disableStream: true,
        rangeChunkSize: 262144,
    });
    if (onProgress) {
        task.onProgress = ({ loaded, total }: { loaded: number; total: number }) => total && onProgress(Math.min(1, loaded / total));
    }
    return task.promise;
}

async function paint(page: PDFPageProxy, width: number, quality: number): Promise<string> {
    const viewport = page.getViewport({ scale: width / page.getViewport({ scale: 1 }).width });
    const canvas = document.createElement('canvas');
    canvas.width = Math.ceil(viewport.width);
    canvas.height = Math.ceil(viewport.height);
    await page.render({ canvas, viewport, background: '#fff' }).promise;
    const blob = await new Promise<Blob | null>((done) => canvas.toBlob(done, 'image/webp', quality));
    canvas.width = canvas.height = 0;
    if (!blob) throw new Error('Bet rasmi chiqmadi');
    return URL.createObjectURL(blob);
}

/**
 * Bet rasmlari keshi. Kenglik 160 px qadam bilan yaxlitlanadi. Katta betlardan oxirgi 30 tasi,
 * kichiklaridan 400 tasi saqlanadi. Keshdan chiqqan rasmni BookPage qayta so'raydi.
 */
export function renderer(doc: Doc) {
    const big = new Map<string, string>();
    const small = new Map<string, string>();
    const pending = new Map<string, Promise<string>>();
    const pages = new Map<number, Promise<PDFPageProxy>>();

    const page = (n: number) => {
        if (!pages.has(n)) pages.set(n, doc.getPage(n));
        return pages.get(n)!;
    };
    const round = (width: number) => Math.min(3200, Math.max(160, Math.ceil(width / 160) * 160));
    const cacheOf = (width: number) => (round(width) <= 320 ? small : big);

    /** Tayyor rasm darhol qaytadi, bet almashganda oq lahza bo'lmasligi uchun. */
    const peek = (n: number, width: number) => cacheOf(width).get(`${n}@${round(width)}`) ?? null;

    const image = (n: number, width: number): Promise<string> => {
        const key = `${n}@${round(width)}`;
        const cache = cacheOf(width);
        const ready = cache.get(key);
        if (ready) {
            cache.delete(key);
            cache.set(key, ready);
            return Promise.resolve(ready);
        }
        const running = pending.get(key);
        if (running) return running;

        const job = page(n)
            .then((p) => paint(p, round(width), 0.9))
            .then((url) => {
                cache.set(key, url);
                while (cache.size > (cache === small ? 400 : 30)) {
                    const [oldest, old] = cache.entries().next().value!;
                    cache.delete(oldest);
                    URL.revokeObjectURL(old);
                }
                return url;
            })
            .finally(() => pending.delete(key));
        pending.set(key, job);
        return job;
    };

    const destroy = () => {
        for (const cache of [big, small]) {
            for (const url of cache.values()) URL.revokeObjectURL(url);
            cache.clear();
        }
        void doc.loadingTask.destroy();
    };

    return { page, image, peek, destroy };
}

/** PDF ichidagi mundarija. */
export async function outline(doc: Doc): Promise<Section[]> {
    type Items = Awaited<ReturnType<Doc['getOutline']>>;
    const out: Section[] = [];
    const walk = async (items: Items, depth: number) => {
        for (const item of items ?? []) {
            const page = await destPage(doc, item.dest);
            if (page) out.push({ title: item.title, page, depth });
            if (depth < 2) await walk(item.items as Items, depth + 1);
        }
    };
    await walk(await doc.getOutline().catch(() => null as unknown as Items), 0);
    return out;
}

export async function destPage(doc: Doc, dest: string | unknown[] | null): Promise<number | null> {
    try {
        const target = typeof dest === 'string' ? await doc.getDestination(dest) : dest;
        const ref = target?.[0];
        if (typeof ref === 'number') return ref + 1;
        return ref ? (await doc.getPageIndex(ref as Parameters<Doc['getPageIndex']>[0])) + 1 : null;
    } catch {
        return null;
    }
}

/** Qidiruv uchun bet matni, har bet bir marta o'qiladi. */
export function textIndex(doc: Doc) {
    const texts = new Map<number, Promise<string>>();
    return (n: number): Promise<string> => {
        if (!texts.has(n)) {
            const text = doc
                .getPage(n)
                .then((p) => p.getTextContent())
                .then((c) => c.items.map((i) => ('str' in i ? i.str + (i.hasEOL ? '\n' : '') : '')).join(''));
            texts.set(n, text);
        }
        return texts.get(n)!;
    };
}

/** Qidiruvda yozuv farqi hisobga olinmaydi: tutuq belgilari, «sh» va «ş» bir xil. */
export function fold(text: string): string {
    return text
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/sh/g, 's')
        .replace(/ch/g, 'c')
        .replace(/[ʼʻ'’‘`]/g, '')
        .replace(/\s+/g, ' ');
}

export interface Cover {
    url: string;
    pages: number;
    ratio: number;
    color: string;
}
const covers = new Map<string, Promise<Cover>>();

/** Javon uchun muqova: birinchi bet rasmi, betlar soni va umurtqa rangi. */
export function coverOf(src: string): Promise<Cover> {
    if (!covers.has(src)) {
        const job = openPdf(src).then(async (doc) => {
            try {
                const page = await doc.getPage(1);
                const { width, height } = page.getViewport({ scale: 1 });
                const url = await paint(page, 360, 0.88);
                return { url, pages: doc.numPages, ratio: width / height, color: await mainColor(url) };
            } finally {
                void doc.loadingTask.destroy();
            }
        });
        job.catch(() => covers.delete(src));
        covers.set(src, job);
    }
    return covers.get(src)!;
}

/** Rasmning asosiy rangi, to'yingan ranglar ustun. */
async function mainColor(url: string): Promise<string> {
    const img = new Image();
    img.src = url;
    await img.decode();
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 24;
    const ctx = canvas.getContext('2d')!;
    ctx.drawImage(img, 0, 0, 24, 24);
    const d = ctx.getImageData(0, 0, 24, 24).data;
    const sum = [0, 0, 0];
    let total = 0;
    for (let i = 0; i < d.length; i += 4) {
        const rgb = [d[i], d[i + 1], d[i + 2]];
        const weight = 0.15 + (Math.max(...rgb) - Math.min(...rgb)) / 255;
        rgb.forEach((value, c) => (sum[c] += value * weight));
        total += weight;
    }
    return `rgb(${sum.map((value) => Math.round((value / total) * 0.6)).join(' ')})`;
}
