<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { t } from '@/lang';

/** Sayt sozlamasida Google kalitlari bo'lmasa, tugma chiqmaydi. */
defineProps<{ /** Kirgandan keyin shu kursga yoziladi. */ course?: string; /** Ostida "yoki email bilan" chizig'i. */ divider?: boolean }>();
const page = usePage();
</script>

<template>
    <div v-if="page.props.hasGoogle">
        <!-- Boshqa saytga olib o'tadi, shuning uchun Link emas. -->
        <a :href="course ? `/google?kurs=${course}` : '/google'" class="btn-2" :class="divider && 'w-full'">
            <svg viewBox="0 0 24 24" class="size-5 shrink-0" aria-hidden="true">
                <path fill="#4285F4" d="M23.500 12.270c0-.850-.080-1.660-.220-2.450H12v4.640h6.450a5.520 5.520 0 0 1-2.390 3.620v3h3.870c2.260-2.080 3.570-5.150 3.570-8.810Z" />
                <path fill="#34A853" d="M12 24c3.240 0 5.950-1.070 7.930-2.910l-3.870-3c-1.070.720-2.440 1.150-4.060 1.150-3.120 0-5.770-2.110-6.710-4.950H1.290v3.100A12 12 0 0 0 12 24Z" />
                <path fill="#FBBC05" d="M5.290 14.290a7.200 7.200 0 0 1 0-4.580v-3.100h-4a12 12 0 0 0 0 10.780l4-3.100Z" />
                <path fill="#EA4335" d="M12 4.770c1.760 0 3.340.610 4.590 1.800l3.440-3.440A12 12 0 0 0 1.290 6.610l4 3.100C6.230 6.870 8.880 4.770 12 4.770Z" />
            </svg>
            {{ t('auth.google') }}
        </a>
        <p v-if="divider" class="my-6 flex items-center gap-4 text-siyoh-2 before:h-px before:flex-1 before:bg-chiziq after:h-px after:flex-1 after:bg-chiziq">{{ t('auth.or') }}</p>
    </div>
</template>
