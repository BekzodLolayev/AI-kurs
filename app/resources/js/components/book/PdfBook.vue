<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue';
import BookFace from '@/components/book/BookFace.vue';
import BookPage from '@/components/book/BookPage.vue';
import { BACK, BLANK, fold, openPdf, outline, renderer, textIndex, type Doc, type Renderer, type Section } from '@/components/book/pdf';
import Icon from '@/components/Icon.vue';
import { t } from '@/lang';
import { isMoving } from '@/theme';

/**
 * PDF kitob: yopiq kitob muqovasi bilan turadi, keyin 3D varaqlanadi. Kompyuterda ikki bet, telefonda bitta.
 * Pastdagi panelda bo'limlar, qidiruv, betlar, kattalashtirish, aylantirib o'qish, to'liq ekran, ulashish va yuklab olish.
 * To'xtagan joy shu brauzerda eslab qolinadi.
 */
const props = defineProps<{ src: string; title: string; anchor: string }>();
const emit = defineEmits<{ close: [] }>();

type Spread = (number | null)[];
type Panel = 'contents' | 'thumbs' | 'search';

const root = useTemplateRef('root');
const stage = useTemplateRef('stage');
const state = ref<'loading' | 'ready' | 'error'>('loading');
const progress = ref(0);
const doc = shallowRef<Doc | null>(null);
const r = shallowRef<Renderer | null>(null);
const pages = ref(0);
const ratio = ref(0.707);
const toc = ref<Section[]>([]);

// ——— O'lchamlar ———
const stageW = ref(0);
const vh = ref(800);
const full = ref(false);
const mode = ref<'book' | 'scroll'>('book');
const wide = computed(() => stageW.value >= 720);
const spreadMode = computed(() => mode.value === 'book' && wide.value);
const maxH = computed(() => Math.max(260, vh.value - (full.value ? 175 : 200)));
const pageW = computed(() => {
    const avail = spreadMode.value ? (stageW.value - 32) / 2 : stageW.value - 8;
    return Math.max(120, Math.floor(Math.min(avail, maxH.value * ratio.value)));
});
const pageH = computed(() => Math.round(pageW.value / ratio.value));
const bookW = computed(() => (spreadMode.value ? pageW.value * 2 : pageW.value));

// ——— Betlar va juftliklar (spread): [[null,1],[2,3],…,[BACK,null]] yoki [[1],[2],…,[BACK]] ———
// Oxirgi betdan keyin kitob orqa muqovasi bilan yopiladi.
const spreads = computed<Spread[]>(() => {
    const n = pages.value;
    if (!n) return [];
    if (!spreadMode.value) return [...Array.from({ length: n }, (_, i) => [i + 1]), [BACK]];
    const out: Spread[] = [[null, 1]];
    for (let p = 2; p <= n; p += 2) out.push([p, p + 1 <= n ? p + 1 : BLANK]);
    return [...out, [BACK, null]];
});
const spreadOf = (n: number) => (spreadMode.value ? (n <= 1 ? 0 : Math.floor(n / 2)) : n - 1);
const idx = ref(0);
const cur = computed(() => spreads.value[idx.value] ?? []);
const real = computed(() => cur.value.filter((n): n is number => n !== null && n > 0));
const atBack = computed(() => mode.value === 'book' && cur.value[0] === BACK);
const atEnd = computed(() => (mode.value === 'scroll' ? scrollPage.value >= pages.value : idx.value >= spreads.value.length - 1));
const scrollPage = ref(1);
const page = computed(() => (mode.value === 'scroll' ? scrollPage.value : real.value[0] ?? (pages.value || 1)));
const pageLabel = computed(() => (mode.value === 'scroll' ? String(scrollPage.value) : real.value.join('–') || String(pages.value)));

// Rejim yoki o'lcham o'zgarsa — shu betning o'zida qoladi
let keep = 1;
watch([idx, scrollPage], () => { keep = atBack.value ? Infinity : page.value; });
watch(spreads, () => { idx.value = Math.min(spreadOf(keep), Math.max(0, spreads.value.length - 1)); });

// ——— Varaqlash (3D) ———
const DUR = 750;
interface Flip {
    dir: 1 | -1;
    to: number;
    p: number;
    drag: boolean;
}
const flip = ref<Flip | null>(null);
let flipTimer: ReturnType<typeof setTimeout> | undefined;
const faces = computed(() => {
    const f = flip.value;
    if (!f) return null;
    const a = cur.value;
    const b = spreads.value[f.to] ?? [];
    if (spreadMode.value) {
        return f.dir > 0
            ? { under: [a[0], b[1]], front: a[1], back: b[0], side: 'right' }
            : { under: [b[0], a[1]], front: a[0], back: b[1], side: 'left' };
    }
    return f.dir > 0 ? { under: [b[0]], front: a[0], back: null, side: 'single' } : { under: [a[0]], front: b[0], back: null, side: 'single-back' };
});
const under = computed<Spread>(() => faces.value?.under ?? cur.value);
const sheetStyle = computed(() => {
    const f = flip.value;
    const s = faces.value;
    if (!f || !s) return {};
    const deg = s.side === 'right' ? -180 * f.p : s.side === 'left' ? 180 * f.p : s.side === 'single' ? -180 * f.p : -180 * (1 - f.p);
    return {
        left: `${s.side === 'right' ? pageW.value : 0}px`,
        width: `${pageW.value}px`,
        height: `${pageH.value}px`,
        transformOrigin: s.side === 'left' ? 'right center' : 'left center',
        transform: `rotateY(${deg}deg)`,
        transition: f.drag ? 'none' : `transform ${DUR}ms cubic-bezier(.45,.05,.25,1)`,
    };
});
const shade = computed(() => (flip.value ? Math.sin(flip.value.p * Math.PI) * 0.45 : 0));
// Kitob markazda: muqova (faqat o'ng bet) yoki oxirgi bet (faqat chap bet) — yarim betga suriladi
const shift = computed(() => {
    if (!spreadMode.value) return 0;
    const s = spreads.value[flip.value?.to ?? idx.value] ?? [];
    return s[0] == null ? -pageW.value / 2 : s[1] == null ? pageW.value / 2 : 0;
});
// Kitob qalinligi: chap va o'ng tomondagi betlar soniga qarab
// Qirra faqat ostida bet turgan tomonda (varaqlash paytida ham): muqovaga yopilayotganda eski qirra izi qolmaydi
const edgeL = computed(() => {
    if (closedBack.value) return thick.value;
    const p = page.value;
    return spreadMode.value && under.value[0] ? Math.round(2 + 8 * ((p - 1) / Math.max(1, pages.value))) : 0;
});
const edgeR = computed(() => {
    const last = real.value.at(-1) ?? pages.value;
    if (!spreadMode.value || !under.value[1]) return 0;
    return idx.value === 0 ? thick.value : Math.round(2 + 8 * ((pages.value - last) / Math.max(1, pages.value)));
});

