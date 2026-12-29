<script setup lang="ts">
import Icon, { type IconName } from '@/components/Icon.vue';

defineProps<{ facts: [icon: IconName, label: string, value: string][] }>();
</script>

<template>
    <dl>
        <div v-for="[icon, label, value] in facts" :key="label" class="flex min-w-0 items-start gap-3">
            <span class="belgi flex size-10 shrink-0 items-center justify-center rounded-xl text-nur-2" aria-hidden="true"><Icon :name="icon" class="size-5" /></span>
            <div class="min-w-0">
                <dt class="text-sm text-siyoh-2">{{ label }}</dt>
                <dd class="font-medium wrap-break-word">{{ value }}</dd>
            </div>
        </div>
    </dl>
</template>
