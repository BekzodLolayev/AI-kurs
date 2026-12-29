<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { openPdf, renderer, type Renderer } from '@/components/book/pdf';
import Icon from '@/components/Icon.vue';
import SectionHead from '@/components/SectionHead.vue';
import { t } from '@/lang';

const props = defineProps<{
    course: { slug: string; title: string };
    name: string;
    certificate: { number: string; date: string; url: string } | null;
}>();

const image = ref<string | null>(null);
const failed = ref(false);
let sheet: Renderer | null = null;
let alive = true;

/** Ko'rinish aynan yuklab olinadigan PDF'dan chiziladi. */
async function draw() {
    if (!props.certificate || sheet) return;
    try {
        const doc = await openPdf(props.certificate.url);
        sheet = renderer(doc);
        if (!alive) return sheet.destroy();
        image.value = await sheet.image(1, 1600);
    } catch {
        failed.value = true;
    }
}

onMounted(draw);
watch(() => props.certificate, draw);
onBeforeUnmount(() => {
    alive = false;
    sheet?.destroy();
});
</script>

<template>
    <Head :title="t('cert.title')" />
    <div class="mx-auto max-w-5xl px-5 pt-8 sm:px-8 lg:pt-14">
        <Link :href="`/kurslar/${course.slug}`" class="inline-flex items-center gap-2 py-1 font-medium text-nil underline-offset-4 hover:underline">
            <Icon name="arrow" class="size-5 rotate-180" /> {{ course.title }}
        </Link>
        <SectionHead as="h1" :title="t('cert.title')" icon="award" class="mt-3" />

        <section v-if="!certificate" class="quti mt-8 p-6 sm:p-10">
            <p class="text-lg">{{ t('cert.ready') }}</p>
            <p class="mt-6 text-siyoh-2">{{ t('cert.name') }}</p>
            <p class="mt-1 text-2xl font-bold wrap-break-word sm:text-3xl">{{ name }}</p>
            <p class="mt-4 max-w-2xl">{{ t('cert.name.hint') }}</p>
            <div class="mt-7 flex flex-wrap gap-4">
                <Link :href="`/kurslar/${course.slug}/sertifikat`" method="post" as="button" class="btn"><Icon name="award" class="size-5" /> {{ t('cert.issue') }}</Link>
                <Link href="/profil" class="btn-2">{{ t('cert.fix') }}</Link>
            </div>
        </section>

        <section v-else class="mt-8">
            <img v-if="image" :src="image" :alt="`${t('cert.preview')}: ${name}, ${course.title}`" class="w-full rounded-xl border border-chiziq" />
            <p v-else-if="failed" role="alert" class="quti p-6">{{ t('cert.error') }}</p>
            <div v-else class="animate-pulse bg-sirt motion-reduce:animate-none aspect-[297/210] w-full rounded-xl" aria-hidden="true" />
            <div class="mt-6 flex flex-wrap items-center gap-x-8 gap-y-4">
                <a :href="certificate.url" class="btn"><Icon name="download" class="size-5" /> {{ t('cert.download') }}</a>
                <p>{{ t('cert.number') }}: {{ certificate.number }}</p>
                <p>{{ t('cert.date') }}: {{ certificate.date }}</p>
            </div>
        </section>
    </div>
</template>
