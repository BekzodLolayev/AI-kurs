<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';
import { destPage, fold, pdfjs, type Doc, type Renderer } from '@/components/book/pdf';

/** Bitta bet: rasm, ustida belgilanadigan matn va PDF ichidagi havolalar. "lazy" bet ekranga yaqinlashganda chiziladi. */
const props = withDefaults(
    defineProps<{
        r: Renderer;
        doc: Doc;
        n: number;
        width: number;
        height: number;
        interactive?: boolean;
        query?: string;
        lazy?: boolean;
        alt?: string;
        /** 0: ekran zichligi bo'yicha. */
        quality?: number;
    }>(),
    { query: '', alt: '', quality: 0 },
);
const emit = defineEmits<{ goto: [page: number] }>();

interface PageLink {
    style: Record<string, string>;
    href?: string;
    dest?: string | unknown[];
}

const el = useTemplateRef('el');
const text = useTemplateRef('text');
const pixels = () => props.width * (props.quality || Math.min(2, window.devicePixelRatio || 1));
// Rasm tayyor bo'lsa, birinchi kadrdanoq chiqadi.
const src = ref(props.lazy ? null : props.r.peek(props.n, pixels()));
const links = ref<PageLink[]>([]);
let visible = !props.lazy;
let alive = true;
let textFor = '';
let retried = '';
let observer: IntersectionObserver | null = null;

async function draw() {
    if (!visible || !props.width) return;
    const n = props.n;
    const url = props.r.peek(n, pixels()) ?? (await props.r.image(n, pixels()).catch(() => null));
    if (!alive || n !== props.n) return;
    if (url) src.value = url;
    if (props.interactive) void layers();
}

async function layers() {
    const key = `${props.n}@${Math.round(props.width)}`;
    if (!text.value || textFor === key) return mark();
    textFor = key;
    const [m, page] = await Promise.all([pdfjs(), props.r.page(props.n)]);
    const container = text.value;
    if (!alive || !container || textFor !== key) return;

    const scale = props.width / page.getViewport({ scale: 1 }).width;
    const viewport = page.getViewport({ scale });
    container.replaceChildren();
    container.style.setProperty('--total-scale-factor', String(scale));
    await new m.TextLayer({ textContentSource: page.streamTextContent(), container, viewport }).render().catch(() => {});
    mark();

    const found: PageLink[] = [];
    for (const a of await page.getAnnotations({ intent: 'display' }).catch(() => [])) {
        if (a.subtype !== 'Link' || !a.rect || !(a.url || a.dest)) continue;
        const [x1, y1, x2, y2] = viewport.convertToViewportRectangle(a.rect);
        const style = {
            left: `${Math.min(x1, x2)}px`,
            top: `${Math.min(y1, y2)}px`,
            width: `${Math.abs(x2 - x1)}px`,
            height: `${Math.abs(y2 - y1)}px`,
        };
        found.push(a.url ? { style, href: a.url } : { style, dest: a.dest });
    }
    if (alive && textFor === key) links.value = found;
}

/** Topilgan so'z bor qatorlar ajratiladi. */
function mark() {
    const q = fold(props.query.trim());
    for (const span of text.value?.querySelectorAll('span') ?? []) {
        span.classList.toggle('book-hit', q.length > 1 && fold(span.textContent).includes(q));
    }
}

/** Rasm keshdan chiqib ketgan bo'lsa, bir marta qayta chiziladi. */
function retry() {
    const key = `${props.n}@${props.width}`;
    if (retried === key) return;
    retried = key;
    src.value = null;
    void draw();
}

async function follow(dest: string | unknown[]) {
    const page = await destPage(props.doc, dest);
    if (page) emit('goto', page);
}

onMounted(() => {
    if (props.lazy) {
        observer = new IntersectionObserver(
            (entries) => {
                if (visible || !entries.some((e) => e.isIntersecting)) return;
                visible = true;
                void draw();
            },
            { rootMargin: '400px' },
        );
        observer.observe(el.value!);
    }
    void draw();
});
onBeforeUnmount(() => {
    alive = false;
    observer?.disconnect();
});
watch(
    () => [props.n, props.width],
    ([n], [old]) => {
        // O'lcham o'zgarsa eski rasm turaveradi, boshqa betda esa eski bet ko'rinib qolmasin.
        if (n !== old) src.value = props.r.peek(props.n, pixels());
        textFor = '';
        links.value = [];
        void draw();
    },
    { flush: 'post' },
);
watch(
    () => props.interactive,
    (on) => on && layers(),
    { flush: 'post' },
);
watch(() => props.query, mark);
</script>

<template>
    <div ref="el" class="book-page relative overflow-hidden bg-white select-none" :style="{ width: `${width}px`, height: `${height}px` }">
        <img v-if="src" :src="src" :alt="alt" class="absolute inset-0 size-full max-w-none" draggable="false" decoding="sync" @error="retry" />
        <div v-else class="book-skel absolute inset-0" aria-hidden="true" />
        <template v-if="interactive">
            <div ref="text" class="textLayer select-text" />
            <template v-for="(link, i) in links" :key="i">
                <a v-if="link.href" :href="link.href" target="_blank" rel="noopener noreferrer" class="book-link" :style="link.style" :aria-label="link.href" />
                <button v-else type="button" class="book-link" :style="link.style" :aria-label="alt" @click="follow(link.dest!)" />
            </template>
        </template>
    </div>
</template>