const endFlip = (done: boolean) => {
    clearTimeout(flipTimer);
    if (flip.value && done) idx.value = flip.value.to;
    flip.value = null;
};
const animate = (to1: boolean) => {
    const f = flip.value;
    if (!f) return;
    f.drag = false;
    requestAnimationFrame(() => requestAnimationFrame(() => {
        if (flip.value !== f) return;
        f.p = to1 ? 1 : 0;
        flipTimer = setTimeout(() => endFlip(to1), DUR + 30);
    }));
};
const turn = async (to: number) => {
    to = Math.max(0, Math.min(spreads.value.length - 1, to));
    if (flip.value) endFlip(true);
    if (to === idx.value) return;
    if (spreads.value[to][0] === BACK) zoom.value = 1;
    if (!isMoving.value || zoom.value > 1) { idx.value = to; return; }
    flip.value = { dir: to > idx.value ? 1 : -1, to, p: 0, drag: false };
    await nextTick();
    animate(true);
};
// Qo'shni betlarni oldindan tayyorlash: joriy juftlik ko'rsatilgach, keyingi (va oldingi) juftlik betlari orqada shu o'lchamda
// chizib qo'yiladi va brauzerda ochib (decode) qo'yiladi — varaqlanganda varaq darhol rasmi bilan ag'dariladi, bo'sh kelmaydi.
// Faqat qo'shni juftliklar (butun kitob emas); joriy betlar chizib bo'lingach, brauzer bo'sh paytida boshlanadi.
let warmTimer: ReturnType<typeof setTimeout> | undefined;
const warmed = new Set<string>();
const warm = (n: number, w: number) => {
    const key = `${n}@${Math.round(w)}`;
    if (warmed.has(key) || !r.value) return;
    warmed.add(key);
    r.value.image(n, w).then((url) => {
        const im = new Image();
        im.src = url;
        im.decode().catch(() => {});
    }).catch(() => warmed.delete(key));
};
watch([idx, pageW, state, mode], () => {
    clearTimeout(warmTimer);
    if (state.value !== 'ready' || mode.value !== 'book' || !r.value) return;
    const dpr = Math.min(2, window.devicePixelRatio || 1);
    const w = pageW.value * dpr;
    const run = () => {
        const near = [idx.value + 1, idx.value - 1, ...(spreadMode.value ? [] : [idx.value + 2])];
        for (const i of near) for (const n of spreads.value[i] ?? []) if (n && n > 0) warm(n, w);
    };
    // joriy betlar navbatda birinchi turishi uchun — biroz keyin, brauzer bo'sh paytida
    warmTimer = setTimeout(() => ('requestIdleCallback' in window ? requestIdleCallback(run, { timeout: 800 }) : run()), 350);
});

// Yopiq kitob (kompyuterda muqova): qiya turadi; ekranga kelganda muqova o'zi ochiladi
const closed = computed(() => state.value === 'ready' && spreadMode.value && mode.value === 'book' && idx.value === 0 && !flip.value && zoom.value === 1);
let autoOpen = true;
let openTimer: ReturnType<typeof setTimeout> | undefined;
function tryOpen() {
    if (!autoOpen || state.value !== 'ready' || !spreadMode.value || idx.value !== 0 || !isMoving.value) return;
    autoOpen = false;
    openTimer = setTimeout(() => { if (idx.value === 0 && !flip.value) turn(1); }, 900);
}
const closedBack = computed(() => state.value === 'ready' && spreadMode.value && atBack.value && !flip.value);
// Kitob qalinligi (yopiq holatda — betlar soniga qarab)
const thick = computed(() => Math.round(Math.min(22, 5 + pages.value * 0.18)));
const step = (by: 1 | -1) => {
    if (mode.value === 'scroll') return goPage(scrollPage.value + by);
    if (flip.value) endFlip(true); // tez bosilganda har bir bosish hisobga olinadi
    turn(idx.value + by);
};
const next = () => step(1);
const prev = () => step(-1);

const sbox = useTemplateRef('sbox');
function goPage(n: number, instant = false) {
    n = Math.max(1, Math.min(pages.value || 1, n));
    if (mode.value === 'scroll') {
        scrollPage.value = n;
        sbox.value?.scrollTo({ top: (n - 1) * (pageH.value + 16), behavior: instant || !isMoving.value ? 'auto' : 'smooth' });
        return;
    }
    if (instant) { endFlip(false); idx.value = spreadOf(n); return; }
    turn(spreadOf(n));
}
const toggleMode = () => {
    const at = page.value;
    if (flip.value) endFlip(true);
    zoom.value = 1;
    mode.value = mode.value === 'book' ? 'scroll' : 'book';
    nextTick(() => goPage(at, true));
};
const onScroll = () => {
    const el = sbox.value;
    if (el) scrollPage.value = Math.min(pages.value, Math.floor((el.scrollTop + el.clientHeight / 3) / (pageH.value + 16)) + 1);
};

