<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import GlowPanel from '@/components/GlowPanel.vue';
import NeuralField from '@/components/NeuralField.vue';

defineProps<{ title: string }>();
</script>

<template>
    <Head :title="title" />
    <div class="mx-auto grid max-w-6xl gap-8 px-5 pt-8 sm:px-8 lg:grid-cols-[28rem_1fr] lg:pt-14">
        <div class="quti p-6 sm:p-8">
            <h1 class="nurli-matn text-3xl leading-tight font-bold sm:text-4xl">{{ title }}</h1>
            <div class="mt-7"><slot /></div>
        </div>
        <GlowPanel class="hidden min-h-[34rem] lg:block"><NeuralField /></GlowPanel>
    </div>
</template>
