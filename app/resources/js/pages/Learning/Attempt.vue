<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { t } from '@/lang';

const props = defineProps<{
    course: { slug: string; title: string };
    title: string;
    attempt: { id: number; secondsLeft: number | null; answers: Record<string, number[]> };
    questions: { id: number; text: string; isMultiple: boolean; answers: { id: number; text: string }[] }[];
}>();

const url = `/urinish/${props.attempt.id}`;
const chosen = reactive<Record<number, number[]>>(
    Object.fromEntries(props.questions.map((question) => [question.id, [...(props.attempt.answers[question.id] ?? [])]])),
);
const answered = computed(() => props.questions.filter((question) => chosen[question.id].length).length);
const missing = computed(() => props.questions.length - answered.value);

const endsAt = props.attempt.secondsLeft === null ? null : Date.now() + props.attempt.secondsLeft * 1000;
const left = ref(props.attempt.secondsLeft);
const clock = computed(() => `${Math.floor((left.value ?? 0) / 60)}:${String((left.value ?? 0) % 60).padStart(2, '0')}`);
const asking = ref(false);
const sending = ref(false);
const unsaved = ref(false);
const confirmText = ref<HTMLElement>();
let ticker: ReturnType<typeof setInterval> | undefined;
let saver: ReturnType<typeof setTimeout> | undefined;

function pick(question: { id: number; isMultiple: boolean }, answer: number) {
    const now = chosen[question.id];
    if (!question.isMultiple) chosen[question.id] = [answer];
    else chosen[question.id] = now.includes(answer) ? now.filter((id) => id !== answer) : [...now, answer];
}

async function save() {
    const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '';
    try {
        const response = await fetch(url, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token) },
            body: JSON.stringify({ answers: chosen }),
        });
        unsaved.value = !response.ok;
        // 409: urinish boshqa oynada topshirilgan yoki vaqti tugagan.
        if (response.status === 409) router.visit(url);
    } catch {
        unsaved.value = true;
    }
    if (unsaved.value && !sending.value) saver = setTimeout(save, 5000);
}

watch(chosen, () => {
    clearTimeout(saver);
    saver = setTimeout(save, 400);
});

function submit() {
    if (sending.value) return;
    clearTimeout(saver);
    router.post(url, { answers: chosen }, {
        replace: true,
        onStart: () => (sending.value = true),
        onFinish: () => (sending.value = false),
    });
}

async function ask() {
    if (!missing.value) return submit();
    asking.value = true;
    await nextTick();
    confirmText.value?.focus();
}

function tick() {
    left.value = Math.max(0, Math.ceil((endsAt! - Date.now()) / 1000));
    // Aloqa uzilgan bo'lsa, har soniyada qayta urinadi.
    if (left.value === 0) submit();
}

onMounted(() => {
    if (endsAt) ticker = setInterval(tick, 1000);
});
onBeforeUnmount(() => {
    clearInterval(ticker);
    clearTimeout(saver);
});
</script>

<template>
    <Head :title="title" />
    <div class="mx-auto max-w-3xl px-5 pt-6 sm:px-8 lg:pt-10">
        <p class="font-medium text-siyoh-2">{{ course.title }}</p>
        <h1 class="mt-2 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ title }}</h1>

        <div class="sticky top-2 z-10 mt-6 rounded-2xl border border-chiziq bg-karta px-5 py-3 shadow-[0_18px_40px_-20px_var(--nur-1)]">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6">
                <p>{{ t('test.answered', { n: answered, total: questions.length }) }}</p>
                <p v-if="left !== null" role="timer" :class="left < 60 && 'text-anor'">
                    {{ t('test.left') }} <strong class="font-display text-lg tabular-nums">{{ clock }}</strong>
                </p>
            </div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-sirt" aria-hidden="true">
                <div class="h-full rounded-full bg-linear-to-r from-nur-1 to-nur-2 transition-[width]" :style="{ width: `${(answered / questions.length) * 100}%` }" />
            </div>
            <p role="alert" class="font-medium text-anor">
                <template v-if="unsaved">{{ t('test.unsaved') }}</template>
                <template v-else-if="left !== null && left < 60">{{ t('test.minute') }}</template>
            </p>
        </div>

        <form class="mt-6 space-y-5" @submit.prevent="ask">
            <fieldset v-for="(question, i) in questions" :key="question.id" class="quti min-w-0 p-5 sm:p-7">
                <legend class="float-left mb-4 w-full">
                    <span class="text-sm text-siyoh-2">{{ t('test.question', { n: i + 1 }) }}</span>
                    <span class="mt-1 block text-xl leading-snug font-bold whitespace-pre-line">{{ question.text }}</span>
                    <span v-if="question.isMultiple" class="mt-1 block text-siyoh-2">{{ t('test.multiple') }}</span>
                </legend>
                <div class="clear-both space-y-2.5">
                    <label
                        v-for="answer in question.answers"
                        :key="answer.id"
                        class="flex cursor-pointer items-baseline gap-3 rounded-xl border border-chiziq bg-karta px-4 py-3 transition-colors hover:border-nur-1 has-checked:border-nur-1 has-checked:bg-nil-och has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-nil"
                    >
                        <input
                            :type="question.isMultiple ? 'checkbox' : 'radio'"
                            :name="`savol-${question.id}`"
                            :checked="chosen[question.id].includes(answer.id)"
                            class="size-4.5 shrink-0 translate-y-0.5 accent-nil"
                            @change="pick(question, answer.id)"
                        />
                        <span class="min-w-0 wrap-break-word">{{ answer.text }}</span>
                    </label>
                </div>
            </fieldset>

            <div class="pt-3">
                <template v-if="asking && missing">
                    <p ref="confirmText" tabindex="-1" class="text-lg font-medium outline-none">{{ t('test.unanswered', { n: missing }) }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-3">
                        <button type="button" class="btn" :disabled="sending" @click="submit">{{ t('test.submit_anyway') }}</button>
                        <button type="button" class="btn-2" @click="asking = false">{{ t('test.back') }}</button>
                    </div>
                </template>
                <button v-else class="btn" :disabled="sending">{{ t('test.submit') }}</button>
            </div>
        </form>
    </div>
</template>
