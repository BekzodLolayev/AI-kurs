<script setup lang="ts">
defineProps<{ name: string; src: string | null }>();
</script>

<template>
    <img v-if="src" :src="src" alt="" class="shrink-0 rounded-full object-cover" />
    <span v-else aria-hidden="true" class="flex shrink-0 items-center justify-center rounded-full bg-pista-och font-display font-bold text-pista">
        {{ name.charAt(0).toUpperCase() }}
    </span>
</template>
