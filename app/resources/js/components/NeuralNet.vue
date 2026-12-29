<script setup lang="ts">
import { computed } from 'vue';

// Qatlamli kichik tarmoq. Chetdagi ikkita neyron kirish va yakun.
/** modules: har bir ustundagi neyronlar soni. */
const props = defineProps<{ modules: number[] }>();

const W = 320;
const H = 200;

const net = computed(() => {
    const layers = [1, ...props.modules.filter(Boolean), 1];

    const columns = layers.map((count, c) => {
        const gap = Math.min(46, 172 / count);
        const x = 22 + ((W - 44) * c) / (layers.length - 1);
        return Array.from({ length: count }, (_, r) => {
            return {
                x,
                y: H / 2 + (r - (count - 1) / 2) * gap,
                radius: Math.min(9, gap * 0.32, 80 / layers.length),
            };
        });
    });
    const edges = columns.slice(1).flatMap((column, c) =>
        column.flatMap((to) => columns[c].map((from) => `M${from.x} ${from.y}L${to.x} ${to.y}`)),
    );

    return { neurons: columns.flat(), edges };
});
</script>

<template>
    <svg :viewBox="`0 0 ${W} ${H}`" fill="none" stroke="currentColor" aria-hidden="true">
        <path
            v-for="(edge, i) in net.edges"
            :key="`e${i}`"
            :d="edge"
            stroke-width="1.5"
            opacity="0.5"
        />
        <!-- Ustiga borilganda signal oqadi. -->
        <g class="signallar opacity-0 group-hover:opacity-100" stroke="var(--signal)" stroke-width="2.5" stroke-linecap="round">
            <path
                v-for="(edge, i) in net.edges.filter((_, n) => n % 3 === 0)"
                :key="`s${i}`"
                :d="edge"
                pathLength="100"
                stroke-dasharray="14 86"
                class="motion-safe:group-hover:animate-[signal_1.6s_linear_infinite]"
                :style="{ animationDelay: `${-(i % 5) * 0.37}s` }"
            />
        </g>
        <circle
            v-for="(neuron, i) in net.neurons"
            :key="`n${i}`"
            :cx="neuron.x"
            :cy="neuron.y"
            :r="neuron.radius"
            fill="currentColor"
            stroke-width="2"
        />
    </svg>
</template>
