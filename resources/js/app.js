import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h } from 'vue';
import Cadru from './Layouts/Cadru.vue';

const pages = import.meta.glob('./Pages/*.vue');

createInertiaApp({
    title: (title) => `${title} · HR Moldova`,
    resolve: async (name) => {
        const page = (await pages[`./Pages/${name}.vue`]()).default;
        // Каркас с меню у всех экранов, кроме тех, что сами указали layout (анкета кандидата).
        if (page.layout === undefined) {
            page.layout = Cadru;
        }

        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
    progress: { color: '#0f766e' },
});
