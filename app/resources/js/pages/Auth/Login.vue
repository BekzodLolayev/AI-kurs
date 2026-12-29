<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthPanel from '@/components/AuthPanel.vue';
import GoogleButton from '@/components/GoogleButton.vue';
import TextField from '@/components/TextField.vue';
import { t } from '@/lang';

const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post('/kirish', { onFinish: () => form.reset('password') });
</script>

<template>
    <AuthPanel :title="t('auth.login')">
        <GoogleButton divider />
        <form class="space-y-6" @submit.prevent="submit">
            <TextField v-model="form.email" :label="t('auth.email')" type="email" autocomplete="username" :error="form.errors.email" />
            <TextField v-model="form.password" :label="t('auth.password')" type="password" autocomplete="current-password" :error="form.errors.password" />
            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                <label class="flex items-center gap-2.5 py-1">
                    <input v-model="form.remember" type="checkbox" class="size-5 accent-nil" />
                    {{ t('auth.remember') }}
                </label>
                <Link href="/parolni-tiklash" class="py-1 font-medium underline underline-offset-4">{{ t('auth.forgot') }}</Link>
            </div>
            <button class="btn w-full" :disabled="form.processing">{{ t('auth.login') }}</button>
        </form>
        <p class="mt-6">
            {{ t('auth.no_account') }}
            <Link href="/royxatdan-otish" class="font-medium underline underline-offset-4">{{ t('auth.register') }}</Link>
        </p>
    </AuthPanel>
</template>
