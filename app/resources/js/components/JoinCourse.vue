<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import GoogleButton from '@/components/GoogleButton.vue';
import Icon from '@/components/Icon.vue';
import { t } from '@/lang';

/** Kursga kirish: mehmon ro'yxatdan o'tadi va kursga o'zi yoziladi, hisobi bor odam darhol yoziladi. */
defineProps<{ slug: string }>();
const page = usePage();
</script>

<template>
    <Link v-if="page.props.user" :href="`/kurslar/${slug}/yozilish`" method="post" as="button" class="btn">
        {{ t('learning.enroll') }} <Icon name="arrow" class="size-5" />
    </Link>
    <div v-else>
        <p class="max-w-xl leading-relaxed">{{ t('join.text') }}</p>
        <div class="mt-5 flex flex-wrap items-center gap-4">
            <Link :href="`/royxatdan-otish?kurs=${slug}`" class="btn">{{ t('auth.register') }} <Icon name="arrow" class="size-5" /></Link>
            <GoogleButton :course="slug" />
        </div>
        <p class="mt-5">
            {{ t('auth.has_account') }}
            <Link :href="`/kirish?kurs=${slug}`" class="font-medium underline underline-offset-4">{{ t('auth.login') }}</Link>
        </p>
    </div>
</template>
