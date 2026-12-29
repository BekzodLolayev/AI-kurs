<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Advisor from '@/components/Advisor.vue';
import Avatar from '@/components/Avatar.vue';
import LanguageMenu from '@/components/LanguageMenu.vue';
import ThemeMenu from '@/components/ThemeMenu.vue';
import ToTop from '@/components/ToTop.vue';
import { t } from '@/lang';

const page = usePage();
const onCourses = computed(() => page.url.startsWith('/kurslar'));
const onLearning = computed(() => page.url.startsWith('/mening-kurslarim'));
// Test topshirilayotgan sahifada maslahatchi chiqmaydi.
const advisor = computed(() => (page.component === 'Learning/Attempt' ? null : page.props.advisor));
const link = 'rounded-full px-3 py-2 md:px-4 font-medium transition-colors hover:bg-sirt';
const active = 'bg-sirt text-nil';
</script>

<template>
    <div class="flex min-h-dvh flex-col overflow-x-clip">
        <a href="#asosiy" class="sr-only z-10 bg-fon p-3 focus:not-sr-only focus:absolute">{{ t('nav.skip') }}</a>
        <header class="relative z-20 border-b border-chiziq bg-karta/85">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-3 gap-y-2 px-5 md:gap-x-8 py-3 sm:px-8">
                <Link href="/" class="flex items-center gap-2 font-display text-xl sm:gap-2.5 sm:text-2xl font-bold">
                    <img src="/favicon.svg" alt="" class="size-11 sm:size-12" />
                    {{ t('app.name') }}
                </Link>
                <nav :aria-label="t('nav.main')" class="order-3 flex w-full flex-wrap items-center gap-1 max-md:-mx-2 max-md:text-[0.9375rem] md:order-2 md:ml-auto md:w-auto">
                    <!-- Panelga saytdan havola yo'q: xodimlar /admin manzilidan kiradi. -->
                    <template v-if="!page.props.user">
                        <Link href="/kirish" class="btn-2 mr-1 px-4 py-2 md:mr-2 md:px-5 md:py-2.5">{{ t('auth.login') }}</Link>
                        <Link href="/royxatdan-otish" class="btn px-4 py-2 md:mr-2 md:px-5 md:py-2.5">{{ t('auth.register') }}</Link>
                    </template>
                    <Link
                        href="/kurslar"
                        :class="[link, onCourses && active]"
                        :aria-current="onCourses ? 'page' : undefined"
                    >
                        {{ t('nav.courses') }}
                    </Link>
                    <template v-if="page.props.user">
                        <Link href="/mening-kurslarim" :class="[link, onLearning && active]" :aria-current="onLearning ? 'page' : undefined">
                            {{ t('nav.learning') }}
                        </Link>
                        <Link href="/profil" :class="link" class="flex items-center gap-2" :aria-label="`${t('nav.profile')}: ${page.props.user.name}`">
                            <Avatar :name="page.props.user.name" :src="page.props.user.avatar" class="size-9" />
                            <span class="hidden max-w-40 truncate md:block">{{ page.props.user.name }}</span>
                        </Link>
                    </template>
                </nav>
                <div class="order-2 flex items-center gap-2 md:order-3">
                    <LanguageMenu />
                    <ThemeMenu />
                </div>
            </div>
        </header>
        <div role="status">
            <div v-if="page.props.status" class="mx-auto max-w-6xl px-5 pt-5 sm:px-8">
                <p class="rounded-2xl border border-zafar/40 bg-zafar-och px-5 py-3 text-center font-medium">{{ page.props.status }}</p>
            </div>
        </div>
        <main id="asosiy" class="flex-1"><slot /></main>
        <footer class="poyi dark mt-24 text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-end justify-between gap-6 px-5 py-10 sm:px-8">
                <div>
                    <p class="font-display text-lg font-bold">{{ t('app.name') }}</p>
                    <p class="mt-2 max-w-sm text-siyoh-2">{{ t('footer.about') }}</p>
                </div>
                <Link href="/kurslar" class="btn-2">{{ t('course.all') }}</Link>
            </div>
        </footer>
        <ToTop :is-raised="!!advisor" />
        <Advisor v-if="advisor" :greeting="advisor.greeting" :owner="advisor.owner" :company="advisor.company" />
    </div>
</template>

<style scoped>
/* Sahifa oxiri ikkala rejimda ham tungi, ustki chizig'i nurli. */
.poyi {
    border-top: 1.5px solid transparent;
    background:
        radial-gradient(40% 120% at 0 0, #0d3aa8, transparent 70%) padding-box,
        radial-gradient(40% 140% at 100% 100%, #3a22c4, transparent 70%) padding-box,
        linear-gradient(#040d3a, #040d3a) padding-box,
        linear-gradient(90deg, #2f7dff, #35e0ff, #8a5cff) border-box;
}
</style>
