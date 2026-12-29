<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BookShelf from '@/components/book/BookShelf.vue';
import CourseOutline from '@/components/CourseOutline.vue';
import CourseCover from '@/components/CourseCover.vue';
import FactList from '@/components/FactList.vue';
import GlowPanel from '@/components/GlowPanel.vue';
import GroupFacts from '@/components/GroupFacts.vue';
import Icon, { categoryIcon, type IconName } from '@/components/Icon.vue';
import JoinCourse from '@/components/JoinCourse.vue';
import NeuralField from '@/components/NeuralField.vue';
import { ink, tint } from '@/colors';
import { duration, languages, t } from '@/lang';
import type { CourseDetail, Group } from '@/types';

const props = defineProps<{
    course: CourseDetail;
    books: { id: number; title: string; url: string | null }[];
    isPreview: boolean;
    learning: { percent: number; isCompleted: boolean; hasNext: boolean; group: Group | null } | null;
}>();
const page = usePage();

const facts = computed<[IconName, string, string][]>(() => [
    ['level', t('course.level'), t(`level.${props.course.level}`)],
    [
        'book',
        t('course.size'),
        `${t('course.modules', { n: props.course.modules.length })}, ${t('course.lessons', { n: props.course.moduleLessons.reduce((a, b) => a + b, 0) })}`,
    ],
    ['clock', t('course.duration'), duration(props.course.minutes)],
    ['user', t('course.teacher'), props.course.teacher],
    [
        'globe',
        t('course.language'),
        languages
            .filter(({ code }) => props.course.languages.includes(code))
            .map(({ name }) => name)
            .join(', '),
    ],
]);
</script>

<template>
    <Head :title="course.title"><meta name="description" :content="course.summary" /></Head>

    <p v-if="isPreview" role="status" class="bg-tun px-5 py-3 text-center text-white">{{ t('course.unpublished') }}</p>

    <div class="mx-auto max-w-6xl px-5 pt-6 sm:px-8 lg:pt-10">
        <GlowPanel :aria-label="course.title">
            <NeuralField class="-z-10 opacity-40" />
            <div class="grid items-center gap-10 px-5 pt-8 pb-20 sm:px-10 md:grid-cols-[1.3fr_1fr] lg:py-16">
                <div>
                    <Link
                        :href="`/kurslar?yonalish=${course.category.slug}`"
                        class="inline-flex items-center gap-2 rounded-full border border-current/40 py-1.5 pr-4 pl-3 text-sm font-semibold hover:border-current"
                        :class="[tint[course.category.color], ink[course.category.color]]"
                    >
                        <Icon :name="categoryIcon(course.category.slug)" class="size-5" />
                        {{ course.category.name }}
                    </Link>
                    <h1 class="mt-5 text-3xl leading-tight font-bold sm:text-5xl">{{ course.title }}</h1>
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-siyoh-2">{{ course.summary }}</p>
                    <div class="mt-7">
                        <template v-if="learning">
                            <p class="font-medium">
                                {{ learning.isCompleted ? t('learning.completed') : t('learning.percent', { n: learning.percent }) }}
                            </p>
                            <Link v-if="learning.isCompleted" :href="`/kurslar/${course.slug}/sertifikat`" class="btn mt-4 mr-4">
                                <Icon name="award" class="size-5" /> {{ t('cert.open') }}
                            </Link>
                            <Link v-if="learning.hasNext" :href="`/kurslar/${course.slug}/davom`" class="mt-4" :class="learning.isCompleted ? 'btn-2' : 'btn'">
                                {{ t('learning.continue') }} <Icon name="arrow" class="size-5" />
                            </Link>
                        </template>
                        <p v-else-if="page.props.isStaff" class="max-w-xl">{{ t('learning.staff') }}</p>
                        <JoinCourse v-else-if="!isPreview" :slug="course.slug" />
                    </div>
                </div>
                <div class="w-full">
                    <CourseCover :color="course.category.color" :image="course.cover" />
                </div>
            </div>
        </GlowPanel>
    </div>

    <section v-if="learning?.group" class="mx-auto max-w-6xl px-5 pt-6 sm:px-8" :aria-label="t('group.name')">
        <GroupFacts :group="learning.group" class="quti p-5 sm:p-6" />
    </section>

    <div class="mx-auto grid max-w-6xl gap-x-8 gap-y-10 px-5 pt-10 sm:px-8 lg:grid-cols-[1fr_19rem]">
        <FactList :facts="facts" class="quti grid gap-5 self-start p-6 sm:max-lg:grid-cols-2 lg:order-2" />

        <div class="min-w-0">
            <section class="quti p-6 sm:p-8">
                <h2 class="text-2xl font-bold">{{ t('course.about') }}</h2>
                <p class="mt-4 max-w-2xl text-lg leading-relaxed whitespace-pre-line">{{ course.description }}</p>
            </section>

            <section v-if="books.length" class="quti mt-10 p-6 sm:p-8">
                <h2 class="text-2xl font-bold">{{ t('book.title') }}</h2>
                <BookShelf :books="books" prefix="kitob" class="mt-8" />
            </section>

            <h2 class="mt-12 text-2xl font-bold">{{ t('course.program') }}</h2>
            <CourseOutline :modules="course.modules" class="mt-5" />
        </div>
    </div>
</template>
