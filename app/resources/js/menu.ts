import { nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';

/** Ochiladigan menyu. Shablonda butun blokda ref="root", ochuvchi tugmada ref="toggle" turadi, bandlari `li` ichidagi havola yoki tugma. */
export function useMenu() {
    const root = useTemplateRef<HTMLElement>('root');
    const toggle = useTemplateRef<HTMLButtonElement>('toggle');
    const isOpen = ref(false);

    const items = () => [...(root.value?.querySelectorAll<HTMLElement>('li > a, li > button') ?? [])];

    async function open() {
        isOpen.value = true;
        await nextTick();
        items()
            .find((item) => item.ariaCurrent === 'true')
            ?.focus();
    }

    function close() {
        if (!isOpen.value) return;
        isOpen.value = false;
        toggle.value?.focus();
    }

    function move(event: KeyboardEvent) {
        const all = items();
        const at = all.indexOf(document.activeElement as HTMLElement);
        const to = { ArrowDown: (at + 1) % all.length, ArrowUp: (at - 1 + all.length) % all.length, Home: 0, End: all.length - 1 }[event.key];
        if (to === undefined) return;
        event.preventDefault();
        all[to].focus();
    }

    function onFocusOut(event: FocusEvent) {
        if (event.relatedTarget && !root.value?.contains(event.relatedTarget as Node)) isOpen.value = false;
    }

    function onOutside(event: PointerEvent) {
        if (!root.value?.contains(event.target as Node)) isOpen.value = false;
    }

    onMounted(() => document.addEventListener('pointerdown', onOutside));
    onBeforeUnmount(() => document.removeEventListener('pointerdown', onOutside));

    return { isOpen, open, close, move, onFocusOut };
}
