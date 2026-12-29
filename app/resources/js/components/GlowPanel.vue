<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { isMoving } from '@/theme';

// Nurli hoshiyali tungi blok. Ekranda ko'rinmasa yoki harakat o'chirilgan bo'lsa, unga "tinch" sinfi qo'yiladi:
// ichidagi doimiy animatsiyalar shu sinf ostida to'xtatilsin.
const root = ref<HTMLElement>();
const isVisible = ref(false);
const observer = new IntersectionObserver(([entry]) => (isVisible.value = entry.isIntersecting));
onMounted(() => observer.observe(root.value!));
onBeforeUnmount(() => observer.disconnect());
</script>

<template>
    <!-- Blok ikkala rejimda ham tungi: "dark" sinfi ichidagi ranglarni ham shunga moslaydi. -->
    <section ref="root" class="nurli dark relative isolate overflow-hidden rounded-3xl p-[1.5px] text-white" :class="{ tinch: !isMoving || !isVisible }">
        <div class="hoshiya" aria-hidden="true" />
        <div class="ich relative isolate h-full overflow-hidden rounded-[calc(1.5rem-1.5px)]"><slot /></div>
    </section>
</template>

<style scoped>
.nurli {
    background: linear-gradient(135deg, #2f7dff, #1c3fa8 45%, #8a5cff);
    box-shadow: 0 24px 70px -30px #1c4dff;
}
.ich {
    background:
        radial-gradient(60% 90% at 0 0, #0d3aa8 0, transparent 60%), radial-gradient(45% 80% at 100% 100%, #3a22c4 0, transparent 70%),
        #040d3a;
}
/* Hoshiya bo'ylab aylanadigan nur. Faqat transform o'zgaradi, sahifa qayta chizilmaydi. */
.hoshiya {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 150%;
    aspect-ratio: 1;
    margin: -75% 0 0 -75%;
    background: conic-gradient(transparent 0 70%, #35e0ff 82%, #fff 86%, #a06bff 90%, transparent 100%);
    animation: aylanish 7s linear infinite;
}
.tinch .hoshiya {
    animation: none;
}
@media (prefers-reduced-motion: reduce) {
    .hoshiya {
        animation: none;
    }
}
@keyframes aylanish {
    to {
        rotate: 360deg;
    }
}
</style>
