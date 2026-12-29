<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import { ask, chat, openFor, restart } from '@/advisor';
import Icon from '@/components/Icon.vue';
import { t } from '@/lang';

const props = defineProps<{
    greeting: string | null;
    owner: string;
    /** Savollar kimning serveriga ketadi. null: tashqariga chiqmaydi. */
    company: string | null;
}>();
watch(() => props.owner, openFor, { immediate: true });

const MAX = 1000;
const isOpen = ref(false);
const question = ref('');
const toggle = ref<HTMLButtonElement>();
const input = ref<HTMLTextAreaElement>();
const log = ref<HTMLElement>();
const examples = computed(() => [t('advisor.example1'), t('advisor.example2'), t('advisor.example3')]);
/** Savol ketdi, birinchi so'z hali kelmadi. */
const isWaiting = computed(() => chat.isBusy && chat.messages[chat.messages.length - 1]?.from === 'me');

async function open() {
    isOpen.value = true;
    await nextTick();
    input.value?.focus();
    log.value?.scrollTo({ top: log.value.scrollHeight });
}

function close() {
    isOpen.value = false;
    nextTick(() => toggle.value?.focus());
}

// Telefonda oyna butun sahifani yopib turadi: havoladan keyin u yig'iladi, suhbat esa saqlanadi.
function onFollow() {
    if (matchMedia('(width < 40rem)').matches) isOpen.value = false;
}

function send(text = question.value) {
    text = text.trim();
    if (!text || chat.isBusy) return;
    question.value = '';
    ask(text);
    input.value?.focus();
}

function again() {
    restart();
    input.value?.focus();
}

function onEnter(event: KeyboardEvent) {
    // Shift+Enter yangi qator. Harf yig'ilayotgan klaviaturada Enter so'zni tanlaydi.
    if (event.shiftKey || event.isComposing) return;
    event.preventDefault();
    send();
}

// Odam yuqoriga chiqib o'qiyotgan bo'lsa, yangi so'zlar uni pastga tortmaydi.
watch(
    () => [chat.messages.length, chat.messages[chat.messages.length - 1]?.text, chat.messages[chat.messages.length - 1]?.html],
    async ([count], [oldCount]) => {
        const box = log.value;
        if (!box) return;
        const isAtEnd = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
        await nextTick();
        if (isAtEnd || count !== oldCount) box.scrollTop = box.scrollHeight;
    },
);
</script>

