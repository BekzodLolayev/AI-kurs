<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { isDark, isMoving } from '@/theme';

// Tirik fon: neyronlar suzadi, signallar chapdan o'ngga oqadi va yetib borgan neyronni yoqadi.
const props = withDefaults(
    defineProps<{
        /** Chiziqlar rangi: CSS o'zgaruvchisi. */
        tone?: string;
        /** Signal rangi: CSS o'zgaruvchisi. */
        signal?: string;
        /** Neyronlar orasi, px. Berilmasa, ekran kengligiga qarab. */
        gap?: number;
    }>(),
    { tone: 'nil', signal: '--signal' },
);

interface Neuron {
    x: number;
    y: number;
    depth: number;
    phase: number;
    glow: number;
    value: string;
    out: number[];
    /** Joriy ekran o'rni. */
    sx: number;
    sy: number;
}
interface Signal {
    from: number;
    to: number;
    at: number;
    speed: number;
}

const canvas = ref<HTMLCanvasElement>();
let ctx: CanvasRenderingContext2D | null = null;
let width = 0;
let height = 0;
let neurons: Neuron[] = [];
let signals: Signal[] = [];
let sources: number[] = [];
let line = '#000';
let hot = '#f60';
let paper = '#fff';
let frame = 0;
let last = 0;
let clock = 0;
let nextSpawn = 0;
let visible = true;
let pointer: { x: number; y: number } | null = null;
let sizes: ResizeObserver | undefined;
let sight: IntersectionObserver | undefined;

const some = <T,>(list: T[]) => list[Math.floor(Math.random() * list.length)];

function colors() {
    const css = getComputedStyle(canvas.value!);
    line = css.getPropertyValue(`--${props.tone}`).trim();
    hot = css.getPropertyValue(props.signal).trim();
    paper = css.getPropertyValue('--fon').trim();
}

function build() {
    const gap = props.gap ?? (width < 640 ? 92 : 118);
    const cols = Math.ceil(width / gap) + 1;
    const rows = Math.ceil(height / gap) + 1;
    neurons = [];
    for (let c = 0; c < cols; c++) {
        for (let r = 0; r < rows; r++) {
            neurons.push({
                x: (c + (Math.random() - 0.5) * 0.8) * gap,
                y: (r + (c % 2 ? 0.5 : 0) + (Math.random() - 0.5) * 0.7) * gap,
                depth: 0.45 + Math.random() * 0.55,
                phase: Math.random() * Math.PI * 2,
                glow: 0,
                value: '',
                out: [],
                sx: 0,
                sy: 0,
            });
        }
    }
    neurons.forEach((a) => {
        a.out = neurons
            .map((b, i) => ({ i, dx: b.x - a.x, d: Math.hypot(b.x - a.x, b.y - a.y) }))
            .filter((o) => o.dx > gap * 0.25 && o.d < gap * 1.75)
            .sort((p, q) => p.d - q.d)
            .slice(0, 3)
            .map((o) => o.i);
    });
    sources = neurons.map((_, i) => i).filter((i) => neurons[i].out.length && neurons[i].x < width * 0.45);
    signals = [];
    // Birinchi kadrdayoq (va to'xtagan holatda ham) tarmoq jonli ko'rinsin.
    for (let i = 0; i < neurons.length / 5; i++) {
        const from = Math.floor(Math.random() * neurons.length);
        if (neurons[from].out.length) send(from, Math.random());
        if (i % 2) light(some(neurons), Math.random());
    }
}

function send(from: number, at = 0) {
    if (signals.length < 60) signals.push({ from, to: some(neurons[from].out), at, speed: 0.45 + Math.random() * 0.5 });
}

function light(neuron: Neuron, strength = 1) {
    if (neuron.glow < 0.15) neuron.value = Math.random().toFixed(2);
    neuron.glow = Math.max(neuron.glow, strength);
}

function step(dt: number) {
    clock += dt;
    if (clock > nextSpawn && sources.length) {
        send(some(sources));
        nextSpawn = clock + 0.12 + Math.random() * 0.25;
    }
    const arrived: number[] = [];
    signals = signals.filter((signal) => {
        signal.at += signal.speed * dt;
        if (signal.at < 1) return true;
        arrived.push(signal.to);
        return false;
    });
    for (const i of arrived) {
        light(neurons[i]);
        if (neurons[i].out.length) {
            send(i);
            if (Math.random() < 0.18) send(i);
        }
    }
    for (const neuron of neurons) neuron.glow *= Math.exp(-1.5 * dt);
}

