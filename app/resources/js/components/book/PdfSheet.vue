<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef } from 'vue';
import BookPage from '@/components/book/BookPage.vue';
import { openPdf, renderer, type Doc, type Renderer } from '@/components/book/pdf';
import Icon from '@/components/Icon.vue';
import { t } from '@/lang';

/** PDF hujjat oynasi: tepada nomi va "Yuklab olish", pastda betlar birin-ketin aylantiriladi. */
const props = defineProps<{ src: string; title: string }>();
const emit = defineEmits<{ close: []; book: [] }>();

/** Shuncha betgacha har betning o'z shakli o'lchanadi, kattaroq kitobda hammasi birinchi betdek deb olinadi. */
const MEASURED = 40;

const box = useTemplateRef('box');
const state = ref<'loading' | 'ready' | 'error'>('loading');
const doc = shallowRef<Doc | null>(null);
const r = shallowRef<Renderer | null>(null);
const ratios = ref<number[]>([]);
const bytes = ref(0);
const width = ref(0);
let alive = true;
let sizes: ResizeObserver | undefined;

const size = computed(() => (bytes.value < 1024 * 1024 ? `${Math.max(1, Math.round(bytes.value / 1024))} KB` : `${Math.round((bytes.value / 1024 / 1024) * 10) / 10} MB`));
const facts = computed(() => ['PDF', bytes.value && size.value, ratios.value.length && t('book.pages', { n: ratios.value.length })].filter(Boolean).join(' · '));

async function load() {
    try {
        const opened = await openPdf(props.src);
        if (!alive) return void opened.loadingTask.destroy();
        doc.value = opened;
        r.value = renderer(opened);
        const ratioOf = async (n: number) => {
            const { width: w, height: h } = (await r.value!.page(n)).getViewport({ scale: 1 });
            return w / h;
        };
        const first = await ratioOf(1);
        const all = Array.from({ length: opened.numPages }, (_, i) => i + 1);
        const measured = await Promise.all(all.map((n) => (n > 1 && all.length <= MEASURED ? ratioOf(n) : first)));
        const about = await opened.getMetadata().catch(() => null);
        if (!alive) return;
        bytes.value = (about as { contentLength?: number } | null)?.contentLength ?? 0;
        ratios.value = measured;
        state.value = 'ready';
    } catch {
        if (alive) state.value = 'error';
    }
}

function goTo(n: number) {
    box.value?.querySelector(`[data-bet="${n}"]`)?.scrollIntoView({ block: 'start' });
}

onMounted(() => {
    sizes = new ResizeObserver(([entry]) => (width.value = Math.floor(entry.contentRect.width)));
    sizes.observe(box.value!);
    box.value!.focus({ preventScroll: true });
    void load();
});
onBeforeUnmount(() => {
    alive = false;
    sizes?.disconnect();
    r.value?.destroy();
});
</script>

<template>
    <div class="flex h-full flex-col overflow-hidden rounded-3xl border border-chiziq bg-karta shadow-[0_40px_90px_-30px_rgb(0_0_0/0.7)]">
        <header class="flex items-center gap-3 border-b border-chiziq px-3 py-3 sm:gap-4 sm:px-6">
            <span class="hidden size-12 shrink-0 items-center justify-center rounded-xl bg-anor-och text-anor sm:flex"><Icon name="file" class="size-6" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="line-clamp-2 font-sans text-base leading-snug font-semibold wrap-break-word sm:text-lg">{{ title }}</h2>
                <p class="text-sm text-siyoh-2">{{ facts }}</p>
            </div>
            <button type="button" class="flex size-11 shrink-0 items-center justify-center rounded-full hover:bg-sirt" :aria-label="t('book.mode_book')" :title="t('book.mode_book')" @click="emit('book')">
                <Icon name="book" class="size-5" />
            </button>
            <a :href="src" download class="btn shrink-0 px-3 py-3 sm:px-5" :aria-label="t('book.download')">
                <Icon name="download" class="size-5" /><span class="max-sm:hidden">{{ t('book.download') }}</span>
            </a>
            <button type="button" class="flex size-11 shrink-0 items-center justify-center rounded-full hover:bg-sirt" :aria-label="t('book.close')" :title="t('book.close')" @click="emit('close')">
                <Icon name="close" class="size-6" />
            </button>
        </header>
        <div ref="box" tabindex="0" role="region" :aria-label="title" class="min-h-0 flex-1 overflow-y-auto overscroll-contain bg-sirt p-3 -outline-offset-3 sm:p-7">
            <div v-if="state === 'loading'" role="status">
                <span class="sr-only">{{ t('book.loading') }}</span>
                <div class="book-skel aspect-[0.707] w-full rounded-lg" aria-hidden="true" />
            </div>
            <div v-else-if="state === 'error'" class="mx-auto max-w-md py-16 text-center" role="alert">
                <Icon name="file" class="mx-auto mb-3 size-10 text-siyoh-2" />
                <p class="font-semibold">{{ t('book.error') }}</p>
            </div>
            <div v-else-if="r && doc && width" class="space-y-4 sm:space-y-6">
                <BookPage
                    v-for="(ratio, i) in ratios"
                    :key="i"
                    :data-bet="i + 1"
                    :r="r"
                    :doc="doc"
                    :n="i + 1"
                    :width="width"
                    :height="Math.round(width / ratio)"
                    lazy
                    interactive
                    :alt="t('book.page_n', { n: i + 1 })"
                    class="rounded-lg shadow-[0_10px_30px_-16px_rgb(0_0_0/0.5)]"
                    @goto="goTo"
                />
            </div>
        </div>
    </div>
</template>
