<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BookShelf from '@/components/book/BookShelf.vue';
import JoinCourse from '@/components/JoinCourse.vue';
import Icon from '@/components/Icon.vue';
import LearningShell from '@/components/LearningShell.vue';
import LessonText from '@/components/LessonText.vue';
import { duration, t } from '@/lang';
import type { CourseProgress, NextStep } from '@/types';

const props = defineProps<{
    course: CourseProgress;
    lesson: {
        id: number;
        title: string;
        minutes: number;
        videoId: string | null;
        html: string;
        files: { id: number; title: string; type: string; url: string; readUrl: string | null; videoUrl: string | null }[];
        isDone: boolean;
    };
    next: NextStep | null;
    /** Shu darsdan keyingi, hali yopiq test. */
    quiz: { title: string; left: { id: number; title: string; url: string | null }[] } | null;
}>();

const page = usePage();
const busy = ref(false);
// Video dars boshida turadi, PDF fayllar kitobdek o'qiladi, qolganlari yuklab olinadi.
const videos = computed(() => props.lesson.files.filter((f) => f.videoUrl));
const books = computed(() => props.lesson.files.filter((f) => f.readUrl).map((f) => ({ id: f.id, title: f.title, url: f.readUrl })));
const downloads = computed(() => props.lesson.files.filter((f) => !f.readUrl && !f.videoUrl));
const here = () => `${location.origin}/kurslar/${props.course.slug}/darslar/${props.lesson.id}`;

function finish() {
    router.post(`${here()}/tugatish`, {}, {
        preserveScroll: true,
        onStart: () => (busy.value = true),
        onFinish: () => (busy.value = false),
    });
}
</script>

<template>
    <LearningShell :course="course" :title="lesson.title" :current="here()">
        <p v-if="lesson.minutes" class="mt-2 text-siyoh-2">{{ duration(lesson.minutes) }}</p>

        <iframe
            v-if="lesson.videoId"
            :key="lesson.videoId"
            :src="`https://www.youtube-nocookie.com/embed/${lesson.videoId}?rel=0`"
            :title="lesson.title"
            class="mt-6 aspect-video w-full rounded-2xl border border-chiziq bg-tun"
            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"
            referrerpolicy="strict-origin-when-cross-origin"
            allowfullscreen
        />

        <!-- #t: birinchi kadr ko'pincha qora, muqova sifatida keyingisi ko'rinadi. -->
        <figure v-for="video in videos" :key="video.id" class="mt-6">
            <video
                :src="`${video.videoUrl}#t=0.5`"
                :aria-label="video.title"
                class="aspect-video w-full rounded-2xl border border-chiziq bg-tun"
                controls
                playsinline
                preload="metadata"
            />
            <figcaption v-if="videos.length > 1" class="mt-2 text-siyoh-2">{{ video.title }}</figcaption>
        </figure>

        <LessonText v-if="lesson.html" :key="lesson.id" :html="lesson.html" class="mt-8 max-w-2xl" />
        <p v-if="!lesson.html && !lesson.videoId && !lesson.files.length" class="mt-8 text-lg">{{ t('lesson.empty') }}</p>

        <section v-if="books.length || downloads.length" class="mt-10">
            <h2 class="text-xl font-bold">{{ t('lesson.files') }}</h2>
            <BookShelf v-if="books.length" :key="lesson.id" :books="books" prefix="fayl" class="mt-6" />
            <ul v-if="downloads.length" class="mt-6 grid gap-3 sm:grid-cols-2">
                <li v-for="file in downloads" :key="file.id">
                    <a :href="file.url" class="flex h-full items-center gap-3 rounded-2xl border border-chiziq bg-karta p-3 font-medium transition-colors hover:border-nur-1">
                        <span class="belgi flex size-10 shrink-0 items-center justify-center rounded-xl text-nur-2"><Icon name="file" class="size-5" /></span>
                        <span class="min-w-0 wrap-break-word">{{ file.title }} ({{ file.type }})</span>
                    </a>
                </li>
            </ul>
        </section>

        <div class="mt-12 flex flex-wrap items-center gap-x-6 gap-y-4 border-t border-chiziq pt-8">
            <template v-if="course.isLearning">
                <button v-if="!lesson.isDone" type="button" class="btn" :disabled="busy" @click="finish">{{ t('lesson.finish') }}</button>
                <p v-else role="status" class="font-medium text-pista">{{ t('lesson.finished') }}</p>
            </template>
            <template v-else-if="!course.isManagerView">
                <p class="w-full">{{ t('lesson.guest') }}</p>
                <JoinCourse v-if="!page.props.isStaff" :slug="course.slug" />
            </template>
            <Link v-if="next" :href="next.url" :class="lesson.isDone ? 'btn' : 'btn-2'">
                {{ t(next.isQuiz ? 'lesson.to_quiz' : 'lesson.next', { title: next.title }) }}
            </Link>
            <Link v-if="course.isCompleted && !next" :href="`/kurslar/${course.slug}/sertifikat`" class="btn">
                <Icon name="award" class="size-5" /> {{ t('cert.open') }}
            </Link>
            <div v-if="quiz" class="flex w-full items-start gap-3 text-siyoh-2">
                <Icon name="lock" class="mt-0.5 size-5" />
                <p v-if="!quiz.left.length">{{ t('lesson.quiz_after', { title: quiz.title }) }}</p>
                <div v-else>
                    <p>{{ t('lesson.quiz_left', { title: quiz.title }) }}</p>
                    <ul class="mt-2 space-y-1">
                        <li v-for="step in quiz.left" :key="step.id">
                            <Link v-if="step.url" :href="step.url" class="font-medium text-nil underline underline-offset-4">{{ step.title }}</Link>
                            <template v-else>{{ step.title }}</template>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </LearningShell>
</template>
