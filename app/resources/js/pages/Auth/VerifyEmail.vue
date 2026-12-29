<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthPanel from '@/components/AuthPanel.vue';
import { t } from '@/lang';

defineProps<{ email: string }>();
const form = useForm({});
</script>

<template>
    <AuthPanel :title="t('auth.verify.title')">
        <p class="leading-relaxed wrap-break-word">{{ t('auth.verify.text', { email }) }}</p>
        <p class="mt-3 leading-relaxed">{{ t('auth.verify.spam') }}</p>
        <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-3">
            <button type="button" class="btn" :disabled="form.processing" @click="form.post('/email-tasdiqlash')">{{ t('auth.verify.again') }}</button>
            <Link href="/chiqish" method="post" as="button" class="btn-2">{{ t('auth.logout') }}</Link>
        </div>
    </AuthPanel>
</template>