function draw() {
    if (!ctx) return;
    ctx.clearRect(0, 0, width, height);
    for (const n of neurons) {
        n.sx = n.x + Math.sin(clock * 0.35 + n.phase) * 14 * n.depth;
        n.sy = n.y + Math.cos(clock * 0.28 + n.phase * 1.7) * 14 * n.depth;
    }

    ctx.strokeStyle = line;
    ctx.lineWidth = 1;
    for (const a of neurons) {
        for (const i of a.out) {
            const b = neurons[i];
            ctx.globalAlpha = 0.1 + 0.16 * Math.min(a.depth, b.depth) + 0.3 * Math.min(a.glow, b.glow);
            ctx.beginPath();
            ctx.moveTo(a.sx, a.sy);
            ctx.lineTo(b.sx, b.sy);
            ctx.stroke();
        }
    }

    ctx.lineCap = 'round';
    for (const signal of signals) {
        const a = neurons[signal.from];
        const b = neurons[signal.to];
        const point = (at: number) => [a.sx + (b.sx - a.sx) * at, a.sy + (b.sy - a.sy) * at] as const;
        const [hx, hy] = point(signal.at);
        const [tx, ty] = point(Math.max(0, signal.at - 0.35));
        const tail = ctx.createLinearGradient(tx, ty, hx, hy);
        tail.addColorStop(0, `${hot}00`);
        tail.addColorStop(1, hot);
        ctx.globalAlpha = 0.95;
        ctx.strokeStyle = tail;
        ctx.lineWidth = 2.5;
        ctx.beginPath();
        ctx.moveTo(tx, ty);
        ctx.lineTo(hx, hy);
        ctx.stroke();
        ctx.fillStyle = hot;
        ctx.beginPath();
        ctx.arc(hx, hy, 2.6, 0, Math.PI * 2);
        ctx.fill();
    }

    ctx.font = "500 12px 'Golos Text Variable', sans-serif";
    for (const n of neurons) {
        const near = pointer ? Math.max(0, 1 - Math.hypot(pointer.x - n.sx, pointer.y - n.sy) / 150) : 0;
        const glow = Math.max(n.glow, near);
        const radius = 2.5 + n.depth * 3.5 + glow * 3;
        if (pointer && near > 0) {
            ctx.globalAlpha = near * 0.6;
            ctx.strokeStyle = hot;
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(pointer.x, pointer.y);
            ctx.lineTo(n.sx, n.sy);
            ctx.stroke();
        }
        if (glow > 0.05) {
            ctx.globalAlpha = glow * 0.22;
            ctx.fillStyle = hot;
            ctx.beginPath();
            ctx.arc(n.sx, n.sy, radius * 2.6, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.globalAlpha = 1;
        ctx.fillStyle = paper;
        ctx.beginPath();
        ctx.arc(n.sx, n.sy, radius, 0, Math.PI * 2);
        ctx.fill();
        ctx.globalAlpha = 0.35 + n.depth * 0.5;
        ctx.strokeStyle = line;
        ctx.lineWidth = 1.5;
        ctx.stroke();
        ctx.globalAlpha = Math.min(1, glow * 1.3);
        ctx.fillStyle = hot;
        ctx.fill();
        // Neyronning faollik qiymati: faqat yaqindagilarda, bir lahza.
        if (n.depth > 0.75 && n.glow > 0.2) {
            ctx.globalAlpha = Math.min(1, n.glow * 1.4);
            ctx.fillStyle = line;
            ctx.fillText(n.value, n.sx + radius + 6, n.sy + 4);
        }
    }
    ctx.globalAlpha = 1;
}

function loop(now: number) {
    const dt = Math.min(0.05, (now - last) / 1000);
    last = now;
    step(dt);
    draw();
    frame = requestAnimationFrame(loop);
}

function run() {
    cancelAnimationFrame(frame);
    if (isMoving.value && visible && !document.hidden) {
        last = performance.now();
        frame = requestAnimationFrame(loop);
    } else {
        draw();
    }
}

function resize() {
    const el = canvas.value;
    if (!el || !ctx) return;
    const [w, h] = [el.clientWidth, el.clientHeight];
    if (!w || !h) return;
    const ratio = Math.min(devicePixelRatio || 1, 2);
    el.width = w * ratio;
    el.height = h * ratio;
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    // Telefonda manzil satri yashirinsa, balandlik biroz o'zgaradi: tarmoq qaytadan tuzilmasin.
    const rebuild = Math.abs(w - width) > 1 || Math.abs(h - height) > 120;
    width = w;
    height = h;
    if (rebuild) build();
    draw();
}

function move(event: PointerEvent) {
    if (event.pointerType !== 'mouse' || !isMoving.value || !visible || !canvas.value) return;
    const box = canvas.value.getBoundingClientRect();
    const inside = event.clientY > box.top && event.clientY < box.bottom && event.clientX > box.left && event.clientX < box.right;
    pointer = inside ? { x: event.clientX - box.left, y: event.clientY - box.top } : null;
}

watch(isMoving, () => {
    pointer = null;
    run();
});
watch(isDark, () => {
    colors();
    draw();
}, { flush: 'post' });

onMounted(() => {
    ctx = canvas.value!.getContext('2d');
    colors();
    sizes = new ResizeObserver(resize);
    sizes.observe(canvas.value!);
    sight = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        run();
    });
    sight.observe(canvas.value!);
    document.addEventListener('visibilitychange', run);
    window.addEventListener('pointermove', move, { passive: true });
});

onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    sizes?.disconnect();
    sight?.disconnect();
    document.removeEventListener('visibilitychange', run);
    window.removeEventListener('pointermove', move);
});
</script>

<template>
    <canvas ref="canvas" class="absolute inset-0 size-full" v-bind="$attrs" aria-hidden="true" />
</template>

<script lang="ts">
export default { inheritAttrs: false };
</script>
