<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import GlowPanel from '@/components/GlowPanel.vue';
import QuizNet from '@/components/QuizNet.vue';
import { t } from '@/lang';

const questions = [
    { text: t('quiz.q1'), note: t('quiz.a1'), truth: false },
    { text: t('quiz.q2'), note: t('quiz.a2'), truth: true },
    { text: t('quiz.q3'), note: t('quiz.a3'), truth: false },
];

const step = ref(0);
const correct = ref(0);
const answer = ref<boolean | null>(null);
const heading = ref<HTMLElement>();

const question = computed(() => questions[step.value]);
const isRight = computed(() => answer.value === question.value?.truth);
// Har bir javob tarmoqning bitta ustunini yoqadi.
const lit = computed(() => step.value + (answer.value === null ? 0 : 1));

// Sarlavhaning oxirgi so'zi rangli.
const title = t('quiz.title').split(' ');
const lastWord = title.pop();

function choose(value: boolean) {
    answer.value = value;
    if (value === question.value.truth) correct.value++;
}

async function go(to: number) {
    if (to === 0) correct.value = 0;
    step.value = to;
    answer.value = null;
    await nextTick();
    heading.value?.focus();
}
</script>

<template>
    <GlowPanel
        class="sinov"
        :class="{ topdi: answer !== null && isRight, adashdi: answer !== null && !isRight }"
        aria-labelledby="self-check"
    >
        <div class="grid items-center gap-x-8 gap-y-8 px-5 pt-7 pb-10 sm:px-10 sm:py-12 lg:min-h-123 lg:grid-cols-[1.15fr_1fr]">
            <div class="nuqtalar top-6 right-6 max-lg:hidden" aria-hidden="true" />
            <div class="nuqtalar bottom-16 left-[52%] max-lg:hidden" style="animation-delay: -2s" aria-hidden="true" />
            <div class="absolute inset-x-0 bottom-0 -z-10 h-36 mask-[linear-gradient(90deg,transparent_10%,#000_60%)] sm:h-44" aria-hidden="true">
                <svg v-for="n in 2" :key="n" viewBox="0 0 2400 180" preserveAspectRatio="none" class="tolqin" :class="n === 2 && 'tolqin-2'" fill="none">
                    <defs>
                        <linearGradient :id="`tolqin-${n}`" x1="0" x2="0" y1="0" y2="1">
                            <stop :stop-color="n === 1 ? '#1746e0' : '#5b35ff'" stop-opacity=".55" />
                            <stop offset="1" :stop-color="n === 1 ? '#0a2bb0' : '#3d1fd0'" stop-opacity=".12" />
                        </linearGradient>
                    </defs>
                    <path d="M0 90C200 10 400 10 600 90S1000 170 1200 90S1600 10 1800 90S2200 170 2400 90V180H0Z" :fill="`url(#tolqin-${n})`" />
                    <path d="M0 90C200 10 400 10 600 90S1000 170 1200 90S1600 10 1800 90S2200 170 2400 90" stroke="#3d7bff" stroke-width="1.5" vector-effect="non-scaling-stroke" opacity=".7" />
                </svg>
            </div>

            <div>
                <div class="flex gap-4 sm:gap-6">
                    <div class="miya relative flex size-14 shrink-0 items-center justify-center rounded-2xl sm:size-24" aria-hidden="true">
                        <svg viewBox="0 0 96 96" class="orbita absolute inset-0" fill="#35c8ff">
                            <circle cx="48" cy="7" r="2" />
                            <circle cx="84" cy="28" r="1.5" />
                            <circle cx="86" cy="66" r="2" />
                            <circle cx="48" cy="89" r="1.5" />
                            <circle cx="11" cy="68" r="2" />
                            <circle cx="13" cy="27" r="1.5" />
                        </svg>
                        <!-- Belgi: Lucide "brain", ISC litsenziyasi. -->
                        <svg viewBox="0 0 24 24" class="size-9 sm:size-15" fill="none" stroke="#35d6ff" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 5a3 3 0 1 0-5.997.125 4 4 0 0 0-2.526 5.77 4 4 0 0 0 .556 6.588A4 4 0 1 0 12 18Z" />
                            <path d="M12 5a3 3 0 1 1 5.997.125 4 4 0 0 1 2.526 5.77 4 4 0 0 1-.556 6.588A4 4 0 1 1 12 18Z" />
                            <path d="M15 13a4.5 4.5 0 0 1-3-4 4.5 4.5 0 0 1-3 4M17.599 6.5a3 3 0 0 0 .399-1.375M6.003 5.125A3 3 0 0 0 6.401 6.5M3.477 10.896a4 4 0 0 1 .585-.396M19.938 10.5a4 4 0 0 1 .585.396M6 18a4 4 0 0 1-1.967-.516M19.967 17.484A4 4 0 0 1 18 18" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 id="self-check" class="font-sans text-2xl font-bold sm:text-4xl">
                            {{ title.join(' ') }} <span class="bg-linear-to-r from-[#35e0ff] to-[#4d9bff] bg-clip-text text-transparent">{{ lastWord }}</span>
                        </h2>
                        <p
                            :key="step"
                            ref="heading"
                            tabindex="-1"
                            class="kirish mt-3 text-lg leading-snug text-[#b4c8ff] outline-none sm:min-h-20 sm:text-xl"
                        >
                            {{ question ? question.text : t('quiz.result', { n: correct, total: questions.length }) }}
                        </p>
                    </div>
                </div>

                <template v-if="question">
                    <div v-if="answer === null" :key="step" class="kirish mt-6 grid grid-cols-2 gap-3 sm:gap-6">
                        <button v-for="value in [true, false]" :key="String(value)" type="button" class="javob" :class="value ? 'javob-ha' : 'javob-yoq'" @click="choose(value)">
                            <svg viewBox="0 0 24 24" class="size-6 shrink-0" aria-hidden="true">
                                <circle cx="12" cy="12" r="12" fill="#fff" fill-opacity=".92" />
                                <path :d="value ? 'm7 12.4 3.4 3.4L17 9' : 'm8.2 8.2 7.6 7.6M15.8 8.2l-7.6 7.6'" fill="none" stroke="var(--javob)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            {{ t(value ? 'quiz.yes' : 'quiz.no') }}
                        </button>
                    </div>
                    <div aria-live="polite">
                        <div v-if="answer !== null" class="kirish mt-6">
                            <p class="leading-relaxed">
                                <strong :class="isRight ? 'text-[#5df0ae]' : 'text-[#ff9db3]'">{{ t(isRight ? 'quiz.right' : 'quiz.wrong') }}</strong>
                                {{ question.note }}
                            </p>
                            <button type="button" class="javob javob-keyingi mt-5" @click="go(step + 1)">
                                {{ t(step + 1 < questions.length ? 'quiz.next' : 'quiz.finish') }}
                            </button>
                        </div>
                    </div>
                    <p class="mt-6 inline-flex items-center gap-2.5 rounded-full border border-[#2a4a9c] bg-[#0f2560] py-2 pr-5 pl-2.5 text-sm text-[#c3d3ff]">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="#7fd4ff" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <path d="M12 11v6M12 7v.01" />
                        </svg>
                        {{ t('quiz.progress', { n: step + 1, total: questions.length }) }}
                    </p>
                </template>

                <div v-else class="kirish mt-5">
                    <p class="leading-relaxed">{{ t('quiz.result.text') }}</p>
                    <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3">
                        <Link href="/kurslar?yonalish=suniy-intellekt" class="javob javob-keyingi">{{ t('home.cta') }}</Link>
                        <button type="button" class="py-2 font-medium underline underline-offset-4" @click="go(0)">{{ t('quiz.again') }}</button>
                    </div>
                </div>
            </div>
            <QuizNet :lit="lit" class="mx-auto w-full max-w-xl" />
        </div>
    </GlowPanel>
