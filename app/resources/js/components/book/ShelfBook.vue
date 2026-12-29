<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import { coverOf, type Cover } from '@/components/book/pdf';
import Icon from '@/components/Icon.vue';

/** 3D kitob: muqovasi PDF'ning birinchi beti, qalinligi betlar soniga qarab. */
const props = defineProps<{ title: string; src: string | null }>();
defineEmits<{ pick: [] }>();

const el = useTemplateRef<HTMLElement>('el');
const cover = ref<Cover | null>(null);
let observer: IntersectionObserver | null = null;

onMounted(() => {
    const src = props.src;
    if (!src) return;
    observer = new IntersectionObserver(
        (entries) => {
            if (!entries.some((e) => e.isIntersecting)) return;
            observer?.disconnect();
            coverOf(src)
                .then((c) => (cover.value = c))
                .catch(() => {});
        },
        { rootMargin: '300px' },
    );
    observer.observe(el.value!);
});
onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <component
        :is="src ? 'button' : 'div'"
        ref="el"
        :type="src ? 'button' : undefined"
        class="shelf-book group block w-full text-left"
        @click="src && $emit('pick')"
    >
        <span
            class="shelf-3d"
            :style="{
                '--t': `${Math.round(Math.min(30, 10 + (cover?.pages ?? 60) * 0.1))}px`,
                '--c': cover?.color ?? '#12307f',
                aspectRatio: cover ? Math.min(1.2, Math.max(0.6, cover.ratio)) : 0.707,
            }"
            aria-hidden="true"
        >
            <span class="shelf-face shelf-front">
                <img v-if="cover" :src="cover.url" alt="" class="size-full object-cover" draggable="false" />
                <span v-else class="flex size-full flex-col justify-between bg-linear-to-br from-[#1b4fd0] to-[#24157a] p-4 text-white">
                    <span class="line-clamp-5 text-sm leading-snug font-semibold wrap-break-word">{{ title }}</span>
                    <Icon :name="src ? 'book' : 'lock'" class="size-7 self-end" />
                </span>
            </span>
            <span class="shelf-face shelf-back" />
            <span class="shelf-face shelf-pages" />
        </span>
        <span class="mt-6 block font-semibold wrap-break-word" :class="src && 'group-hover:text-nur-2'">{{ title }}</span>
    </component>
</template>

<style>
@layer components {
    .shelf-3d {
        position: relative;
        display: block;
        width: 82%;
        margin-left: 6%;
        transform-style: preserve-3d;
        transform: perspective(900px) rotateY(-24deg) rotateX(4deg);
        transition: transform 0.45s cubic-bezier(0.3, 0.1, 0.2, 1);
    }
    button.shelf-book:is(:hover, :focus-visible) .shelf-3d {
        transform: perspective(900px) rotateY(-8deg) rotateX(2deg) translateY(-8px);
    }
    .shelf-face {
        position: absolute;
        display: block;
    }
    .shelf-front {
        inset: 0;
        overflow: hidden;
        border-radius: 2px 5px 5px 2px;
        background: var(--c);
        transform: translateZ(calc(var(--t) / 2));
    }
    .shelf-front::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, rgb(0 0 0 / 0.28), transparent 5%, rgb(255 255 255 / 0.14) 7%, transparent 14%);
    }
    .shelf-back {
        inset: 0;
        border-radius: 5px 2px 2px 5px;
        background: color-mix(in srgb, var(--c) 70%, black);
        box-shadow: 0 0 46px -4px color-mix(in srgb, var(--nur-1) 70%, transparent);
        transform: translateZ(calc(var(--t) / -2));
    }
    .shelf-pages {
        top: 3px;
        bottom: 3px;
        right: calc(var(--t) / -2 + 2px);
        width: var(--t);
        background: repeating-linear-gradient(90deg, #ddd6c8 0 1px, #faf7f0 1px 3px);
        transform: rotateY(90deg);
    }
}
</style>
