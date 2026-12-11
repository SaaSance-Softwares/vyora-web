import './bootstrap';
import '../css/app.css';

import { createRoot } from 'react-dom/client';
import { createInertiaApp } from '@inertiajs/react';

import Layout from './Components/Layout';

let appName = window.document.getElementsByTagName('title')[0]?.innerText || 'Vyora';
try {
    const el = document.getElementById('app');
    if (el && el.dataset.page) {
        const page = JSON.parse(el.dataset.page);
        if (page.props?.settings?.store_name) {
            appName = page.props.settings.store_name;
        }
    }
} catch (e) {}

createInertiaApp({
    title: (title) => title ? (title.includes(appName) ? title : `${title} - ${appName}`) : appName,
    resolve: async (name) => {
        const tsxPages = import.meta.glob('./Pages/**/*.tsx');
        const jsxPages = import.meta.glob('./Pages/**/*.jsx');
        const loader = tsxPages[`./Pages/${name}.tsx`] || jsxPages[`./Pages/${name}.jsx`];
        const page = await loader();
        page.default.layout = page.default.layout || ((page) => <Layout>{page}</Layout>);
        return page;
    },
    setup({ el, App, props }) {
        const root = createRoot(el);
        root.render(<App {...props} />);

        // Global PageView & Referral URL tracking for Inertia navigation
        import('./lib/referral').then(({ captureReferralFromUrl }) => {
            captureReferralFromUrl();
        }).catch(() => {});
        import('@inertiajs/react').then(({ router }) => {
            router.on('navigate', (event) => {
                import('./lib/tracking').then(({ trackPageView }) => {
                    trackPageView(event.detail.page.url);
                }).catch(() => {});
                import('./lib/referral').then(({ captureReferralFromUrl }) => {
                    captureReferralFromUrl();
                }).catch(() => {});
            });
        }).catch(() => {});
    },
    progress: {
        color: '#4B5563',
    },
});
