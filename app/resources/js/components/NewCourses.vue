<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import CourseCard from '@/components/CourseCard.vue';
import GlowPanel from '@/components/GlowPanel.vue';
import Icon from '@/components/Icon.vue';
import SectionHead from '@/components/SectionHead.vue';
import { t } from '@/lang';
import type { CourseCard as Course } from '@/types';

defineProps<{ courses: Course[] }>();
</script>

<template>
    <GlowPanel aria-labelledby="new-courses">
        <div class="px-4 py-6 sm:p-8">
            <svg viewBox="0 0 600 160" preserveAspectRatio="none" class="absolute top-0 right-0 -z-10 h-32 w-1/2" aria-hidden="true">
                <defs>
                    <linearGradient id="yangi-tolqin" x1="0" x2="1">
                        <stop stop-color="#1746e0" stop-opacity="0" />
                        <stop offset="1" stop-color="#1f5bff" stop-opacity=".6" />
                    </linearGradient>
                </defs>
                <path d="M0 110C180 120 250 90 320 0H600V70C470 40 380 130 0 110Z" fill="url(#yangi-tolqin)" />
            </svg>
            <SectionHead id="new-courses" :title="t('home.new')" icon="cap">
                <Link href="/kurslar" class="btn-2">{{ t('course.all') }} <Icon name="arrow" class="size-5" /></Link>
            </SectionHead>
            <div class="mt-7 grid gap-5 lg:grid-cols-3">
                <CourseCard v-for="course in courses" :key="course.slug" :course="course" is-featured />
            </div>
        </div>
    </GlowPanel>
</template>
