<script setup lang="ts">
import BookPage from '@/components/book/BookPage.vue';
import { BACK, type Doc, type Renderer } from '@/components/book/pdf';

/** Varaqning bir tomoni: kitob beti, bo'sh varaq yoki orqa muqova. Orqa muqova old muqovaning xiralashtirilgan ranglaridan yasaladi. */
defineOptions({ inheritAttrs: false });
defineProps<{ r: Renderer; doc: Doc; n: number | null; width: number; height: number }>();
</script>

<template>
    <div v-if="n === BACK" class="book-back relative overflow-hidden" :style="{ width: `${width}px`, height: `${height}px` }" aria-hidden="true">
        <BookPage :r="r" :doc="doc" :n="1" :width="width" :height="height" />
    </div>
    <BookPage v-else-if="n && n > 0" v-bind="$attrs" :r="r" :doc="doc" :n="n" :width="width" :height="height" />
    <div v-else class="bg-[#fbf9f4]" :style="{ width: `${width}px`, height: `${height}px` }" aria-hidden="true" />
</template>
