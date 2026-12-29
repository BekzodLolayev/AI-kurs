import '@fontsource-variable/tektur/wght.css';
import '@fontsource-variable/golos-text/wght.css';
import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h, type DefineComponent } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { t } from '@/lang';

const pages = import.meta.glob<{ default: DefineComponent & { layout?: unknown } }>('./pages/**/*.vue');

createInertiaApp({
    title: (title) => (title ? `${title} | ${t('app.name')}` : t('app.name')),
    resolve: async (name) => {
        const page = (await pages[`./pages/${name}.vue`]()).default;
        page.layout ??= AppLayout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el!);
    },
    progress: { color: '#ff7a1a' },
});
