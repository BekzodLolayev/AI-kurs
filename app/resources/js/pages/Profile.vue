<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import Avatar from '@/components/Avatar.vue';
import Icon from '@/components/Icon.vue';
import SectionHead from '@/components/SectionHead.vue';
import TextField from '@/components/TextField.vue';
import { t } from '@/lang';

const props = defineProps<{ profile: { name: string; surname: string; email: string } }>();
const page = usePage();

const form = useForm({ name: props.profile.name, surname: props.profile.surname ?? '', avatar: null as File | null, remove_avatar: false });
const secret = useForm({ current_password: '', password: '', password_confirmation: '' });
const email = ref(props.profile.email);
const chosen = ref<string | null>(null);
const picker = ref<HTMLInputElement>();
const picture = computed(() => chosen.value ?? (form.remove_avatar ? null : (page.props.user?.avatar ?? null)));

function preview(file: File | null) {
    if (chosen.value) URL.revokeObjectURL(chosen.value);
    chosen.value = file ? URL.createObjectURL(file) : null;
    form.avatar = file;
}

function pick(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (file) form.remove_avatar = false;
    preview(file);
}

function clear() {
    if (picker.value) picker.value.value = '';
    preview(null);
}

const save = () =>
    form.post('/profil', {
        preserveScroll: true,
        onSuccess: () => {
            clear();
            form.remove_avatar = false;
        },
    });
const savePassword = () =>
    secret.put('/profil/parol', { onSuccess: () => secret.reset(), onError: () => secret.reset('current_password') });

onBeforeUnmount(() => preview(null));
</script>

<template>
    <Head :title="t('profile.title')" />
    <div class="mx-auto max-w-6xl px-5 pt-8 sm:px-8 lg:pt-14">
        <SectionHead as="h1" :title="t('profile.title')" icon="user">
            <Link href="/chiqish" method="post" as="button" class="btn-2">{{ t('auth.logout') }}</Link>
        </SectionHead>

        <div class="mt-8 grid items-start gap-6 lg:grid-cols-2">
            <form class="quti space-y-6 p-5 sm:p-8" @submit.prevent="save">
                <h2 class="flex items-center gap-3 text-2xl font-bold"><Icon name="user" class="size-6 text-nil" />{{ t('profile.data') }}</h2>
                <div class="flex items-center gap-5">
                    <Avatar :name="form.name" :src="picture" class="size-24 text-4xl" />
                    <div class="min-w-0">
                        <label for="rasm" class="font-medium">{{ t('profile.photo') }}</label>
                        <input
                            id="rasm"
                            ref="picker"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            aria-describedby="rasm-izoh"
                            class="mt-1 block w-full file:mr-3 file:rounded-full file:border-0 file:bg-sirt file:px-4 file:py-2 file:font-medium"
                            @change="pick"
                        />
                        <p id="rasm-izoh" class="mt-1.5" :class="form.errors.avatar ? 'font-medium text-anor' : 'text-siyoh-2'">
                            {{ form.errors.avatar || t('profile.photo.hint') }}
                        </p>
                        <button
                            v-if="picture"
                            type="button"
                            class="py-1 font-medium underline underline-offset-4"
                            @click="chosen ? clear() : (form.remove_avatar = true)"
                        >
                            {{ t('profile.photo.remove') }}
                        </button>
                    </div>
                </div>
                <TextField v-model="form.name" :label="t('auth.name')" autocomplete="given-name" :error="form.errors.name" />
                <TextField v-model="form.surname" :label="t('auth.surname')" autocomplete="family-name" :error="form.errors.surname" />
                <TextField v-model="email" :label="t('auth.email')" type="email" autocomplete="username" readonly />
                <button class="btn" :disabled="form.processing">{{ t('profile.save') }}</button>
            </form>

            <form class="quti space-y-6 p-5 sm:p-8" @submit.prevent="savePassword">
                <h2 class="flex items-center gap-3 text-2xl font-bold"><Icon name="lock" class="size-6 text-nil" />{{ t('profile.password') }}</h2>
                <TextField
                    v-model="secret.current_password"
                    :label="t('auth.password.current')"
                    type="password"
                    autocomplete="current-password"
                    :error="secret.errors.current_password"
                />
                <TextField
                    v-model="secret.password"
                    :label="t('auth.password.new')"
                    :hint="t('auth.password.hint')"
                    type="password"
                    minlength="8"
                    autocomplete="new-password"
                    :error="secret.errors.password"
                />
                <TextField v-model="secret.password_confirmation" :label="t('auth.password.repeat')" type="password" autocomplete="new-password" />
                <button class="btn" :disabled="secret.processing">{{ t('auth.password.save') }}</button>
            </form>
        </div>
    </div>
</template>
