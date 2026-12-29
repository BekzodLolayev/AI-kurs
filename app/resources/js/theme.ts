import { computed, ref, watch } from 'vue';

// Birinchi chizilishdan oldingi tanlov app.blade.php ichida, kalit nomi ikkalasida bir xil.
const KEY = 'mavzu';

function read(key: string): string | null {
    try {
        return localStorage.getItem(key);
    } catch {
        return null;
    }
}

function write(key: string, value: string) {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Xotira yopiq bo'lsa, tanlov shu sahifa ochiq turguncha ishlaydi.
    }
}

export const themes = ['system', 'light', 'dark'] as const;
export type Theme = (typeof themes)[number];

// Tanlov qilinmagan bo'lsa, sayt qurilmaning rejimiga ergashadi va u o'zgarsa, darhol o'zgaradi.
const saved = read(KEY);
export const theme = ref<Theme>(saved === 'light' || saved === 'dark' ? saved : 'system');
const night = matchMedia('(prefers-color-scheme: dark)');
const isNight = ref(night.matches);
night.addEventListener('change', () => (isNight.value = night.matches));

export const isDark = computed(() => (theme.value === 'system' ? isNight.value : theme.value === 'dark'));

watch(isDark, (dark) => {
    document.documentElement.classList.toggle('dark', dark);
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#040a24' : '#f4f7ff');
});

export function setTheme(value: Theme) {
    theme.value = value;
    write(KEY, value);
}

// Fon animatsiyasi faqat tizimda harakat kamaytirilgan bo'lsa to'xtaydi.
const still = matchMedia('(prefers-reduced-motion: reduce)');
export const isMoving = ref(!still.matches);
still.addEventListener('change', () => (isMoving.value = !still.matches));
