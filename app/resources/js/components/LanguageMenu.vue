<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { language, languages, t } from '@/lang';
import { useMenu } from '@/menu';

const page = usePage();
const { isOpen, open, close, move, onFocusOut } = useMenu();
const current = languages.find((l) => l.code === language)!;

/** Shu sahifaning o'zi, boshqa tilda. */
function href(code: string): string {
    const [path, query] = page.url.split('#')[0].split('?');
    const params = new URLSearchParams(query);
    params.set('_lang', code);
    return `${path}?${params}`;
}
</script>

<template>
    <div ref="root" class="relative" @keydown.esc="close" @focusout="onFocusOut">
        <button
            ref="toggle"
            type="button"
            class="flex h-11 items-center gap-2 rounded-full border bg-karta px-4 font-medium transition-colors hover:border-nur-1"
            :class="isOpen ? 'border-nur-1' : 'border-chiziq'"
            :aria-expanded="isOpen"
            aria-controls="til-menyusi"
            :aria-label="`${t('nav.language')}: ${current.name}`"
            @click="isOpen ? close() : open()"
            @keydown.down.prevent="open"
        >
            <svg viewBox="0 0 24 24" class="size-5 text-nil" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <path d="M3 12h18M12 3c5 5.5 5 12.5 0 18M12 3c-5 5.5-5 12.5 0 18" />
            </svg>
            <span class="md:hidden">{{ current.short }}</span>
            <span class="hidden md:inline">{{ current.name }}</span>
            <svg viewBox="0 0 12 12" class="size-3 text-siyoh-2 transition-transform motion-reduce:transition-none" :class="isOpen && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="m2 4 4 4 4-4" />
            </svg>
        </button>

        <Transition
            enter-active-class="transition-[opacity,translate] duration-150 ease-out motion-reduce:transition-none"
            enter-from-class="-translate-y-1.5 opacity-0"
            leave-active-class="transition-[opacity,translate] duration-100 ease-in motion-reduce:transition-none"
            leave-to-class="-translate-y-1.5 opacity-0"
        >
            <ul
                v-show="isOpen"
                id="til-menyusi"
                :aria-label="t('nav.language')"
                class="absolute top-full right-0 mt-2 w-52 overflow-hidden rounded-2xl border border-chiziq bg-karta py-2 shadow-[0_18px_40px_-16px_rgb(13_26_58/0.45)]"
                @keydown="move"
            >
                <li v-for="(l, i) in languages" :key="l.code">
                    <!-- Oddiy havola: matnlar yangi tilda chiqishi uchun sahifa qayta yuklanadi. -->
                    <a
                        :href="href(l.code)"
                        :lang="l.code"
                        :hreflang="l.code"
                        :aria-current="l.code === language ? 'true' : undefined"
                        class="group flex h-12 items-center gap-3 px-4 -outline-offset-3 hover:bg-sirt focus-visible:bg-sirt"
                    >
                        <!-- Tillar bitta tarmoqning neyronlari: tanlangani yonib turadi. -->
                        <svg viewBox="0 0 20 48" class="h-12 w-5 shrink-0" aria-hidden="true">
                            <path :d="`M10 ${i === 0 ? 24 : 0}V${i === languages.length - 1 ? 24 : 48}`" stroke="var(--chiziq)" stroke-width="2" />
                            <circle v-if="l.code === language" cx="10" cy="24" r="9" fill="var(--signal)" opacity=".25" />
                            <circle
                                cx="10"
                                cy="24"
                                r="5"
                                stroke-width="2"
                                :class="l.code === language ? 'fill-signal stroke-signal' : 'fill-karta stroke-nil group-hover:fill-nil group-focus-visible:fill-nil'"
                            />
                        </svg>
                        <span class="flex-1" :class="l.code === language && 'font-semibold'">{{ l.name }}</span>
                        <span class="font-display text-sm text-siyoh-2" aria-hidden="true">{{ l.code.toUpperCase() }}</span>
                    </a>
                </li>
            </ul>
        </Transition>
    </div>
</template>
