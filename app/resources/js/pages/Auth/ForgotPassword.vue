<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AuthPanel from '@/components/AuthPanel.vue';
import TextField from '@/components/TextField.vue';
import { t } from '@/lang';

const form = useForm({ email: '' });
</script>

<template>
    <AuthPanel :title="t('auth.forgot.title')">
        <p class="leading-relaxed">{{ t('auth.forgot.text') }}</p>
        <form class="mt-6 space-y-6" @submit.prevent="form.post('/parolni-tiklash')">
            <TextField v-model="form.email" :label="t('auth.email')" type="email" autocomplete="username" :error="form.errors.email" />
            <button class="btn w-full" :disabled="form.processing">{{ t('auth.forgot.send') }}</button>
        </form>
    </AuthPanel>
</template>
