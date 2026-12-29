<script setup lang="ts">
import { t } from '@/lang';
import { useMenu } from '@/menu';
import { setTheme, theme, themes, type Theme } from '@/theme';

const { isOpen, open, close, move, onFocusOut } = useMenu();

const icons: Record<Theme, string> = {
    system: 'M4 4h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1ZM8 20h8M12 16v4',
    light: 'M16.5 12a4.5 4.5 0 1 1-9 0 4.500 4.500 0 0 1 9 0ZM12 2v2.500M12 19.500V22M2 12h2.500M19.500 12H22M4.900 4.900l1.800 1.800M17.300 17.300l1.800 1.800M4.900 19.100l1.800-1.800M17.300 6.700l1.800-1.800',
    dark: 'M20.5 14.2A8.500 8.500 0 0 1 9.800 3.500a8.500 8.500 0 1 0 10.700 10.700Z',
};

function choose(value: Theme) {
    setTheme(value);
    close();
}
</script>

<template>
    <div ref="root" class="relative" @keydown.esc="close" @focusout="onFocusOut">
        <button
            ref="toggle"
            type="button"
            class="flex size-11 items-center justify-center rounded-full border bg-karta transition-colors hover:border-nur-1"
            :class="isOpen ? 'border-nur-1' : 'border-chiziq'"
            :aria-expanded="isOpen"
            aria-controls="rejim-menyusi"
            :aria-label="`${t('theme.title')}: ${t(`theme.${theme}`)}`"
            @click="isOpen ? close() : open()"
            @keydown.down.prevent="open"
        >
            <svg viewBox="0 0 24 24" class="size-5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path :d="icons[theme]" />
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
                id="rejim-menyusi"
                :aria-label="t('theme.title')"
                class="absolute top-full right-0 mt-2 w-56 overflow-hidden rounded-2xl border border-chiziq bg-karta py-2 shadow-[0_18px_40px_-16px_rgb(13_26_58/0.45)]"
                @keydown="move"
            >
                <li v-for="value in themes" :key="value">
                    <button
                        type="button"
                        :aria-current="value === theme ? 'true' : undefined"
                        class="flex h-12 w-full items-center gap-3 px-4 text-left -outline-offset-3 hover:bg-sirt focus-visible:bg-sirt"
                        @click="choose(value)"
                    >
                        <svg viewBox="0 0 24 24" class="size-5 shrink-0 text-nil" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path :d="icons[value]" />
                        </svg>
                        <span class="flex-1" :class="value === theme && 'font-semibold'">{{ t(`theme.${value}`) }}</span>
                        <span v-if="value === theme" class="size-2.5 rounded-full bg-signal shadow-[0_0_10px_var(--signal)]" aria-hidden="true" />
                    </button>
                </li>
            </ul>
        </Transition>
    </div>
</template>
