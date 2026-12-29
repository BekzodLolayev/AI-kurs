// Kurs sahifasidagi tarkib: bloklarni ochish-yopish, formani oynada ochish, o'chirish, nusxa va tartib.
// O'chirish, nusxa va tartib avval faqat sahifada belgilanadi, serverga "Saqlash" bosilganda yuboriladi.
document.addEventListener('alpine:init', () => {
    const refresh = () => window.dispatchEvent(new CustomEvent('fragment_updated:kurs-tarkibi'));

    // Komponentdan tashqarida: oynadagi forma saqlanib, tarkib qayta chizilganda ham belgilar yo'qolmaydi.
    const pending = Alpine.reactive({ order: {}, copy: {}, remove: {}, busy: false });
    const count = () => ['order', 'copy', 'remove'].reduce((sum, kind) => sum + Object.keys(pending[kind]).length, 0);

    window.addEventListener('beforeunload', (event) => count() && event.preventDefault());

    Alpine.data('courseBuilder', () => ({
        state: {},
        menu: null,
        root: null,

        init() {
            // Ichki ro'yxatlar ham x-data: ularning tugmalarida $root ro'yxatning o'zi bo'lib qoladi.
            this.root = this.$el;
            // Tarkib har saqlashdan keyin qayta chiziladi, ochiq bloklar esa ochiqligicha qolishi kerak.
            try {
                this.state = JSON.parse(sessionStorage.getItem(this.storageKey())) ?? {};
            } catch {
                this.state = {};
            }

            this.restore();
            // O'ngdagi "Kurs sozlamalari" formasining "Saqlash" tugmasi ham tarkibni saqlaydi.
            this.onSubmit = (event) => event.target.matches('.form-resource-course-resource') && this.commit();
            document.addEventListener('submit', this.onSubmit);
        },

        destroy() {
            document.removeEventListener('submit', this.onSubmit);
        },

        storageKey() {
            return `kurs-tarkibi-${this.root.dataset.course}`;
        },

        remember() {
            try {
                sessionStorage.setItem(this.storageKey(), JSON.stringify(this.state));
            } catch {
                // Xotira yopiq bo'lsa, bloklar shunchaki boshlang'ich holatida ochiladi.
            }
        },

        // Boshida modullar ochiq, darslar va testlar yopiq turadi.
        isOpen(key) {
            return this.state[key] ?? key.startsWith('m');
        },

        toggle(key) {
            this.state[key] = !this.isOpen(key);
            this.remember();
        },

        toggleAll(open) {
            this.root.querySelectorAll('[data-block]').forEach((block) => (this.state[block.dataset.block] = open));
            this.remember();
        },

        toggleMenu(name) {
            this.menu = this.menu === name ? null : name;
            if (this.menu) {
                const list = this.$el.parentElement.querySelector('.kt-menu');
                setTimeout(() => list.scrollIntoView({ block: 'nearest' }), 50);
            }
        },

        form(button) {
            this.menu = null;
            const title = document.querySelector('[data-oyna="kurs-oynasi"] .modal-title');
            if (title) {
                title.textContent = button.dataset.title;
            }
            window.dispatchEvent(new CustomEvent('modal_toggled:kurs-oynasi', { detail: button.dataset.url }));
        },

        // Saqlanmagan o'zgarishlar

        size: (kind) => Object.keys(pending[kind]).length,
        hasChanges: () => count() > 0,
        isBusy: () => pending.busy,
        isRemoved: (key) => key in pending.remove,
        isCopied: (key) => key in pending.copy,

        mark(kind, button) {
            const { key, url, method } = button.dataset;

            if (key in pending[kind]) {
                delete pending[kind][key];
            } else {
                pending[kind][key] = { url, method: method ?? 'POST' };
            }
        },

        move(button, step) {
            const row = button.closest('[data-id]');
            const list = row.parentElement;
            const other = step < 0 ? row.previousElementSibling : row.nextElementSibling;

            if (other) {
                step < 0 ? other.before(row) : other.after(row);
                this.ordered(list);
                button.focus();
            }
        },

        ordered(list) {
            const ids = [...list.children].map((row) => row.dataset.id).join(',');

            if (ids === list.dataset.ids) {
                delete pending.order[list.dataset.list];
            } else {
                pending.order[list.dataset.list] = { url: list.dataset.reorder, ids };
            }
        },

        // Qayta chizilgan tarkibga saqlanmagan tartibni qaytaradi, yo'q bo'lib ketgan qatorlarning belgisini olib tashlaydi.
        restore() {
            for (const kind of ['copy', 'remove']) {
                Object.keys(pending[kind])
                    .filter((key) => !this.row(key))
                    .forEach((key) => delete pending[kind][key]);
            }

            for (const [name, { ids }] of Object.entries(pending.order)) {
                const list = this.root.querySelector(`[data-list="${name}"]`);
                if (!list) {
                    delete pending.order[name];
                    continue;
                }

                const rows = [...list.children];
                const place = (row) => (ids.split(',').indexOf(row.dataset.id) + 1 || Infinity);
                rows.sort((a, b) => (place(a) === place(b) ? 0 : place(a) - place(b))).forEach((row) => list.append(row));
                this.ordered(list);
            }
        },

        row(key) {
            return this.root.querySelector(`[data-key="${key}"]:not(button)`);
        },

        cancel() {
            ['order', 'copy', 'remove'].forEach((kind) => (pending[kind] = {}));
            refresh();
        },

        async commit() {
            if (pending.busy || !count()) {
                return;
            }

            pending.busy = true;
            let error = null;

            // Tartib birinchi: unda hamma qator hali joyida. Nusxa asl yozuvning yangi o'rnidan keyin turadi.
            for (const kind of ['order', 'copy', 'remove']) {
                for (const [key, { url, method, ids }] of Object.entries(pending[kind])) {
                    // Butun blok o'chirilsa, uning ichidagilarga alohida so'rov kerak emas.
                    const place = kind === 'order' ? this.root.querySelector(`[data-list="${key}"]`) : this.row(key)?.parentElement;

                    if (!error && place && !place.closest('.is-removed')) {
                        error = await this.request(url, method ?? 'POST', ids);
                    }
                    if (!error) {
                        delete pending[kind][key];
                    }
                }
            }

            pending.busy = false;
            MoonShine.ui.toast(error ?? this.root.dataset.saved, error ? 'error' : 'success');
            refresh();
        },

        /** Muvaffaqiyatli bo'lsa null, aks holda odam o'qiydigan xato matni qaytadi. */
        async request(url, method, ids) {
            const failed = this.root.dataset.failed;
            const body = ids ? new FormData() : null;
            body?.append('data', ids);

            try {
                const response = await fetch(url, {
                    method,
                    body,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                });

                if (response.ok) {
                    return null;
                }

                // Server xatosining ichki matni o'rniga tushunarli xabar chiqadi.
                return response.status < 500 ? ((await response.json()).message ?? failed) : failed;
            } catch {
                return failed;
            }
        },
    }));
});

// Fayl tanlanganda bo'sh turgan nom va davomiylik fayldan to'ldiriladi.
document.addEventListener('change', ({ target }) => {
    const file = target.type === 'file' && target.closest('[data-oyna="kurs-oynasi"]') ? target.files[0] : null;
    if (!file) {
        return;
    }

    const form = target.closest('form');
    const title = form.querySelector('[name="title"]');
    if (title && !title.value.trim()) {
        title.value = file.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim();
    }

    const minutes = form.querySelector('[name="duration_minutes"]');
    if (minutes && file.type.startsWith('video/')) {
        const video = document.createElement('video');
        const url = URL.createObjectURL(file);
        video.preload = 'metadata';
        video.onloadedmetadata = () => {
            if (Number.isFinite(video.duration) && !Number(minutes.value)) {
                minutes.value = Math.min(600, Math.max(1, Math.round(video.duration / 60)));
            }
            URL.revokeObjectURL(url);
        };
        video.onerror = () => URL.revokeObjectURL(url);
        video.src = url;
    }
});
