<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Icon, { categoryIcon } from '@/components/Icon.vue';
import NeuralField from '@/components/NeuralField.vue';
import NeuralNet from '@/components/NeuralNet.vue';
import NewCourses from '@/components/NewCourses.vue';
import SectionHead from '@/components/SectionHead.vue';
import SelfCheck from '@/components/SelfCheck.vue';
import { ink, tint } from '@/colors';
import { t } from '@/lang';
import type { Category, CourseCard as Course } from '@/types';

defineProps<{ courses: Course[]; categories: Category[] }>();

const title = t('home.title').split(' ');
// "net": kartadagi kichik tarmoq. Tanlov, ketma-ket darslar va bitta natijaga yig'ilish.
const steps = [
    { title: t('home.step1'), text: t('home.step1.text'), net: [3] },
    { title: t('home.step2'), text: t('home.step2.text'), net: [2, 3, 2] },
    { title: t('home.step3'), text: t('home.step3.text'), net: [4, 2] },
];
</script>

<template>
    <Head><meta name="description" :content="t('home.lead')" /></Head>

    <div class="relative isolate overflow-hidden">
        <NeuralField class="-z-10 [mask-image:linear-gradient(to_bottom,rgb(0_0_0/.12)_45%,black_72%)] lg:[mask-image:linear-gradient(to_right,rgb(0_0_0/.12)_25%,black_62%)]" />
        <div class="mx-auto flex max-w-6xl flex-col items-start px-5 pt-14 pb-72 sm:px-8 lg:min-h-[min(44rem,82dvh)] lg:justify-center lg:py-24">
            <h1 class="max-w-2xl text-4xl leading-[1.1] font-bold sm:text-5xl lg:text-6xl">
                {{ title.slice(0, -1).join(' ') }} <span class="nurli-matn">{{ title.at(-1) }}</span>
            </h1>
            <p class="mt-6 max-w-lg text-lg leading-relaxed">{{ t('home.lead') }}</p>
            <Link href="/kurslar" class="btn mt-8 px-8 py-4 text-lg">{{ t('home.cta') }} <Icon name="arrow" class="size-5" /></Link>
        </div>
    </div>

    <div v-if="courses.length" class="mx-auto max-w-6xl px-5 pt-20 sm:px-8"><NewCourses :courses="courses" /></div>

    <div class="mx-auto max-w-6xl px-5 pt-24 sm:px-8"><SelfCheck /></div>

    <section v-if="categories.length" class="mx-auto max-w-6xl px-5 pt-24 sm:px-8">
        <SectionHead :title="t('home.categories')" icon="layers" />
        <ul class="mt-8 grid gap-5 sm:grid-cols-2">
            <li v-for="c in categories" :key="c.slug" class="min-w-0">
                <Link
                    :href="`/kurslar?yonalish=${c.slug}`"
                    class="quti group flex items-center gap-3 p-4 sm:gap-4 sm:p-5 transition-[border-color,box-shadow] hover:border-nur-1 hover:shadow-[0_18px_44px_-18px_var(--nur-1)]"
                >
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl sm:size-14" :class="[tint[c.color], ink[c.color]]">
                        <Icon :name="categoryIcon(c.slug)" class="size-7" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-lg leading-snug font-bold wrap-break-word sm:text-xl">{{ c.name }}</span>
                        <span class="text-siyoh-2">{{ t('home.count', { n: c.count }) }}</span>
                    </span>
                    <Icon name="arrow" class="size-6 text-nil transition-[translate] group-hover:translate-x-1" />
                </Link>
            </li>
        </ul>
    </section>

    <section class="mx-auto max-w-6xl px-5 pt-24 sm:px-8">
        <SectionHead :title="t('home.how')" icon="route" />
        <ol class="mt-8 grid gap-5 md:grid-cols-3">
            <li v-for="(step, i) in steps" :key="i" class="quti kotariladi group p-6">
                <div class="flex items-center justify-between">
                    <span class="nurli-matn font-display text-5xl font-bold">{{ i + 1 }}</span>
                    <NeuralNet :modules="step.net" class="h-18 text-nil" />
                </div>
                <h3 class="mt-3 font-sans text-xl font-bold">{{ step.title }}</h3>
                <p class="mt-2 leading-relaxed text-siyoh-2">{{ step.text }}</p>
            </li>
        </ol>
    </section>
</template>
