<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import CourseCover from '@/components/CourseCover.vue';
import GroupFacts from '@/components/GroupFacts.vue';
import Icon from '@/components/Icon.vue';
import SectionHead from '@/components/SectionHead.vue';
import { t } from '@/lang';
import type { Color, Group } from '@/types';

defineProps<{
    courses: {
        slug: string;
        title: string;
        color: Color;
        cover: string | null;
        lessonsDone: number;
        lessonsTotal: number;
        percent: number;
        quizScore: number | null;
        completedAt: string | null;
        group: Group | null;
        isAvailable: boolean;
    }[];
}>();
</script>

<template>
    <Head :title="t('nav.learning')" />
    <div class="mx-auto max-w-6xl px-5 pt-8 sm:px-8 lg:pt-14">
        <SectionHead as="h1" :title="t('nav.learning')" icon="book" />

        <div v-if="!courses.length" class="quti mt-8 p-6 sm:p-10">
            <h2 class="text-2xl font-bold">{{ t('learning.empty') }}</h2>
            <p class="mt-3 max-w-xl text-lg leading-relaxed">{{ t('learning.empty.text') }}</p>
            <Link href="/kurslar" class="btn mt-7">{{ t('home.cta') }}</Link>
        </div>

        <ul v-else class="mt-8 space-y-5">
            <li v-for="course in courses" :key="course.slug" class="quti group flex flex-col gap-6 p-4 sm:p-5 md:flex-row md:items-center">
                <CourseCover :color="course.color" :image="course.cover" class="shrink-0 md:w-64" />
                <div class="min-w-0 flex-1">
                    <h2 class="font-sans text-2xl leading-snug font-bold">{{ course.title }}</h2>
                    <p class="mt-2 text-lg font-medium">
                        {{ course.completedAt ? t('learning.completed') : t('learning.percent', { n: course.percent }) }}
                    </p>
                    <div class="mt-2 h-2 max-w-md overflow-hidden rounded-full bg-sirt" aria-hidden="true">
                        <div class="h-full rounded-full bg-linear-to-r from-nur-1 to-nur-2" :style="{ width: `${course.percent}%` }" />
                    </div>
                    <p class="mt-2 text-siyoh-2">{{ t('learning.lessons', { n: course.lessonsDone, total: course.lessonsTotal }) }}</p>
                    <p v-if="course.quizScore !== null" class="text-siyoh-2">{{ t('learning.score', { n: course.quizScore }) }}</p>
                    <p v-if="course.completedAt" class="text-siyoh-2">{{ t('learning.completed_at', { date: course.completedAt }) }}</p>
                    <GroupFacts v-if="course.group" :group="course.group" class="mt-4" />
                </div>
                <p v-if="!course.isAvailable" class="max-w-64">{{ t('learning.unavailable') }}</p>
                <Link v-if="course.isAvailable && course.completedAt" :href="`/kurslar/${course.slug}/sertifikat`" class="btn shrink-0" :aria-label="`${t('cert.title')}: ${course.title}`">
                    <Icon name="award" class="size-5" /> {{ t('cert.title') }}
                </Link>
                <Link
                    v-if="course.isAvailable"
                    :href="course.completedAt ? `/kurslar/${course.slug}` : `/kurslar/${course.slug}/davom`"
                    class="shrink-0"
                    :class="course.completedAt ? 'btn-2' : 'btn'"
                    :aria-label="`${t(course.completedAt ? 'learning.open' : 'learning.continue')}: ${course.title}`"
                >
                    {{ t(course.completedAt ? 'learning.open' : 'learning.continue') }} <Icon name="arrow" class="size-5" />
                </Link>
            </li>
        </ul>
    </div>
</template>