// ——— Sudrab varaqlash (sichqoncha — bet chetidan, barmoq — istalgan joydan) ———
let drag: { x: number; y: number; zone: number; moved: boolean; id: number; el: HTMLElement } | null = null;
const zoneOf = (e: MouseEvent) => {
    const box = (e.currentTarget as HTMLElement).getBoundingClientRect();
    const x = e.clientX - box.left;
    const edge = Math.min(90, pageW.value * 0.2);
    return x < edge ? -1 : x > box.width - edge ? 1 : 0;
};
const onDbl = (e: MouseEvent) => { if (!zoneOf(e)) setZoom(2); };
const onDown = (e: PointerEvent) => {
    if (zoom.value > 1 || state.value !== 'ready' || e.button > 0) return;
    if ((e.target as HTMLElement).closest('a,button')) return;
    const zone = zoneOf(e);
    if (e.pointerType === 'mouse' && !zone) return; // o'rtada — matnni belgilash uchun
    drag = { x: e.clientX, y: e.clientY, zone, moved: false, id: e.pointerId, el: e.currentTarget as HTMLElement };
};
const onMove = (e: PointerEvent) => {
    if (!drag || e.pointerId !== drag.id) return;
    const dx = e.clientX - drag.x;
    const dy = e.clientY - drag.y;
    if (!drag.moved) {
        if (Math.abs(dx) < 10 || Math.abs(dx) < Math.abs(dy)) {
            if (Math.abs(dy) > 12) drag = null; // vertikal — sahifa aylantiriladi
            return;
        }
        const dir = dx < 0 ? 1 : -1;
        const to = idx.value + dir;
        if (to < 0 || to >= spreads.value.length || !isMoving.value) { drag = null; return; }
        if (flip.value) endFlip(true);
        drag.moved = true;
        drag.el.setPointerCapture(e.pointerId);
        flip.value = { dir, to: idx.value + dir, p: 0, drag: true };
    }
    if (flip.value) flip.value.p = Math.max(0, Math.min(1, (flip.value.dir > 0 ? -dx : dx) / (pageW.value * (spreadMode.value ? 1.5 : 1.1))));
};
const onUp = (e: PointerEvent) => {
    if (!drag || e.pointerId !== drag.id) return;
    const d = drag;
    drag = null;
    if (d.moved && flip.value) { animate(flip.value.p > 0.22); return; }
    if (!d.moved && d.zone && e.pointerType === 'mouse') (d.zone > 0 ? next() : prev());
};

// ——— Kattalashtirish ———
const zoom = ref(1);
const ZMAX = 4;
const setZoom = (z: number) => {
    z = Math.round(Math.max(1, Math.min(ZMAX, z)) * 4) / 4;
    if (z > 1 && flip.value) endFlip(true);
    if (z > 1 && mode.value === 'scroll') mode.value = 'book';
    if (z > 1 && atBack.value) idx.value--;
    zoom.value = z;
};
const zbox = useTemplateRef('zbox');
let pan: { x: number; y: number; l: number; t: number } | null = null;
const pinch = new Map<number, PointerEvent>();
let pinch0: { d: number; z: number } | null = null;
const onZoomDown = (e: PointerEvent) => {
    if (e.pointerType === 'mouse' && e.button === 0 && zbox.value) {
        pan = { x: e.clientX, y: e.clientY, l: zbox.value.scrollLeft, t: zbox.value.scrollTop };
        zbox.value.setPointerCapture(e.pointerId);
    }
};
const onZoomMove = (e: PointerEvent) => {
    if (pan && zbox.value) {
        zbox.value.scrollLeft = pan.l - (e.clientX - pan.x);
        zbox.value.scrollTop = pan.t - (e.clientY - pan.y);
    }
};
const onZoomUp = () => { pan = null; };
// Ikki barmoq — kattalashtirish (kitob va kattalashtirilgan ko'rinishda)
const onTouch = (e: PointerEvent) => {
    if (e.pointerType !== 'touch') return;
    if (e.type === 'pointerdown') pinch.set(e.pointerId, e);
    else if (e.type === 'pointermove' && pinch.has(e.pointerId)) pinch.set(e.pointerId, e);
    else { pinch.delete(e.pointerId); if (pinch.size < 2) pinch0 = null; return; }
    if (pinch.size === 2) {
        const [a, b] = [...pinch.values()];
        const d = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
        if (!pinch0) { pinch0 = { d, z: zoom.value }; drag = null; if (flip.value?.drag) endFlip(false); }
        else setZoom(pinch0.z * (d / pinch0.d));
    }
};
const onWheel = (e: WheelEvent) => {
    if (!e.ctrlKey) return;
    e.preventDefault();
    setZoom(zoom.value * (e.deltaY < 0 ? 1.15 : 0.87));
};

// ——— Panel: mundarija, betlar, qidiruv ———
const panel = ref<Panel | null>(null);
// Bo'limlar va qidiruv — kitob ustidagi oynada
// Betlar (kichik rasmlar) — joriy bet o'rtada
const tbox = useTemplateRef('tbox');
const isCur = (n: number) => (mode.value === 'scroll' ? n === page.value : cur.value.includes(n));
const openPanel = (p: Panel) => {
    if (p === 'thumbs') {
        nextTick(() => {
            const box = tbox.value;
            const el = box?.querySelector<HTMLElement>('[aria-current="true"]');
            if (box && el) box.scrollTop = el.offsetTop - box.clientHeight / 2 + el.clientHeight / 2;
        });
    }
    panel.value = panel.value === p ? null : p;
    if (panel.value === 'search') nextTick(() => qInput.value?.focus());
};
const pick = (n: number) => {
    goPage(n);
    panel.value = null;
};
// Hozirgi bo'lim (mundarijada ajratiladi)
const section = computed(() => {
    let s: Section | null = null;
    for (const it of toc.value) if (it.page <= page.value) s = it;
    return s;
});

