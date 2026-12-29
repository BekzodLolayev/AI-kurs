/* Model nomi maydoni: bosilganda xizmatning o'zidan olingan nomlar ro'yxati ochiladi. */
document.querySelectorAll('input[data-models-url]').forEach((input) => {
    const { modelsUrl, provider, loading, empty, failed } = input.dataset;
    const form = input.form;
    const field = (name) => form.elements[`${provider}_${name}`] ?? form.querySelector(`[name="${provider}_${name}"], [data-name="${provider}_${name}"]`);
    const list = document.createElement('div');
    list.className = 'mn-list';
    list.id = `${provider}-model-names`;
    list.setAttribute('role', 'listbox');
    list.hidden = true;

    const wrap = document.createElement('div');
    wrap.className = 'mn-wrap';
    input.before(wrap);
    wrap.append(input, list);
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');

    let names = JSON.parse(input.dataset.models || '[]');
    let note = '';
    let loadedFor = null;
    let active = -1;
    // Ochilganda hammasi ko'rinadi, yozila boshlangach ro'yxat torayadi.
    let isTyping = false;

    const options = () => [...list.querySelectorAll('[role="option"]')];

    const draw = () => {
        const text = isTyping ? input.value.trim().toLowerCase() : '';
        const found = names.filter((name) => name.toLowerCase().includes(text));
        list.replaceChildren(
            ...found.map((name, i) => {
                const option = document.createElement('div');
                option.className = 'mn-option';
                option.id = `${list.id}-${i}`;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', String(name === input.value.trim()));
                option.textContent = name;
                return option;
            }),
        );
        const message = note || (found.length ? '' : empty);
        if (message) {
            const line = document.createElement('p');
            line.className = 'mn-note';
            line.setAttribute('role', 'status');
            line.textContent = message;
            list.prepend(line);
        }
        active = -1;
        input.removeAttribute('aria-activedescendant');
    };

    const close = () => {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    };

    const load = async () => {
        const body = { provider, [`${provider}_key`]: field('key')?.value ?? '', [`${provider}_url`]: field('url')?.value ?? '' };
        const asked = JSON.stringify(body);
        if (asked === loadedFor) return;
        loadedFor = asked;
        note = loading;
        draw();
        let answer = {};
        try {
            const response = await fetch(modelsUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: asked,
            });
            answer = await response.json();
            if (!response.ok) answer = { message: Object.values(answer.errors ?? {})[0]?.[0] ?? failed };
        } catch {
            answer = { message: failed };
        }
        if (loadedFor !== asked) return;
        names = answer.models ?? [];
        note = answer.message ?? '';
        // Xato bo'lsa, keyingi ochishda yana so'raladi.
        if (note) loadedFor = null;
        draw();
    };

    const open = () => {
        if (!list.hidden) return;
        isTyping = false;
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        draw();
        load();
        list.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' });
    };

    const choose = (option) => {
        input.value = option.textContent;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        close();
    };

    input.addEventListener('focus', open);
    input.addEventListener('click', open);
    input.addEventListener('blur', close);
    input.addEventListener('input', (event) => {
        if (!event.isTrusted) return;
        open();
        isTyping = true;
        draw();
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') return close();
        if (event.key === 'Enter' && !list.hidden && active >= 0) {
            event.preventDefault();
            return choose(options()[active]);
        }
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        event.preventDefault();
        open();
        const all = options();
        if (!all.length) return;
        all[active]?.classList.remove('is-active');
        active = (active + (event.key === 'ArrowDown' ? 1 : active < 0 ? 0 : -1) + all.length) % all.length;
        all[active].classList.add('is-active');
        all[active].scrollIntoView({ block: 'nearest' });
        input.setAttribute('aria-activedescendant', all[active].id);
    });
    // Ro'yxat bosilganda maydon fokusni yo'qotmasin.
    list.addEventListener('mousedown', (event) => event.preventDefault());
    list.addEventListener('click', (event) => {
        const option = event.target.closest('[role="option"]');
        if (option) choose(option);
    });
    // Kalit qo'yilishi bilan ro'yxat oldindan olinadi.
    ['key', 'url'].forEach((name) => field(name)?.addEventListener('change', (event) => event.target.value.trim() && load()));
});
