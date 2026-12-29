<script lang="ts">
export interface ReadableBook {
    title: string;
    url: string;
    /** Ulashiladigan havoladagi belgi, masalan "kitob-12". */
    anchor: string;
}
</script>

<script setup lang="ts">
import { defineAsyncComponent, nextTick, useTemplateRef } from 'vue';
import ShelfBook from '@/components/book/ShelfBook.vue';
import { t } from '@/lang';

/** Kitoblar qatori. Bosilgan kitob o'qish oynasida ochiladi, "url" yo'q kitob hali yopiq. */
const props = defineProps<{ books: { id: number; title: string; url: string | null }[]; prefix: string }>();

const BookModal = defineAsyncComponent(() => import('@/components/book/BookModal.vue'));
const modal = useTemplateRef<{ show: (book: ReadableBook, from: HTMLElement | null) => void }>('modal');
const items = useTemplateRef<HTMLElement[]>('items');

function open(index: number) {
    const { id, title, url } = props.books[index];
    if (!url) return;
    modal.value?.show({ title, url, anchor: `${props.prefix}-${id}` }, items.value?.[index]?.querySelector('button') ?? null);
}

/** Ulashilgan havola (#kitob-12-5) kitobni o'zi ochadi. */
async function openShared() {
    const id = Number(location.hash.match(new RegExp(`^#${props.prefix}-(\\d+)-\\d+$`))?.[1]);
    const index = props.books.findIndex((book) => book.id === id);
    if (index < 0) return;
    await nextTick();
    items.value?.[index]?.scrollIntoView({ block: 'center' });
    open(index);
}
</script>

<template>
    <div>
        <ul class="flex flex-wrap gap-x-4 gap-y-8 sm:gap-x-8">
            <li v-for="(book, i) in books" ref="items" :key="book.id" class="w-[calc(50%-0.5rem)] sm:w-44">
                <ShelfBook :title="book.title" :src="book.url" @pick="open(i)" />
            </li>
        </ul>
        <p v-if="books.some((book) => !book.url)" class="mt-6 text-siyoh-2">{{ t('book.locked') }}</p>
        <BookModal v-if="books.some((book) => book.url)" ref="modal" @ready="openShared" />
    </div>
</template>
