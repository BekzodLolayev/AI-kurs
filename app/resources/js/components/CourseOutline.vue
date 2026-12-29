<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import { duration, t } from '@/lang';
import type { OutlineModule } from '@/types';

defineProps<{ modules: OutlineModule[]; /** Ochiq turgan sahifa. */ current?: string; compact?: boolean }>();

const steps = (module: OutlineModule) => [
    ...module.lessons.map((lesson) => ({ ...lesson, isQuiz: false, key: `d${lesson.id}` })),
    ...module.quizzes.map((quiz) => ({ ...quiz, isQuiz: true, isPreview: false, minutes: 0, key: `t${quiz.id}` })),
];
</script>

<template>
    <ol :class="!compact && 'space-y-4'">
        <li v-for="(module, i) in modules" :key="module.id" :class="compact ? 'border-t border-chiziq py-4 first:border-0 first:pt-0 last:pb-0' : 'quti p-5 sm:p-6'">
            <div class="flex items-baseline justify-between gap-6">
                <h3 class="font-sans font-bold" :class="!compact && 'text-lg'">{{ i + 1 }}. {{ module.title }}</h3>
                <span v-if="!compact" class="shrink-0 text-sm text-siyoh-2">{{ duration(module.minutes) }}</span>
            </div>
            <ul class="mt-2">
                <li v-for="step in steps(module)" :key="step.key" class="flex items-baseline gap-3">
                    <svg viewBox="0 0 16 16" class="size-4 shrink-0 translate-y-0.5 text-pista" aria-hidden="true">
                        <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5" :fill="step.isDone ? 'currentColor' : 'none'" />
                        <path v-if="step.isDone" d="m4.8 8.2 2.2 2.2 4.2-4.6" fill="none" stroke="var(--karta)" stroke-width="1.75" />
                    </svg>
                    <span class="flex-1 py-1.5">
                        <component
                            :is="step.url ? Link : 'span'"
                            :href="step.url ?? undefined"
                            :aria-current="step.url && step.url === current ? 'page' : undefined"
                            :class="[step.url ? 'underline-offset-4 hover:underline' : 'text-siyoh-2', step.url && step.url === current && 'font-semibold text-nil']"
                        >
                            <template v-if="step.isQuiz">{{ t('outline.quiz') }}: </template>{{ step.title }}
                        </component>
                        <span v-if="step.isDone" class="sr-only">({{ t('outline.done') }})</span>
                        <span v-else-if="!step.url" class="sr-only">({{ t('outline.locked') }})</span>
                        <span v-if="step.isPreview && !compact" class="ml-2 inline-block rounded-full bg-pista-och px-2.5 py-0.5 text-sm text-pista">
                            {{ t('course.preview') }}
                        </span>
                    </span>
                    <Icon v-if="!step.url && !step.isDone" name="lock" class="size-4 translate-y-0.5 text-siyoh-2" />
                    <span v-if="step.minutes && !compact" class="shrink-0 text-sm text-siyoh-2">{{ duration(step.minutes) }}</span>
                </li>
            </ul>
        </li>
    </ol>
</template>
