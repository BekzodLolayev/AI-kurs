<script setup lang="ts">
import { computed } from 'vue';

// "O'zingizni sinang" blokidagi tarmoq. Signal qatlamdan qatlamga o'tadi, har bir javob bitta ustunni yoqadi.
const props = defineProps<{ /** Nechta ustun yongan (0 dan 3 gacha). */ lit: number }>();

const LAYERS = [1, 4, 4, 4, 1];
const X = [34, 124, 210, 296, 386];
const place = (layer: number, row: number) => ({ x: X[layer], y: 130 + (row - (LAYERS[layer] - 1) / 2) * 60 });

const neurons = LAYERS.flatMap((count, layer) => Array.from({ length: count }, (_, row) => ({ ...place(layer, row), layer })));
const edges = LAYERS.slice(1).flatMap((count, layer) =>
    Array.from({ length: count * LAYERS[layer] }, (_, i) => {
        const from = place(layer, i % LAYERS[layer]);
        const to = place(layer + 1, Math.floor(i / LAYERS[layer]));
        return { d: `M${from.x} ${from.y}L${to.x} ${to.y}`, layer, hasSignal: (i + Math.floor(i / 4)) % 2 === 0 };
    }),
);
const signals = edges.filter((edge) => edge.hasSignal);
const isOn = computed(() => (layer: number) => layer === 0 || (layer === LAYERS.length - 1 ? props.lit >= 3 : layer <= props.lit));
</script>

<template>
    <svg viewBox="0 0 420 260" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="qn-rang" gradientUnits="userSpaceOnUse" x1="34" x2="386" y1="0" y2="0">
                <stop stop-color="#35e0ff" />
                <stop offset=".45" stop-color="#4d8dff" />
                <stop offset="1" stop-color="#b58bff" />
            </linearGradient>
            <radialGradient id="qn-nur">
                <stop stop-color="#3aa0ff" stop-opacity=".75" />
                <stop offset="1" stop-color="#3a6bff" stop-opacity="0" />
            </radialGradient>
            <radialGradient id="qn-nur-oxiri">
                <stop stop-color="#9a5cff" stop-opacity=".85" />
                <stop offset="1" stop-color="#7a3cff" stop-opacity="0" />
            </radialGradient>
        </defs>

        <g stroke="url(#qn-rang)">
            <path v-for="(edge, i) in edges" :key="i" :d="edge.d" class="transition-opacity duration-700" :opacity="isOn(edge.layer + 1) ? 0.85 : 0.42" stroke-width="1.3" />
        </g>
        <g stroke="var(--signal-rangi)" stroke-width="3" stroke-linecap="round">
            <path
                v-for="(edge, i) in signals"
                :key="i"
                :d="edge.d"
                pathLength="100"
                stroke-dasharray="16 200"
                stroke-dashoffset="17"
                class="signal"
                :style="{ animationDelay: `${edge.layer * 0.55}s` }"
            />
        </g>

        <g v-for="(n, i) in neurons" :key="i">
            <circle
                :cx="n.x"
                :cy="n.y"
                r="32"
                :fill="n.layer === 4 ? 'url(#qn-nur-oxiri)' : 'url(#qn-nur)'"
                class="nur"
                :style="{ animationDelay: `${n.layer * 0.55 - 0.1}s` }"
            />
            <circle :cx="n.x" :cy="n.y" r="13" fill="#0a1c5c" stroke="url(#qn-rang)" stroke-width="3.5" />
            <circle :cx="n.x" :cy="n.y" r="11.5" fill="url(#qn-rang)" class="transition-opacity duration-700" :opacity="isOn(n.layer) ? 1 : 0" />
        </g>
    </svg>
</template>

<style scoped>
/* Bitta aylanish 3.2 soniya: signal to'rtta oraliqdan navbat bilan o'tadi, keyin qisqa tanaffus. */
.signal {
    opacity: 0;
    animation: otish 3.2s linear infinite both;
}
.nur {
    opacity: 0.4;
    transform-box: fill-box;
    transform-origin: center;
    animation: yonish 3.2s ease-out infinite both;
}
@keyframes otish {
    0% {
        opacity: 1;
        stroke-dashoffset: 17;
    }
    18% {
        opacity: 1;
        stroke-dashoffset: -100;
    }
    18.1%,
    100% {
        opacity: 0;
        stroke-dashoffset: -100;
    }
}
@keyframes yonish {
    0%,
    45%,
    100% {
        opacity: 0.4;
        transform: scale(0.8);
    }
    8% {
        opacity: 1;
        transform: scale(1.15);
    }
}
</style>
