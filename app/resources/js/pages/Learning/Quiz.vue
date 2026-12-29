<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import FactList from '@/components/FactList.vue';
import Icon, { type IconName } from '@/components/Icon.vue';
import LearningShell from '@/components/LearningShell.vue';
import { duration, t } from '@/lang';
import type { CourseProgress, NextStep } from '@/types';

const props = defineProps<{
    course: CourseProgress;
    quiz: { id: number; title: string; questions: number; passPercent: number; maxAttempts: number; minutes: number | null };
    attempts: { id: number; score: number; finishedAt: string }[];
    best: number | null;
    isPassed: boolean;
    attemptsLeft: number;
    openAttempt: number | null;
    review: {
        score: number;
        isPassed: boolean;
        isRevealed: boolean;
        questions: {
            id: number;
            text: string;
            isRight: boolean;
            answers: { id: number; text: string; isChosen: boolean; isCorrect?: boolean }[];
        }[];
    } | null;
    next: NextStep | null;
    answerKey: { id: number; text: string; answers: { id: number; text: string; isCorrect: boolean }[] }[] | null;
}>();

const here = () => `${location.origin}/kurslar/${props.course.slug}/testlar/${props.quiz.id}`;
const facts = computed<[IconName, string, string][]>(() => [
    ['layers', t('test.questions'), String(props.quiz.questions)],
    ['level', t('test.pass'), `${props.quiz.passPercent}%`],
    ['clock', t('test.time'), props.quiz.minutes ? duration(props.quiz.minutes) : t('test.no_limit')],
    ['route', t('test.attempts'), t('test.of', { n: props.attemptsLeft, total: props.quiz.maxAttempts })],
]);
</script>

<template>
    <LearningShell :course="course" :title="quiz.title" :current="here()">
        <section
            v-if="review"
            class="mt-7 rounded-2xl border p-6 sm:p-8"
            :class="review.isPassed ? 'border-pista/40 bg-pista-och' : 'border-anor/40 bg-anor-och'"
        >
            <h2 class="text-2xl font-bold">{{ t(review.isPassed ? 'test.passed' : 'test.failed') }}</h2>
            <p class="mt-2 text-lg">{{ t('test.score', { n: review.score }) }}</p>
            <p v-if="attempts.length > 1 && best !== null">{{ t('test.best', { n: best }) }}</p>
            <template v-if="course.isCompleted">
                <p class="mt-4">{{ t('cert.ready') }}</p>
                <Link :href="`/kurslar/${course.slug}/sertifikat`" class="btn mt-4"><Icon name="award" class="size-5" /> {{ t('cert.open') }}</Link>
            </template>
        </section>

        <FactList :facts="facts" class="mt-8 grid gap-5 sm:grid-cols-2" />

        <div v-if="course.isLearning" class="mt-8">
            <p v-if="quiz.minutes && (openAttempt || attemptsLeft)" class="mb-5">{{ t('test.time_note') }}</p>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
                <Link v-if="openAttempt" :href="`/urinish/${openAttempt}`" class="btn">{{ t('test.resume') }}</Link>
                <template v-else>
                    <Link v-if="isPassed && next" :href="next.url" class="btn">{{ t('lesson.next', { title: next.title }) }}</Link>
                    <Link v-else-if="isPassed && !course.isCompleted" :href="`/kurslar/${course.slug}/davom`" class="btn">{{ t('learning.continue') }}</Link>
                    <Link
                        v-if="attemptsLeft"
                        :href="`/kurslar/${course.slug}/testlar/${quiz.id}/boshlash`"
                        method="post"
                        as="button"
                        :class="isPassed ? 'btn-2' : 'btn'"
                    >
                        {{ t(attempts.length ? 'test.retry' : 'test.start') }}
                    </Link>
                    <p v-else-if="!isPassed">{{ t('test.none') }}</p>
                    <Link v-if="!isPassed && next" :href="next.url" class="btn-2">
                        {{ t('lesson.next', { title: next.title }) }}
                    </Link>
                </template>
            </div>
        </div>

        <section v-if="answerKey?.length" class="mt-12">
            <h2 class="text-xl font-bold">{{ t('test.key') }}</h2>
            <ol class="mt-4 space-y-4">
                <li v-for="(question, i) in answerKey" :key="question.id" class="rounded-2xl border border-chiziq bg-karta p-4 sm:p-5">
                    <h3 class="font-sans text-lg font-semibold whitespace-pre-line">{{ i + 1 }}. {{ question.text }}</h3>
                    <ul class="mt-2 space-y-1">
                        <li v-for="answer in question.answers" :key="answer.id" class="rounded-xl px-3 py-1.5" :class="answer.isCorrect && 'bg-pista-och'">
                            {{ answer.text }}
                            <span v-if="answer.isCorrect" class="text-sm">({{ t('test.correct') }})</span>
                        </li>
                    </ul>
                </li>
            </ol>
        </section>

        <section v-if="attempts.length > 1" class="mt-12">
            <h2 class="text-xl font-bold">{{ t('test.history') }}</h2>
            <ol class="mt-3 max-w-md">
                <li v-for="(attempt, i) in attempts" :key="attempt.id" class="flex justify-between gap-4 border-t border-chiziq py-2.5">
                    <span>{{ t('test.attempt', { n: i + 1 }) }}</span>
                    <span class="text-siyoh-2">{{ attempt.finishedAt }}</span>
                    <span class="font-medium">{{ attempt.score }}%</span>
                </li>
            </ol>
        </section>

        <section v-if="review && !openAttempt" class="mt-12">
            <h2 class="text-xl font-bold">{{ t('test.review') }}</h2>
            <p v-if="!review.isRevealed" class="mt-2">{{ t('test.hidden') }}</p>
            <ol class="mt-4 space-y-4">
                <li v-for="(question, i) in review.questions" :key="question.id" class="rounded-2xl border border-chiziq bg-karta p-4 sm:p-5">
                    <p class="text-sm font-medium" :class="question.isRight ? 'text-pista' : 'text-anor'">
                        {{ t(question.isRight ? 'test.right' : 'test.wrong') }}
                    </p>
                    <h3 class="mt-1 font-sans text-lg font-semibold whitespace-pre-line">{{ i + 1 }}. {{ question.text }}</h3>
                    <ul class="mt-2 space-y-1">
                        <li
                            v-for="answer in question.answers"
                            :key="answer.id"
                            class="rounded-xl px-3 py-1.5"
                            :class="[answer.isCorrect && 'bg-pista-och', answer.isChosen && 'font-medium']"
                        >
                            {{ answer.text }}
                            <span v-if="answer.isChosen" class="text-sm font-normal">({{ t('test.yours') }})</span>
                            <span v-if="answer.isCorrect" class="text-sm font-normal">({{ t('test.correct') }})</span>
                        </li>
                    </ul>
                </li>
            </ol>
        </section>
    </LearningShell>
</template>
