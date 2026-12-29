<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { t } from '@/lang';
import { isMoving } from '@/theme';

/** Pastki burchakda maslahatchi tugmasi bor: strelka uning tepasida turadi. */
defineProps<{ isRaised: boolean }>();

// Yuqoriga qaytaruvchi strelka: aylanasi sahifa oxiriga yaqinlashgan sari to'ladi, footerda butunlay yonadi.
const filled = ref(0);
const isShown = ref(false);
const isFlying = ref(false);
let sizes: ResizeObserver | undefined;

function measure() {
    const room = document.documentElement.scrollHeight - innerHeight;
    isShown.value = scrollY > 240;
    // Brauzer kattalashtirilganda oxirgi piksel yetmay qolishi mumkin.
    filled.value = room > 0 ? Math.min(1, scrollY / (room - 2)) : 0;
    if (scrollY < 2) isFlying.value = false;
}

function up() {
    isFlying.value = true;
    scrollTo({ top: 0, behavior: isMoving.value ? 'smooth' : 'auto' });
}

onMounted(() => {
    measure();
    addEventListener('scroll', measure, { passive: true });
    sizes = new ResizeObserver(measure);
    sizes.observe(document.body);
});
onBeforeUnmount(() => {
    removeEventListener('scroll', measure);
    sizes?.disconnect();
});
</script>

<template>
    <button
        type="button"
        class="yuqoriga fixed right-4 z-30 flex size-14 items-center justify-center rounded-full bg-karta text-siyoh sm:right-6"
        :class="[isRaised ? 'bottom-[5.5rem] sm:bottom-24' : 'bottom-4 sm:bottom-6', { 'is-shown': isShown, 'is-full': filled === 1, 'is-flying': isFlying }]"
        :aria-label="t('nav.top')"
        :title="t('nav.top')"
        @click="up"
    >
        <svg viewBox="0 0 56 56" class="absolute inset-0 size-full -rotate-90" fill="none" stroke-width="3.5" aria-hidden="true">
            <defs>
                <linearGradient id="yuqoriga-nur" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="var(--nur-1)" />
                    <stop offset="1" stop-color="var(--nur-2)" />
                </linearGradient>
            </defs>
            <circle cx="28" cy="28" r="26" class="stroke-chiziq" />
            <circle
                v-show="filled > 0"
                cx="28"
                cy="28"
                r="26"
                stroke="url(#yuqoriga-nur)"
                stroke-linecap="round"
                pathLength="100"
                stroke-dasharray="100"
                :stroke-dashoffset="100 - filled * 100"
            />
        </svg>
        <svg viewBox="0 0 24 24" class="strelka relative size-6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 19V5m-6 6 6-6 6 6" />
        </svg>
    </button>
</template>

<style scoped>
.yuqoriga {
    visibility: hidden;
    opacity: 0;
    translate: 0 1rem;
    transition:
        opacity 0.25s,
        translate 0.25s,
        visibility 0.25s,
        color 0.3s,
        background-color 0.3s,
        box-shadow 0.3s;
}
.is-shown {
    visibility: visible;
    opacity: 1;
    translate: 0;
}
.yuqoriga:hover {
    box-shadow: 0 0 26px -4px var(--nur-1);
}
.is-full {
    background-color: #2450e6;
    color: #fff;
    box-shadow: 0 0 34px -2px #35a0ff;
}
.strelka {
    transition: translate 0.25s ease-out;
}
.yuqoriga:hover .strelka,
.is-flying .strelka {
    translate: 0 -4px;
}
@media print {
    .yuqoriga {
        display: none;
    }
}
</style>
