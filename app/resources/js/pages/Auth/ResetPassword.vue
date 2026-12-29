<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AuthPanel from '@/components/AuthPanel.vue';
import TextField from '@/components/TextField.vue';
import { t } from '@/lang';

const props = defineProps<{ token: string; email: string }>();
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
</script>

<template>
    <AuthPanel :title="t('auth.password.new')">
        <form class="space-y-6" @submit.prevent="form.post('/yangi-parol')">
            <TextField v-model="form.email" :label="t('auth.email')" type="email" autocomplete="username" readonly :error="form.errors.email" />
            <TextField
                v-model="form.password"
                :label="t('auth.password.new')"
                :hint="t('auth.password.hint')"
                type="password"
                minlength="8"
                autocomplete="new-password"
                :error="form.errors.password"
            />
            <TextField v-model="form.password_confirmation" :label="t('auth.password.repeat')" type="password" autocomplete="new-password" />
            <button class="btn w-full" :disabled="form.processing">{{ t('auth.password.save') }}</button>
        </form>
    </AuthPanel>
</template>
