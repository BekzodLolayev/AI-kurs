<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import CourseOutline from '@/components/CourseOutline.vue';
import CourseCover from '@/components/CourseCover.vue';
import Icon from '@/components/Icon.vue';
import { t } from '@/lang';
import type { CourseProgress } from '@/types';

const props = defineProps<{ course: CourseProgress; title: string; current: string }>();
const total = computed(() => props.course.modules.reduce((sum, module) => sum + module.lessons.length, 0));
</script>

<template>
    <Head :title="title" />
    <p v-if="course.isManagerView" class="bg-tun px-5 py-3 text-center text-white">{{ t('learning.manager') }}</p>
    <div class="mx-auto grid max-w-6xl gap-8 px-5 pt-6 sm:px-8 lg:grid-cols-[19rem_minmax(0,1fr)] lg:pt-10">
        <article class="quti min-w-0 self-start p-5 sm:p-8 lg:order-2">
            <Link :href="`/kurslar/${course.slug}`" class="inline-flex items-center gap-2 py-1 font-medium text-nil underline-offset-4 hover:underline">
                <Icon name="arrow" class="size-5 rotate-180" />
                {{ course.title }}
            </Link>
            <h1 class="mt-2 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ title }}</h1>
            <slot />
        </article>
        <aside :aria-label="t('outline.title')" class="quti self-start p-5">
            <div v-if="course.isLearning" class="group mb-6">
                <CourseCover :color="course.color" :image="course.cover" />
                <div class="mt-3" aria-live="polite">
                    <p class="font-display text-lg font-bold">
                        {{ course.isCompleted ? t('learning.completed') : t('learning.percent', { n: course.percent }) }}
                    </p>
                    <Link v-if="course.isCompleted" :href="`/kurslar/${course.slug}/sertifikat`" class="my-1 inline-flex items-center gap-2 font-medium text-nil underline underline-offset-4">
                        <Icon name="award" class="size-5" /> {{ t('cert.title') }}
                    </Link>
                    <p class="text-sm text-siyoh-2">{{ t('learning.lessons', { n: course.lessonsDone, total }) }}</p>
                </div>
            </div>
            <CourseOutline :modules="course.modules" :current="current" compact />
        </aside>
    </div>
</template>
