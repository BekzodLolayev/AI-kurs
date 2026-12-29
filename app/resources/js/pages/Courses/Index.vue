<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive, watch } from 'vue';
import CourseCard from '@/components/CourseCard.vue';
import Icon from '@/components/Icon.vue';
import SectionHead from '@/components/SectionHead.vue';
import { t } from '@/lang';
import type { Category, CourseCard as Course, Level } from '@/types';

type Filters = { q: string; yonalish: string; daraja: Level | '' };

const props = defineProps<{
    courses: Course[];
    total: number;
    pages: { current: number; last: number; prev: string | null; next: string | null };
    categories: Category[];
    filters: Filters;
}>();

const form = reactive<Filters>({ ...props.filters });
const levels: Level[] = ['beginner', 'intermediate', 'advanced'];
const active = computed(() => Boolean(form.q || form.yonalish || form.daraja));
let timer: ReturnType<typeof setTimeout> | undefined;

function apply() {
    clearTimeout(timer);
    const query = Object.fromEntries(Object.entries(form).filter(([, value]) => value));
    router.get('/kurslar', query, { preserveState: true, preserveScroll: true, replace: true });
}

function reset() {
    Object.assign(form, { q: '', yonalish: '', daraja: '' });
    apply();
}

watch(() => [form.yonalish, form.daraja], () => {
    if (form.yonalish !== props.filters.yonalish || form.daraja !== props.filters.daraja) apply();
});

function typed() {
    clearTimeout(timer);
    timer = setTimeout(apply, 350);
}

// Menyu yoki brauzerning "orqaga" tugmasi filtrlarni tashqaridan o'zgartirishi mumkin.
watch(() => props.filters, (next) => {
    form.yonalish = next.yonalish;
    form.daraja = next.daraja;
    if (document.activeElement?.id !== 'qidiruv') form.q = next.q;
});

onBeforeUnmount(() => clearTimeout(timer));

const chip =
    'block cursor-pointer rounded-full border border-chiziq bg-karta px-4 py-2 transition-colors hover:border-nur-1 peer-checked:border-transparent peer-checked:bg-asosiy peer-checked:text-white peer-checked:shadow-[0_0_22px_-4px_var(--nur-1)] peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-nil';
</script>

<template>
    <Head :title="t('catalog.title')" />

    <div class="mx-auto max-w-6xl px-5 pt-8 sm:px-8 lg:pt-14">
        <SectionHead as="h1" :title="t('catalog.title')" icon="cap" />

        <form role="search" class="quti mt-8 p-5 sm:p-7" @submit.prevent="apply">
            <label for="qidiruv" class="font-medium">{{ t('catalog.search') }}</label>
            <div class="relative mt-2 max-w-xl">
                <Icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-nil" />
                <input
                    id="qidiruv"
                    v-model="form.q"
                    type="search"
                    maxlength="100"
                    autocomplete="off"
                    class="block w-full rounded-full border-[1.5px] border-maydon bg-karta py-3 pr-5 pl-12 text-lg transition-shadow focus:shadow-[0_0_24px_-6px_var(--nur-1)]"
                    @input="typed"
                />
            </div>

            <div class="mt-7 flex flex-wrap gap-x-12 gap-y-6">
                <fieldset>
                    <legend class="font-medium">{{ t('catalog.category') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <label v-for="c in [{ slug: '', name: t('catalog.any') }, ...categories]" :key="c.slug">
                            <input v-model="form.yonalish" type="radio" name="yonalish" :value="c.slug" class="peer sr-only" />
                            <span :class="chip">{{ c.name }}</span>
                        </label>
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="font-medium">{{ t('catalog.level') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <label v-for="level in ['' as const, ...levels]" :key="level">
                            <input v-model="form.daraja" type="radio" name="daraja" :value="level" class="peer sr-only" />
                            <span :class="chip">{{ level ? t(`level.${level}`) : t('catalog.any') }}</span>
                        </label>
                    </div>
                </fieldset>
            </div>
        </form>

        <div class="mt-8 flex min-h-8 flex-wrap items-baseline gap-x-6 gap-y-2">
            <p role="status">{{ t('catalog.found', { n: total }) }}</p>
            <button v-if="active" type="button" class="font-medium underline underline-offset-4" @click="reset">
                {{ t('catalog.reset') }}
            </button>
        </div>

        <div v-if="courses.length" class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <CourseCard v-for="course in courses" :key="course.slug" :course="course" />
        </div>
        <div v-else class="quti mt-5 px-6 py-10">
            <h2 class="text-2xl font-semibold">{{ t('catalog.empty') }}</h2>
            <p class="mt-2">{{ t('catalog.empty.text') }}</p>
        </div>

        <nav v-if="pages.last > 1" class="mt-14 flex items-center gap-6" :aria-label="t('catalog.pages')">
            <Link v-if="pages.prev" :href="pages.prev" class="btn-2">{{ t('catalog.prev') }}</Link>
            <span>{{ t('catalog.page', { n: pages.current, last: pages.last }) }}</span>
            <Link v-if="pages.next" :href="pages.next" class="btn-2">{{ t('catalog.next') }}</Link>
        </nav>
    </div>
</template>