const qInput = useTemplateRef('qInput');
const q = ref('');
const active = ref('');
const results = ref<{ page: number; snippet: string }[]>([]);
const searching = ref(false);
const hit = ref(0);
let getText: ReturnType<typeof textIndex> | null = null;
const search = async () => {
    const query = q.value.trim();
    active.value = query;
    results.value = [];
    hit.value = 0;
    if (query.length < 2 || !doc.value) return;
    searching.value = true;
    getText ??= textIndex(doc.value);
    const fq = fold(query);
    const raw = query.toLowerCase();
    for (let n = 1; n <= pages.value && active.value === query; n++) {
        const text = await getText(n).catch(() => '');
        if (!fold(text).includes(fq)) continue;
        const at = text.toLowerCase().indexOf(raw);
        const from = Math.max(0, at - 40);
        const snippet = at >= 0 ? (from ? '…' : '') + text.slice(from, at + raw.length + 60).replace(/\s+/g, ' ').trim() + '…' : text.slice(0, 90).replace(/\s+/g, ' ') + '…';
        results.value.push({ page: n, snippet });
        if (results.value.length === 1) goPage(n);
    }
    if (active.value === query) searching.value = false;
};
// ——— To'liq ekran, boshqaruvni yashirish ———
const controls = ref(true);
let idle: ReturnType<typeof setTimeout> | undefined;
const wake = () => {
    controls.value = true;
    clearTimeout(idle);
    if (full.value) idle = setTimeout(() => { if (!panel.value) controls.value = false; }, 2600);
};
const toggleFull = async () => {
    const el = root.value;
    if (full.value) {
        if (document.fullscreenElement) await document.exitFullscreen().catch(() => {});
        full.value = false;
    } else {
        if (el?.requestFullscreen) await el.requestFullscreen().catch(() => {});
        full.value = true; // API yo'q (iPhone) — CSS bilan butun ekran
    }
    wake();
};
const onFsChange = () => { if (!document.fullscreenElement && full.value) full.value = false; };

// ——— Ulashish, eslab qolish ———
const toast = ref<string | null>(null);
let toastTimer: ReturnType<typeof setTimeout> | undefined;
const say = (text: string) => { toast.value = text; clearTimeout(toastTimer); toastTimer = setTimeout(() => { toast.value = null; }, 2400); };
const share = async () => {
    const url = `${location.origin}${location.pathname}${location.search}#${props.anchor}-${page.value}`;
    try {
        if ('share' in navigator && matchMedia('(pointer: coarse)').matches) { await navigator.share({ title: props.title, url }); return; }
        await navigator.clipboard.writeText(url);
        say(t('book.copied'));
    } catch { /* bekor qilindi */ }
};
const storeKey = `kitob:${props.anchor}`;
const resume = ref(0);
let saveTimer: ReturnType<typeof setTimeout> | undefined;
watch([page, atBack], ([p, isDone]) => {
    if (state.value !== 'ready') return;
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
        try { if (p > 1 && !isDone) localStorage.setItem(storeKey, String(p)); else localStorage.removeItem(storeKey); } catch { /* yo'q */ }
    }, 600);
    if (resume.value && p > 1) resume.value = 0;
});

// ——— Yuklash ———
const load = async () => {
    try {
        const d = await openPdf(props.src, (p) => { progress.value = p; });
        if (!alive) return void d.loadingTask.destroy();
        const p1 = await d.getPage(1);
        const v = p1.getViewport({ scale: 1 });
        ratio.value = v.width / v.height;
        doc.value = d;
        r.value = renderer(d);
        pages.value = d.numPages;
        state.value = 'ready';

        const m = location.hash.match(new RegExp(`^#${props.anchor}-(\\d+)$`));
        if (m) {
            await nextTick();
            goPage(+m[1], true);
            // Kitob yopilib qayta ochilsa yoki sahifa yangilansa, oxirgi o'qilgan bet muhimroq.
            history.replaceState(history.state, '', location.pathname + location.search);
        } else {
            let saved = 0;
            try { saved = Number(localStorage.getItem(storeKey)) || 0; } catch { /* yo'q */ }
            if (saved > 2 && saved <= pages.value) resume.value = saved;
        }
        if (m || resume.value) autoOpen = false;
        tryOpen();
        void outline(d).then((o) => { toc.value = o; });
    } catch {
        state.value = 'error';
    }
};

// ——— Klaviatura ———
const onKey = (e: KeyboardEvent) => {
    if (state.value !== 'ready' || e.defaultPrevented || e.altKey || e.metaKey || e.ctrlKey) return;
    if ((e.target as HTMLElement).closest('input')) return;
    const k = e.key;
    if (k === 'ArrowRight' || k === 'PageDown') next();
    else if (k === 'ArrowLeft' || k === 'PageUp') prev();
    else if (k === 'Home') goPage(1);
    else if (k === 'End') goPage(pages.value);
    else if (k === '+' || k === '=') setZoom(zoom.value + 0.5);
    else if (k === '-') setZoom(zoom.value - 0.5);
    else return;
    e.preventDefault();
};

/** Esc: avval ochiq oyna, kattalashtirish yoki to'liq ekran yopiladi. */
const back = (): boolean => {
    if (panel.value) panel.value = null;
    else if (zoom.value > 1) setZoom(1);
    else if (full.value) full.value = false;
    else return false;
    return true;
};
defineExpose({ back });

let ro: ResizeObserver | null = null;
let alive = true;
const vw = ref(1280);
const onResize = () => { vh.value = window.innerHeight; vw.value = window.innerWidth; };
// «Betlar» — faqat to'liq ekranda, chapda yon ustun: keng ekranda kitob o'ngga suriladi (ustun kitobni yopmaydi)
const side = computed(() => panel.value === 'thumbs');
const sideDock = computed(() => side.value && vw.value >= 768);
const thumbW = computed(() => (vw.value >= 768 ? 148 : 112));
// Ustun ochiq bo'lsa — joriy bet ko'rinib tursin
watch(page, () => {
    if (!side.value) return;
    nextTick(() => {
        const box = tbox.value;
        const el = box?.querySelector<HTMLElement>('[aria-current="true"]');
        if (box && el && (el.offsetTop < box.scrollTop || el.offsetTop + el.clientHeight > box.scrollTop + box.clientHeight)) {
            box.scrollTo({ top: el.offsetTop - 8, behavior: isMoving.value ? 'smooth' : 'auto' });
        }
    });
});
onMounted(() => {
    vh.value = window.innerHeight;
    vw.value = window.innerWidth;
    ro = new ResizeObserver(([e]) => { stageW.value = e.contentRect.width; });
    ro.observe(stage.value!);
    void load();
    window.addEventListener('resize', onResize);
    document.addEventListener('keydown', onKey);
    document.addEventListener('fullscreenchange', onFsChange);
});
onBeforeUnmount(() => {
    clearTimeout(warmTimer);
    alive = false;
    ro?.disconnect();
    clearTimeout(openTimer);
    window.removeEventListener('resize', onResize);
    document.removeEventListener('keydown', onKey);
    document.removeEventListener('fullscreenchange', onFsChange);
    clearTimeout(flipTimer); clearTimeout(idle); clearTimeout(toastTimer); clearTimeout(saveTimer);
    r.value?.destroy();
});
watch(full, (v) => {
    if (!v) {
        controls.value = true;
        clearTimeout(idle);
        // «Betlar» ustuni — faqat to'liq ekranda
        if (panel.value === 'thumbs') panel.value = null;
    }
});
</script>