</template>

<style scoped>
.sinov {
    --signal-rangi: #a9f3ff;
}
.topdi {
    --signal-rangi: #4dffae;
}
.adashdi {
    --signal-rangi: #ff7f9c;
}
.nuqtalar {
    position: absolute;
    z-index: -1;
    width: 9rem;
    height: 6rem;
    background: radial-gradient(circle, #3d7bff 1.5px, transparent 2px) 0 0 / 1.125rem 1.125rem;
    opacity: 0.5;
    animation: miltillash 4s ease-in-out infinite alternate;
}
.tolqin {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 200%;
    height: 100%;
    animation: suzish 18s linear infinite;
}
.tolqin-2 {
    height: 70%;
    opacity: 0.8;
    animation-duration: 27s;
    animation-direction: reverse;
}
.miya {
    border: 1px solid #2a56c4;
    background: linear-gradient(145deg, #123a9c, #071a5c);
    box-shadow:
        inset 0 0 22px #1f6bff66,
        0 0 26px #1f6bff55;
}
.orbita {
    animation: aylanish 16s linear infinite;
}

.javob {
    position: relative;
    display: inline-flex;
    min-height: 3.75rem;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    overflow: hidden;
    border: 1.5px solid var(--chet);
    border-radius: 0.875rem;
    padding: 0.75rem 1rem;
    background: linear-gradient(120deg, var(--javob), var(--javob-2));
    box-shadow: 0 0 26px -4px var(--javob);
    font-size: 1.125rem;
    font-weight: 600;
    transition:
        translate 0.2s,
        box-shadow 0.2s;
}
.javob:hover {
    translate: 0 -2px;
    box-shadow: 0 6px 38px -2px var(--chet);
}
.javob:active {
    translate: 0 1px;
}
/* Tugma ustidan o'tadigan yaltirash. */
.javob::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(105deg, transparent 40%, #ffffff40 50%, transparent 60%);
    translate: -100% 0;
    animation: yaltirash 5s ease-in-out infinite;
}
.javob-yoq::after {
    animation-delay: 0.5s;
}
.javob-ha {
    --javob: #08794c;
    --javob-2: #04593a;
    --chet: #35e594;
}
.javob-yoq {
    --javob: #bd1c43;
    --javob-2: #86104a;
    --chet: #ff5d7e;
}
.javob-keyingi {
    --javob: #2450e6;
    --javob-2: #4a2fd0;
    --chet: #6f9bff;
    padding-inline: 1.75rem;
}

.kirish {
    animation: chiqish 0.45s ease-out both;
}

/* To'xtatilganda hamma doimiy harakat o'chadi, bir martalik chiqish qoladi. */
.tinch :is(.nuqtalar, .tolqin, .orbita),
.tinch .javob::after,
.tinch :deep(:is(.signal, .nur)) {
    animation: none;
}
@media (prefers-reduced-motion: reduce) {
    :is(.nuqtalar, .tolqin, .orbita),
    .javob::after,
    .sinov :deep(:is(.signal, .nur)) {
        animation: none;
    }
}

@keyframes aylanish {
    to {
        rotate: 360deg;
    }
}
@keyframes miltillash {
    from {
        opacity: 0.2;
    }
    to {
        opacity: 0.7;
    }
}
@keyframes suzish {
    to {
        translate: -50% 0;
    }
}
@keyframes yaltirash {
    0%,
    70% {
        translate: -100% 0;
    }
    100% {
        translate: 100% 0;
    }
}
@keyframes chiqish {
    from {
        opacity: 0;
        translate: 0 10px;
    }
}
</style>
