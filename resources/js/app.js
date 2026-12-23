import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { syncSeoHead } from './Utils/seoHead';

router.on('navigate', (event) => {
    syncSeoHead(event.detail?.page?.props?.seo ?? null);
});

createInertiaApp({
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);

        syncSeoHead(props?.initialPage?.props?.seo ?? null);
    },
});
