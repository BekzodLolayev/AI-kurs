<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import PdfBook from '@/components/book/PdfBook.vue';
import PdfSheet from '@/components/book/PdfSheet.vue';
import type { ReadableBook } from '@/components/book/BookShelf.vue';
import { isMoving } from '@/theme';

const emit = defineEmits<{ ready: [] }>();

/**
 * PDF oynasi: javondagi joyidan kattalashib ochiladi va yopilganda o'sha joyiga qaytadi.
 * Hujjat ko'rinishida ochiladi, xohlagan odam uni kitobdek varaqlashga o'tkazadi.
 */
const DURATION = 520;
const book = ref<ReadableBook | null>(null);
const isOpen = ref(false);
const isFlip = ref(false);
const panel = useTemplateRef('panel');
const reader = useTemplateRef('reader');
let origin: HTMLElement | null = null;
let timer: ReturnType<typeof setTimeout> | undefined;

function atOrigin(): string {
    const from = origin?.getBoundingClientRect();
    const to = panel.value?.getBoundingClientRect();
    if (!from?.width || !to?.width) return 'translateY(24px) scale(0.92)';
    const x = from.left + from.width / 2 - (to.left + to.width / 2);
    const y = from.top + from.height / 2 - (to.top + to.height / 2);
    return `translate(${x}px, ${y}px) scale(${Math.max(0.08, Math.min(from.width / to.width, from.height / to.height))})`;
}

/** Orqadagi sahifa aylanmaydi. */
function lock(on: boolean) {
    const html = document.documentElement;
    const bar = innerWidth - html.clientWidth;
    html.style.overflow = on ? 'hidden' : '';
    html.style.paddingRight = on && bar > 0 ? `${bar}px` : '';
}

async function show(next: ReadableBook, from: HTMLElement | null) {
    if (book.value) return;
    clearTimeout(timer);
    origin = from;
    book.value = next;
    // Ulashilgan havolada bet raqami bor, uni varaqlanadigan kitob ochadi.
    isFlip.value = location.hash.startsWith(`#${next.anchor}-`);
    lock(true);
    document.addEventListener('keydown', onKey, true);
    await nextTick();
    const el = panel.value;
    if (!el) return;
    if (isMoving.value) {
        el.style.transition = 'none';
        el.style.opacity = '0.4';
        el.style.transform = atOrigin();
        el.getBoundingClientRect();
        el.style.transition = `transform ${DURATION}ms cubic-bezier(.2,.75,.2,1), opacity ${DURATION * 0.6}ms ease`;
        el.style.transform = 'none';
        el.style.opacity = '1';
    }
    isOpen.value = true;
    if (isFlip.value) el.focus({ preventScroll: true });
}

async function openFlip() {
    isFlip.value = true;
    await nextTick();
    panel.value?.focus({ preventScroll: true });
}

function close() {
    if (!isOpen.value) return;
    isOpen.value = false;
    document.removeEventListener('keydown', onKey, true);
    const done = () => {
        book.value = null;
        lock(false);
        origin?.focus({ preventScroll: true });
    };
    const el = panel.value;
    if (!el || !isMoving.value) return done();
    el.style.transition = `transform ${DURATION}ms cubic-bezier(.45,0,.25,1), opacity ${DURATION}ms ease-in`;
    el.style.transform = atOrigin();
    el.style.opacity = '0';
    timer = setTimeout(done, DURATION);
}

function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape') {
        // To'liq ekrandan brauzerning o'zi chiqaradi.
        if (document.fullscreenElement) return;
        e.stopPropagation();
        if (!reader.value?.back()) close();
        return;
    }
    if (e.key !== 'Tab' || !panel.value) return;
    const items = [...panel.value.querySelectorAll<HTMLElement>('a[href],button:not([disabled]),input')].filter((x) => x.offsetParent);
    const [first, last] = [items[0], items.at(-1)];
    const now = document.activeElement;
    if (e.shiftKey ? now === first || now === panel.value : now === last) {
        e.preventDefault();
        (e.shiftKey ? last : first)?.focus();
    }
}

onMounted(() => emit('ready'));
onBeforeUnmount(() => {
    clearTimeout(timer);
    document.removeEventListener('keydown', onKey, true);
    if (book.value) lock(false);
});
defineExpose({ show });
</script>

<template>
    <Teleport to="body">
        <div v-if="book" class="book-modal text-siyoh" :class="{ dark: isFlip, 'is-open': isOpen, 'is-still': !isMoving }" @mousedown.self="close">
            <div ref="panel" class="book-modal-panel" :class="!isFlip && 'is-sheet'" role="dialog" aria-modal="true" :aria-label="book.title" tabindex="-1" @mousedown.self="close">
                <PdfSheet v-if="!isFlip" :key="book.url" :src="book.url" :title="book.title" @close="close" @book="openFlip" />
                <PdfBook v-else ref="reader" :key="book.url" :src="book.url" :title="book.title" :anchor="book.anchor" @close="close" />
            </div>
        </div>
    </Teleport>
</template>

<style>
@layer components {
    .book-modal {
        position: fixed;
        inset: 0;
        z-index: 80;
        display: grid;
        grid-template: minmax(0, 1fr) / minmax(0, 1fr);
        place-items: center;
        padding: clamp(0.25rem, 2vw, 1.5rem);
        transition:
            background-color 0.45s ease,
            backdrop-filter 0.45s ease;
        overscroll-behavior: contain;
    }
    .book-modal.is-open {
        background: rgb(4 10 36 / 0.78);
        backdrop-filter: blur(8px);
    }
    .book-modal-panel {
        position: relative;
        width: min(1280px, 100%);
        max-height: 100%;
        overflow: auto;
        scrollbar-width: none;
        padding: clamp(0.5rem, 2vw, 1.75rem) clamp(0.25rem, 2vw, 1.75rem) 1rem;
        outline: none;
    }
    .book-modal-panel.is-sheet {
        width: min(1180px, 100%);
        height: 100%;
        overflow: visible;
        padding: 0;
    }
    .book-modal.is-still *,
    .book-modal.is-still {
        transition: none !important;
        animation: none !important;
    }
}
</style>
