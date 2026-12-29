<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue';
import { t } from '@/lang';

// Server Markdown'dan tayyorlaydi va undagi HTML'ni olib tashlaydi.
const props = defineProps<{ html: string }>();
const root = ref<HTMLElement>();

async function decorate() {
    await nextTick();
    const blocks = [...(root.value?.querySelectorAll('pre > code') ?? [])] as HTMLElement[];
    if (!blocks.length) return;

    for (const code of blocks) {
        const text = code.textContent ?? '';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'absolute top-2 right-2 rounded-full bg-white px-3 py-1.5 font-sans text-sm font-medium text-[#0d1a3a] hover:bg-[#cfd9ee]';
        button.textContent = t('code.copy');
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(text);
                button.textContent = t('code.copied');
            } catch {
                button.textContent = t('code.failed');
            }
            setTimeout(() => (button.textContent = t('code.copy')), 2000);
        });
        const pre = code.parentElement!;
        pre.style.paddingTop = '3.25rem';
        pre.append(button);
    }

    const { default: highlighter } = await import('@/highlight');
    for (const code of blocks) {
        const language = code.className.match(/language-([\w+#-]+)/)?.[1];
        if (language && highlighter.getLanguage(language) && !code.dataset.highlighted) highlighter.highlightElement(code);
    }
}

onMounted(decorate);
watch(() => props.html, decorate);
</script>

<template>
    <div ref="root" class="matn" v-html="html" />
</template>