<template>
    <div
        ref="root"
        class="book-reader relative"
        :class="full && 'book-reader-full'"
        role="region"
        :aria-label="title"
        @pointermove="full && wake()"
    >
            <div class="book-main">
                <div ref="stage" class="book-stage relative flex items-center justify-center" :style="{ minHeight: `${Math.min(maxH, 560) + 70}px`, paddingLeft: sideDock ? '14rem' : undefined }">
                    <div v-if="state === 'loading'" class="flex flex-col items-center gap-4" role="status">
                        <div class="book-skel-cover rounded-sm" :style="{ height: `${Math.min(maxH, 500)}px`, aspectRatio: '0.707' }" />
                        <p class="text-sm text-siyoh-2">{{ t('book.loading') }}<span v-if="progress" class="tabular-nums"> {{ Math.round(progress * 100) }}%</span></p>
                    </div>

                    <div v-else-if="state === 'error'" class="max-w-md text-center" role="alert">
                        <Icon name="book" class="size-10 mx-auto mb-3 text-siyoh-2" />
                        <p class="font-semibold">{{ t('book.error') }}</p>
                        <a :href="src" download class="btn mt-5"><Icon name="download" class="size-4.5" />{{ t('book.download') }}</a>
                    </div>

                    <div v-else-if="mode === 'scroll' && r && doc" ref="sbox" class="book-scroll overflow-y-auto overscroll-contain" :style="{ height: `${maxH}px`, width: `${pageW + 24}px`, maxWidth: '100%' }" @scroll.passive="onScroll">
                        <div class="flex flex-col items-center gap-4 py-1">
                            <BookPage v-for="n in pages" :key="n" :r="r" :doc="doc" :n="n" :width="pageW" :height="pageH" lazy interactive
                                      :query="active" :alt="t('book.page_n', { n })" class="book-shadow" @goto="goPage" />
                        </div>
                    </div>

                    <div v-else-if="zoom > 1 && r && doc" ref="zbox" class="book-zoom w-full cursor-grab overflow-auto overscroll-contain active:cursor-grabbing"
                         :style="{ height: `${pageH}px` }"
                         @pointerdown="onZoomDown($event); onTouch($event)" @pointermove="onZoomMove($event); onTouch($event)"
                         @pointerup="onZoomUp(); onTouch($event)" @pointercancel="onZoomUp(); onTouch($event)"
                         @wheel="onWheel" @dblclick="setZoom(1)">
                        <div class="mx-auto flex w-max p-3">
                            <BookPage v-for="n in real" :key="n" :r="r" :doc="doc" :n="n" :width="pageW * zoom" :height="pageH * zoom"
                                      :query="active" :alt="t('book.page_n', { n })" class="book-shadow" />
                        </div>
                    </div>

                    <!-- Stol ustidagi kitob -->
                    <div v-else-if="r && doc" class="book-desk" :class="{ 'is-closed': closed, 'is-closed-back': closedBack }">
                        <div class="book-tilt">
                            <div class="book-scene relative" :style="{ width: `${bookW}px`, height: `${pageH}px`, transform: `translateX(${shift}px)` }"
                                 @pointerdown="onDown($event); onTouch($event)" @pointermove="onMove($event); onTouch($event)"
                                 @pointerup="onUp($event); onTouch($event)" @pointercancel="onUp($event); onTouch($event)"
                                 @wheel="onWheel" @dblclick="onDbl">
                                <!-- Muqova kartoni (to'q fon) yo'q: betlar va bet qirralari o'zi ko'rinadi -->
                                <div v-if="edgeL" class="book-edge book-edge-l" :style="{ width: `${edgeL}px` }" aria-hidden="true" />
                                <div v-if="edgeR" class="book-edge book-edge-r" :style="{ width: `${edgeR}px` }" aria-hidden="true" />
                                <div v-for="(n, i) in under" :key="`u${i}`" class="absolute top-0" :style="{ left: `${i * pageW}px` }">
                                    <template v-if="n">
                                        <BookFace :r="r" :doc="doc" :n="n" :width="pageW" :height="pageH" :interactive="!flip && !closed" :query="active"
                                                  :alt="t('book.page_n', { n })" class="book-shadow" @goto="goPage" />
                                        <div v-if="(closed && n === 1) || closedBack" class="book-sheen pointer-events-none absolute inset-0" aria-hidden="true" />
                                    </template>
                                </div>
                                <div v-if="spreadMode && under[0] && under[1]" class="book-spine pointer-events-none absolute top-0 h-full" :style="{ left: `${pageW - 40}px` }" aria-hidden="true" />
                                <div v-if="flip && faces" class="book-sheet absolute top-0" :style="sheetStyle" aria-hidden="true">
                                    <div class="book-face">
                                        <BookFace :r="r" :doc="doc" :n="faces.front" :width="pageW" :height="pageH" />
                                        <div class="absolute inset-0" :style="{ opacity: shade, background: faces.side === 'left' ? 'linear-gradient(to left, rgb(0 0 0 / .5), transparent 70%)' : 'linear-gradient(to right, rgb(0 0 0 / .5), transparent 70%)' }" />
                                    </div>
                                    <div class="book-face book-face-back">
                                        <BookFace :r="r" :doc="doc" :n="faces.back" :width="pageW" :height="pageH" />
                                        <div class="absolute inset-0" :style="{ opacity: shade, background: faces.side === 'left' ? 'linear-gradient(to right, rgb(0 0 0 / .5), transparent 70%)' : 'linear-gradient(to left, rgb(0 0 0 / .5), transparent 70%)' }" />
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="book-floor" :style="{ width: `${(shift ? pageW : bookW) * 0.92}px` }" aria-hidden="true" />
                        <button v-if="closed || closedBack" type="button" class="book-open-hint" @click="turn(closed ? 1 : idx - 1)">{{ t('book.open_book') }}</button>
                    </div>

                    <button v-if="state !== 'ready'" type="button" class="book-btn absolute top-0 right-0 z-20" :aria-label="t('book.close')" @click="emit('close')"><Icon name="close" class="size-6" /></button>

                    <div v-if="resume" class="book-pill absolute top-2 left-1/2 z-20 flex -translate-x-1/2 items-center w-max max-w-full gap-2 py-1.5 pr-1.5 pl-4 text-sm">
                        <span>{{ t('book.resume', { n: resume }) }}</span>
                        <button type="button" class="shrink-0 rounded-full bg-white px-3 py-1 font-bold text-[#0d1a3a] hover:bg-[#dfe8ff]" @click="goPage(resume); resume = 0">{{ t('book.resume_go') }}</button>
                        <button type="button" class="grid size-7 shrink-0 place-items-center rounded-full hover:bg-white/15" :aria-label="t('book.close')" @click="resume = 0"><Icon name="close" class="size-4" /></button>
                    </div>
                    <div v-if="toast" class="book-pill absolute top-2 left-1/2 z-20 -translate-x-1/2 px-4 py-2 text-sm" role="status">{{ toast }}</div>

                    <!-- Oyna: bo'limlar / betlar / qidiruv -->
                    <aside v-if="panel" class="book-panel absolute top-2 bottom-2 left-2 z-30 flex flex-col overflow-hidden rounded-2xl" :class="side ? 'w-[12.75rem] max-sm:w-[9.5rem]' : 'right-2'">
                        <div class="flex items-center gap-1 border-b border-chiziq p-2">
                            <p v-if="panel === 'contents'" class="px-2 font-bold">{{ t('book.sections') }}</p>
                            <p v-else-if="panel === 'thumbs'" class="px-2 text-sm font-bold tracking-wide uppercase">{{ t('book.thumbs') }}</p>
                            <form v-else class="flex flex-1 items-center gap-1" role="search" @submit.prevent="search">
                                <Icon name="search" class="size-4.5 ml-2 shrink-0 text-siyoh-2" />
                                <input ref="qInput" v-model="q" type="search" class="min-w-0 flex-1 bg-transparent px-1 py-1.5 outline-none" :placeholder="t('book.search_placeholder')" :aria-label="t('book.search')" />
                            </form>
                            <button type="button" class="ml-auto grid size-9 shrink-0 place-items-center rounded-full hover:bg-sirt" :aria-label="t('book.close')" @click="panel = null"><Icon name="close" class="size-4.5" /></button>
                        </div>
                        <div ref="tbox" class="relative flex-1 overflow-y-auto overscroll-contain p-2">
                            <div v-if="panel === 'thumbs' && r && doc" class="flex flex-col gap-2">
                                <button v-for="n in pages" :key="n" type="button" class="book-thumb relative" :aria-current="isCur(n) ? 'true' : undefined" :aria-label="t('book.page_n', { n })" @click="goPage(n)">
                                    <BookPage :r="r" :doc="doc" :n="n" :width="thumbW" :height="Math.round(thumbW / ratio)" lazy :quality="1.5" />
                                    <span class="book-thumb-n">{{ n }}</span>
                                </button>
                            </div>
                            <ul v-else-if="panel === 'contents'">
                                <li v-for="(it, i) in toc" :key="i">
                                    <button type="button" class="book-row book-row-light" :style="{ paddingLeft: `${0.75 + it.depth}rem` }" :aria-current="it === section ? 'true' : undefined" @click="pick(it.page)">
                                        <span class="line-clamp-2 flex-1">{{ it.title }}</span><span class="text-xs text-siyoh-2 tabular-nums">{{ it.page }}</span>
                                    </button>
                                </li>
                            </ul>
                            <template v-else>
                                <p v-if="active" class="px-2 pb-2 text-sm text-siyoh-2" aria-live="polite">{{ searching ? t('book.searching') : results.length ? t('book.found', { n: results.length }) : t('book.not_found') }}</p>
                                <ul>
                                    <li v-for="(res, i) in results" :key="res.page">
                                        <button type="button" class="book-row book-row-light items-start" :aria-current="i === hit ? 'true' : undefined" @click="hit = i; pick(res.page)">
                                            <span class="w-8 shrink-0 text-xs font-bold text-signal tabular-nums">{{ res.page }}</span><span class="flex-1 text-sm">{{ res.snippet }}</span>
                                        </button>
                                    </li>
                                </ul>
                            </template>
                        </div>
                    </aside>
                </div>

                <template v-if="state === 'ready'">
                    <!-- Boshqaruv -->
                    <div class="book-controls" :class="!controls && 'book-hidden'">
                        <div class="book-bar mx-auto flex w-max max-w-full items-center gap-0.5 rounded-full p-1">
                            <button v-if="toc.length" type="button" class="book-btn" :aria-pressed="panel === 'contents'" :aria-label="t('book.sections')" :title="t('book.sections')" @click="openPanel('contents')"><Icon name="list" class="size-5" /></button>
                            <button v-if="full" type="button" class="book-btn" :aria-pressed="panel === 'thumbs'" :aria-label="t('book.thumbs')" :title="t('book.thumbs')" @click="openPanel('thumbs')"><Icon name="grid" class="size-5" /></button>
                            <button type="button" class="book-btn" :aria-pressed="panel === 'search'" :aria-label="t('book.search')" :title="t('book.search')" @click="openPanel('search')"><Icon name="search" class="size-5" /></button>
                            <span class="book-sep" aria-hidden="true" />
                            <button type="button" class="book-btn" :disabled="mode === 'scroll' ? page <= 1 : idx === 0" :aria-label="t('book.prev')" :title="t('book.prev')" @click="prev"><Icon name="prev" class="size-5" /></button>
                            <span class="px-1.5 text-sm font-semibold whitespace-nowrap tabular-nums" aria-live="polite">
                                <span class="sr-only">{{ `${t('book.page')} ` }}</span>{{ pageLabel }} <span class="text-white/60">/ {{ pages }}</span>
                            </span>
                            <button type="button" class="book-btn" :disabled="atEnd" :aria-label="t('book.next')" :title="t('book.next')" @click="next"><Icon name="next" class="size-5" /></button>
                            <span class="book-sep book-zoom-sep" aria-hidden="true" />
                            <button type="button" class="book-btn max-sm:hidden" :disabled="zoom <= 1" :aria-label="t('book.zoom_out')" :title="t('book.zoom_out')" @click="setZoom(zoom - 0.5)"><Icon name="zoomOut" class="size-5" /></button>
                            <button type="button" class="hidden w-12 text-center text-xs font-semibold tabular-nums sm:block" :title="t('book.zoom_reset')" @click="setZoom(1)">{{ Math.round(zoom * 100) }}%</button>
                            <button type="button" class="book-btn max-sm:hidden" :disabled="zoom >= 4" :aria-label="t('book.zoom_in')" :title="t('book.zoom_in')" @click="setZoom(zoom + 0.5)"><Icon name="zoomIn" class="size-5" /></button>
                            <span class="book-sep" aria-hidden="true" />
                            <button type="button" class="book-btn" :aria-label="mode === 'book' ? t('book.mode_scroll') : t('book.mode_book')" :title="mode === 'book' ? t('book.mode_scroll') : t('book.mode_book')" @click="toggleMode">
                                <Icon v-if="mode === 'book'" name="scroll" class="size-5" /><Icon v-else name="book" class="size-5" />
                            </button>
                            <button type="button" class="book-btn" :aria-label="full ? t('book.exit_fullscreen') : t('book.fullscreen')" :title="full ? t('book.exit_fullscreen') : t('book.fullscreen')" @click="toggleFull">
                                <Icon v-if="full" name="minimize" class="size-5" /><Icon v-else name="maximize" class="size-5" />
                            </button>
                            <button type="button" class="book-btn max-sm:hidden" :aria-label="t('book.share')" :title="t('book.share')" @click="share"><Icon name="share" class="size-5" /></button>
                            <a :href="src" download class="book-btn book-dl" :aria-label="t('book.download')" :title="t('book.download')"><Icon name="download" class="size-5" /></a>
                            <template v-if="!full">
                                <span class="book-sep" aria-hidden="true" />
                                <button type="button" class="book-btn" :aria-label="t('book.close')" :title="t('book.close')" @click="emit('close')"><Icon name="close" class="size-5" /></button>
                            </template>
                        </div>
                    </div>

                </template>
            </div>
    </div>
</template>

<style>
@layer components {
.book-reader-full { position: fixed; inset: 0; z-index: 100; overflow: auto; background: radial-gradient(60rem 40rem at 50% 40%, var(--shula), var(--fon)); padding: 1rem; color: #fff; }

/* Stol ustidagi kitob */
.book-stage { padding: 1.5rem 0 2.75rem; }
.book-desk { position: relative; perspective: 1800px; }
.book-tilt { transform-style: preserve-3d; transition: transform 1s cubic-bezier(.3,.1,.2,1); }
.book-desk.is-closed .book-tilt { transform: rotateX(9deg) rotateY(-20deg); }
.book-desk.is-closed:hover .book-tilt { transform: rotateX(5deg) rotateY(-9deg) translateY(-6px); }
.book-desk.is-closed-back .book-tilt { transform: rotateX(9deg) rotateY(20deg); }
.book-desk.is-closed-back:hover .book-tilt { transform: rotateX(5deg) rotateY(9deg) translateY(-6px); }
.book-back .book-page > * { filter: blur(28px); scale: 1.35; }
.book-scene { perspective: 2400px; transition: transform 0.75s cubic-bezier(.45,.05,.25,1); touch-action: pan-y; }
.book-floor { position: absolute; left: 50%; bottom: -1.75rem; height: 2.25rem; margin-left: 0; translate: -50% 0; border-radius: 50%; background: radial-gradient(ellipse at center, rgb(53 160 255 / 0.4), transparent 70%); filter: blur(8px); pointer-events: none; transition: width 0.75s, transform 0.75s; }
.book-shadow, .book-scene .book-page { box-shadow: 0 1px 2px rgb(0 0 0 / 0.12), 0 14px 30px -18px rgb(0 0 0 / 0.55); }
.book-sheen { background: linear-gradient(115deg, transparent 30%, rgb(255 255 255 / 0.22) 45%, transparent 60%) -150% 0 / 250% 100% no-repeat; }
.book-desk:is(.is-closed, .is-closed-back):hover .book-sheen { animation: book-sheen 1.4s ease forwards; }
@keyframes book-sheen { to { background-position: 150% 0; } }
.book-open-hint { position: absolute; left: 50%; bottom: -2.6rem; translate: -50% 0; border-radius: 999px; padding: 0.45rem 1.2rem; font-size: 0.875rem; font-weight: 700; color: #fff; background: linear-gradient(100deg, #1274e0, #2450e6 55%, #5b35d8); box-shadow: 0 0 24px -4px #2f8dff; white-space: nowrap; }
.book-open-hint:hover { box-shadow: 0 0 34px 0 #35a0ff; }
.book-sheet { transform-style: preserve-3d; z-index: 5; will-change: transform; }
.book-face { position: absolute; inset: 0; backface-visibility: hidden; -webkit-backface-visibility: hidden; overflow: hidden; }
.book-face-back { transform: rotateY(180deg); }
.book-spine { width: 80px; z-index: 4; background: linear-gradient(to right, transparent 0%, rgb(0 0 0 / 0.04) 30%, rgb(0 0 0 / 0.24) 49%, rgb(255 255 255 / 0.16) 51%, rgb(0 0 0 / 0.05) 70%, transparent 100%); }
.book-edge { position: absolute; top: 3px; bottom: 3px; background: repeating-linear-gradient(90deg, #ddd6c8 0 1px, #faf7f0 1px 3px); }
.book-edge-l { right: 100%; border-radius: 3px 0 0 3px; }
.book-edge-r { left: 100%; border-radius: 0 3px 3px 0; }
.book-skel, .book-skel-cover { background: linear-gradient(100deg, rgb(61 139 255 / 0.08) 30%, rgb(61 139 255 / 0.18) 50%, rgb(61 139 255 / 0.08) 70%) 0 0 / 300% 100%; animation: book-shimmer 1.6s linear infinite; }
.book-page .book-skel { background-color: #f3f1ec; background-image: linear-gradient(100deg, transparent 30%, rgb(255 255 255 / 0.7) 50%, transparent 70%); }
@keyframes book-shimmer { to { background-position: -300% 0; } }

/* Boshqaruv va tasma */
.book-pill { border-radius: 999px; background: rgb(4 10 36 / 0.72); backdrop-filter: blur(12px); box-shadow: 0 10px 30px -10px rgb(0 0 0 / 0.5); }
.book-controls { margin-top: 0.75rem; transition: opacity 0.3s, transform 0.3s; }
.book-bar { color: #fff; background: rgb(8 22 69 / 0.92); backdrop-filter: blur(14px); box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.1), 0 14px 34px -14px rgb(4 10 36 / 0.6); overflow-x: auto; scrollbar-width: none; }
.book-btn { display: grid; place-items: center; width: 2.5rem; height: 2.5rem; flex-shrink: 0; border-radius: 999px; transition: background 0.15s; }
.book-btn:hover:not(:disabled), .book-btn[aria-pressed='true'] { background: rgb(255 255 255 / 0.16); }
.book-btn:disabled { opacity: 0.35; cursor: default; }
.book-sep { width: 1px; height: 1.25rem; margin: 0 0.25rem; background: rgb(255 255 255 / 0.18); flex-shrink: 0; }
@media (max-width: 639px) { .book-btn { width: 2.2rem; height: 2.2rem; } .book-sep { margin: 0 0.1rem; } .book-bar .book-zoom-sep { display: none; } }
@media (max-width: 420px) { .book-btn { width: 2rem; } .book-bar .book-sep, .book-bar .book-dl { display: none; } }
.book-hidden { opacity: 0; pointer-events: none; }
.book-row { display: flex; width: 100%; gap: 0.75rem; border-radius: 0.6rem; padding: 0.5rem 0.75rem; text-align: left; font-size: 0.9rem; }
.book-row:hover { background: rgb(255 255 255 / 0.1); }
.book-row[aria-current='true'] { background: rgb(255 160 77 / 0.25); box-shadow: inset 3px 0 0 var(--signal); }
.book-panel { background: var(--karta); color: var(--siyoh); box-shadow: 0 24px 60px -20px rgb(0 0 0 / 0.55), inset 0 0 0 1px var(--chiziq); }
.book-thumb { border-radius: 0.5rem; padding: 0.35rem; color: var(--siyoh-2); }
.book-thumb-n { position: absolute; right: 0.7rem; bottom: 0.7rem; min-width: 1.5rem; border-radius: 0.3rem; padding: 0.1rem 0.35rem; font-size: 0.75rem; font-weight: 700; text-align: center; color: #fff; background: rgb(8 22 69 / 0.75); font-variant-numeric: tabular-nums; }
.book-thumb .book-page { margin: 0 auto; box-shadow: 0 2px 8px -2px rgb(0 0 0 / 0.3); }
.book-thumb:hover { background: rgb(61 139 255 / 0.1); }
.book-thumb[aria-current='true'] { background: rgb(255 160 77 / 0.22); color: var(--siyoh); font-weight: 700; }
.book-row-light:hover { background: rgb(61 139 255 / 0.1); }
.book-row-light[aria-current='true'] { background: rgb(255 160 77 / 0.18); }
.book-link { position: absolute; z-index: 3; cursor: pointer; border-radius: 2px; }
.book-link:hover, .book-link:focus-visible { background: rgb(61 139 255 / 0.15); outline: 2px solid rgb(61 139 255 / 0.5); }
.book-zoom, .book-scroll { scrollbar-color: rgb(61 139 255 / 0.4) transparent; }
.book-reader input[type='search']::-webkit-search-cancel-button { display: none; }
/* pdf.js matn qatlami (belgilab nusxalash, qidiruv) */
.book-reader .textLayer { position: absolute; inset: 0; overflow: clip; opacity: 1; line-height: 1; text-align: initial; transform-origin: 0 0; z-index: 2; --min-font-size: 1; --text-scale-factor: calc(var(--total-scale-factor) * var(--min-font-size)); --min-font-size-inv: calc(1 / var(--min-font-size)); }
.book-reader .textLayer :is(span, br) { color: transparent; position: absolute; white-space: pre; cursor: text; transform-origin: 0% 0%; }
.book-reader .textLayer > :not(.markedContent), .book-reader .textLayer .markedContent span:not(.markedContent) { z-index: 1; --font-height: 0; font-size: calc(var(--text-scale-factor) * var(--font-height)); --scale-x: 1; --rotate: 0deg; transform: rotate(var(--rotate)) scaleX(var(--scale-x)) scale(var(--min-font-size-inv)); }
.book-reader .textLayer .markedContent { display: contents; }
.book-reader .textLayer ::selection { background: rgb(61 139 255 / 0.3); }
.book-reader .textLayer br::selection { background: transparent; }
.book-reader .textLayer .endOfContent { display: block; position: absolute; inset: 100% 0 0; z-index: 0; cursor: default; user-select: none; }
.book-reader .textLayer.selecting .endOfContent { top: 0; }
.book-reader .textLayer .book-hit { background: rgb(255 160 77 / 0.45); border-radius: 2px; }
@media (prefers-reduced-motion: reduce) { .book-scene, .book-tilt, .book-controls { transition: none; } .book-skel, .book-skel-cover { animation: none; } }
}
</style>
