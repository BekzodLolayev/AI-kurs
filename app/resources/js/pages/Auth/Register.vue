<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthPanel from '@/components/AuthPanel.vue';
import GoogleButton from '@/components/GoogleButton.vue';
import TextField from '@/components/TextField.vue';
import { t } from '@/lang';

const form = useForm({ name: '', surname: '', email: '', password: '', password_confirmation: '' });
const submit = () => form.post('/royxatdan-otish', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <AuthPanel :title="t('auth.register')">
        <GoogleButton divider />
        <form class="space-y-6" @submit.prevent="submit">
            <div class="grid gap-6 sm:grid-cols-2">
                <TextField v-model="form.name" :label="t('auth.name')" autocomplete="given-name" :error="form.errors.name" />
                <TextField v-model="form.surname" :label="t('auth.surname')" autocomplete="family-name" :error="form.errors.surname" />
            </div>
            <TextField v-model="form.email" :label="t('auth.email')" type="email" autocomplete="username" :error="form.errors.email" />
            <TextField
                v-model="form.password"
                :label="t('auth.password')"
                :hint="t('auth.password.hint')"
                type="password"
                minlength="8"
                autocomplete="new-password"
                :error="form.errors.password"
            />
            <TextField v-model="form.password_confirmation" :label="t('auth.password.repeat')" type="password" autocomplete="new-password" />
            <button class="btn w-full" :disabled="form.processing">{{ t('auth.register') }}</button>
        </form>
        <p class="mt-6">
            {{ t('auth.has_account') }}
            <Link href="/kirish" class="font-medium underline underline-offset-4">{{ t('auth.login') }}</Link>
        </p>
    </AuthPanel>
</template>
