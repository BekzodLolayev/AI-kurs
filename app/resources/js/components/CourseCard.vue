<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import CourseCover from '@/components/CourseCover.vue';
import Icon, { categoryIcon, type IconName } from '@/components/Icon.vue';
import { duration, t } from '@/lang';
import type { CourseCard } from '@/types';

const props = defineProps<{
    course: CourseCard;
    /** Bosh sahifadagi karta: planshetda yotiq turadi. */
    isFeatured?: boolean;
}>();
const facts = computed<[IconName, string][]>(() => [
    ['level', t(`level.${props.course.level}`)],
    ['book', t('course.lessons', { n: props.course.moduleLessons.reduce((a, b) => a + b, 0) })],
    ['clock', duration(props.course.minutes)],
]);
</script>

<template>
    <article class="karta quti kotariladi group relative flex flex-col" :class="isFeatured && 'sm:flex-row lg:flex-col'">
        <CourseCover
            :color="course.category.color"
            :image="course.cover"
            :class="isFeatured && 'sm:max-lg:w-2/5 sm:max-lg:shrink-0'"
        >
            <p class="yonalish absolute top-3 left-3 z-10 flex items-center gap-2 rounded-full py-1.5 pr-3.5 pl-2.5 text-sm font-semibold">
                <Icon :name="categoryIcon(course.category.slug)" class="size-5" />
                {{ course.category.name }}
            </p>
        </CourseCover>
        <div class="flex flex-1 flex-col items-start p-5">
            <h3 class="font-sans text-xl leading-snug font-bold">
                <Link :href="`/kurslar/${course.slug}`" class="outline-none after:absolute after:inset-0 after:rounded-2xl">{{ course.title }}</Link>
            </h3>
            <p class="mt-2 leading-relaxed text-siyoh-2">{{ course.summary }}</p>
            <ul class="mt-4 mb-5 flex flex-wrap gap-x-4 gap-y-2 text-sm">
                <li v-for="[icon, text] in facts" :key="icon" class="flex items-center gap-1.5">
                    <Icon :name="icon" class="size-4 text-nil" />
                    {{ text }}
                </li>
            </ul>
            <!-- Butun karta bitta havola, shuning uchun bu faqat ko'rinish. -->
            <span class="btn mt-auto" aria-hidden="true">
                {{ t('course.start') }}
                <Icon name="arrow" class="size-5 transition-[translate] group-hover:translate-x-1" />
            </span>
        </div>
    </article>
</template>

<style scoped>
/* Havola butun kartani qoplaydi, fokus halqasi ham karta atrofida. */
.karta a:focus-visible::after {
    outline: 3px solid var(--nur-2);
    outline-offset: 3px;
}
.yonalish {
    border: 1px solid #ffffffb0;
    background: color-mix(in srgb, var(--och) 80%, transparent);
}
</style>
