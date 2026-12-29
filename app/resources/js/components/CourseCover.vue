<script setup lang="ts">
import NeuralField from '@/components/NeuralField.vue';
import { signal } from '@/colors';
import type { Color } from '@/types';

/** Kurs muqovasi: adminkadan yuklangan rasm, u bo'lmasa suzuvchi neyron tarmoq. */
defineProps<{ color: Color; image: string | null }>();
</script>

<template>
    <div class="muqova dark relative isolate aspect-[3/2] overflow-hidden rounded-2xl" :class="color">
        <img v-if="image" :src="image" alt="" class="absolute inset-0 -z-10 size-full object-cover" loading="lazy" decoding="async" />
        <NeuralField v-else :signal="signal[color]" :gap="64" class="-z-10" />
        <slot />
    </div>
</template>

<style scoped>
/* Fon ikkala rejimda ham to'q, signal va belgi rangi yo'nalishdan olinadi. */
.muqova {
    --fon: #040a24;
    background: radial-gradient(90% 120% at 100% 100%, #24157a, transparent 70%), #040a24;
    color: var(--ink);
}
.anor {
    --ink: #a63c00;
    --och: #ffeee2;
}
.nil {
    --ink: #1f45cf;
    --och: #e6eeff;
}
.pista {
    --ink: #08684e;
    --och: #e2fbf0;
}
.zafar {
    --ink: #8a4a00;
    --och: #fff3da;
}
</style>
