<script setup lang="ts">
import { useId } from 'vue';

defineOptions({ inheritAttrs: false });
defineProps<{ label: string; error?: string; hint?: string }>();
const model = defineModel<string>({ required: true });
const id = useId();
</script>

<template>
    <div>
        <label :for="id" class="font-medium">{{ label }}</label>
        <input
            :id="id"
            v-model="model"
            type="text"
            maxlength="255"
            required
            v-bind="$attrs"
            :aria-invalid="error ? true : undefined"
            :aria-describedby="error || hint ? `${id}-izoh` : undefined"
            class="mt-2 block w-full rounded-xl border-[1.5px] px-4 py-3 text-lg transition-[border-color,box-shadow] read-only:bg-sirt focus:shadow-[0_0_24px_-6px_var(--nur-1)]"
            :class="error ? 'border-anor bg-karta' : 'border-maydon bg-karta'"
        />
        <p v-if="error || hint" :id="`${id}-izoh`" class="mt-1.5" :class="error ? 'font-medium text-anor' : 'text-siyoh-2'">{{ error || hint }}</p>
    </div>
</template>