<template>
    <div class="print:hidden">
        <button
            v-show="!isOpen"
            ref="toggle"
            type="button"
            class="btn fixed right-4 bottom-4 z-30 size-14 p-0 sm:right-6 sm:bottom-6"
            :aria-label="t('advisor.open')"
            :title="t('advisor.open')"
            aria-haspopup="dialog"
            @click="open"
        >
            <Icon name="chat" class="size-7" />
        </button>

        <Transition
            enter-active-class="transition-[opacity,translate] duration-200 ease-out motion-reduce:transition-none"
            enter-from-class="translate-y-4 opacity-0"
            leave-active-class="transition-[opacity,translate] duration-150 ease-in motion-reduce:transition-none"
            leave-to-class="translate-y-4 opacity-0"
        >
            <section
                v-if="isOpen"
                role="dialog"
                aria-labelledby="maslahatchi-nomi"
                class="fixed inset-x-2 bottom-2 z-40 flex h-[min(38rem,calc(100dvh-1rem))] flex-col overflow-hidden rounded-3xl border border-chiziq bg-karta shadow-[0_24px_70px_-20px_rgb(4_13_58/0.7)] sm:right-6 sm:bottom-6 sm:left-auto sm:w-[25rem]"
                @keydown.esc="close"
            >
                <header class="flex items-center gap-2 border-b border-chiziq py-2.5 pr-2 pl-5">
                    <h2 id="maslahatchi-nomi" class="flex-1 text-lg font-bold">{{ t('advisor.title') }}</h2>
                    <button v-if="chat.messages.length" type="button" class="rounded-full px-3 py-2 text-sm font-medium text-nil hover:bg-sirt" @click="again">{{ t('advisor.new') }}</button>
                    <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-sirt" :aria-label="t('advisor.close')" @click="close">
                        <Icon name="close" class="size-5" />
                    </button>
                </header>

                <div ref="log" role="log" :aria-busy="chat.isBusy" tabindex="0" :aria-label="t('advisor.title')" class="flex flex-1 flex-col gap-3 overflow-y-auto overscroll-contain p-4 -outline-offset-3">
                    <p class="pufak bg-sirt whitespace-pre-line">{{ greeting ?? t('advisor.greeting') }}</p>
                    <div v-if="!chat.messages.length" class="mt-1 flex flex-col items-start gap-2">
                        <button v-for="example in examples" :key="example" type="button" class="rounded-2xl border border-chiziq px-4 py-2 text-left hover:border-nur-1" @click="send(example)">{{ example }}</button>
                    </div>

                    <template v-for="(message, i) in chat.messages" :key="i">
                        <p v-if="message.from === 'me'" class="pufak ml-auto bg-asosiy whitespace-pre-wrap text-white">{{ message.text }}</p>
                        <p v-else-if="message.from === 'problem'" class="pufak border border-zafar/40 bg-zafar-och">{{ message.text }}</p>
                        <div v-else class="pufak bg-sirt">
                            <div v-if="message.html" class="javob" v-html="message.html" />
                            <p v-else class="whitespace-pre-wrap">{{ message.text }}</p>
                            <ul v-if="message.sources?.length" class="mt-3 flex flex-col gap-1 border-t border-chiziq pt-2" :aria-label="t('advisor.sources')">
                                <li v-for="source in message.sources" :key="source.url + source.title">
                                    <Link :href="source.url" class="flex items-start gap-2 py-1 font-medium text-nil hover:underline" @click="onFollow">
                                        <Icon name="book" class="mt-0.5 size-5" />
                                        <span class="min-w-0">{{ source.title }}</span>
                                    </Link>
                                </li>
                            </ul>
                        </div>
                    </template>

                    <p v-if="isWaiting" class="pufak flex items-center gap-2 bg-sirt py-4">
                        <span class="sr-only">{{ t('advisor.waiting') }}</span>
                        <span v-for="n in 3" :key="n" class="neyron size-2 rounded-full bg-signal" :style="{ animationDelay: `${n * 0.18}s` }" aria-hidden="true" />
                    </p>
                </div>

                <form class="border-t border-chiziq p-3" @submit.prevent="send()">
                    <div class="flex items-end gap-2">
                        <label for="maslahatchi-savol" class="sr-only">{{ t('advisor.question') }}</label>
                        <textarea
                            id="maslahatchi-savol"
                            ref="input"
                            v-model="question"
                            rows="2"
                            :maxlength="MAX"
                            :placeholder="t('advisor.question')"
                            class="max-h-32 min-h-12 flex-1 resize-none rounded-2xl border border-maydon bg-fon px-4 py-2.5"
                            @keydown.enter="onEnter"
                        />
                        <button type="submit" class="btn size-12 shrink-0 p-0" :disabled="chat.isBusy || !question.trim()" :aria-label="t('advisor.send')" :title="t('advisor.send')">
                            <Icon name="arrow" class="size-5 -rotate-90" />
                        </button>
                    </div>
                    <p class="mt-2 px-1 text-xs text-siyoh-2">{{ company ? t('advisor.privacy', { company }) : t('advisor.privacyLocal') }}</p>
                </form>
            </section>
        </Transition>
    </div>
</template>

<style scoped>
@reference '../../css/app.css';

.pufak {
    @apply w-fit max-w-[88%] rounded-2xl px-4 py-2.5 wrap-anywhere;
}
.javob :deep(p + *),
.javob :deep(ul + *),
.javob :deep(ol + *),
.javob :deep(pre + *) {
    @apply mt-2;
}
.javob :deep(ul) {
    @apply list-disc pl-5;
}
.javob :deep(ol) {
    @apply list-decimal pl-5;
}
.javob :deep(code) {
    @apply rounded-md bg-karta px-1.5 py-0.5 text-[0.9em];
}
.javob :deep(pre) {
    @apply overflow-x-auto rounded-xl bg-karta p-3;
}
.javob :deep(pre code) {
    @apply p-0;
}
.neyron {
    animation: neyron 1.1s ease-in-out infinite;
}
@keyframes neyron {
    0%,
    60%,
    100% {
        opacity: 0.35;
        transform: none;
    }
    30% {
        opacity: 1;
        transform: scale(1.5);
    }
}
@media (prefers-reduced-motion: reduce) {
    .neyron {
        animation-duration: 3s;
        transform: none;
    }
}
</style>
