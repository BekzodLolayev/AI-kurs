<script setup lang="ts">
import { computed } from 'vue';
import Icon, { type IconName } from '@/components/Icon.vue';

const props = withDefaults(defineProps<{ title: string; icon: IconName; as?: 'h1' | 'h2'; id?: string }>(), { as: 'h2' });
// Sarlavhaning oxirgi so'zi rangli.
const words = computed(() => props.title.split(' '));
</script>

<template>
    <header class="flex flex-wrap items-center gap-x-5 gap-y-4">
        <div class="belgi flex size-14 shrink-0 items-center justify-center rounded-2xl text-nur-2 sm:size-18" aria-hidden="true">
            <Icon :name="icon" class="size-8 stroke-[1.5] sm:size-10" />
        </div>
        <component :is="as" :id="id" class="min-w-0 font-bold" :class="as === 'h1' ? 'text-3xl sm:text-5xl' : 'text-3xl sm:text-4xl'">
            {{ words.slice(0, -1).join(' ') }}
            <span class="nurli-matn">{{ words.at(-1) }}</span>
        </component>
        <template v-if="$slots.default">
            <span class="h-px flex-1 bg-linear-to-r from-transparent via-nur-1 to-transparent max-sm:hidden" aria-hidden="true" />
            <slot />
        </template>
    </header>
</template>
