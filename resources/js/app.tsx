import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';
declare global { const route: typeof routeFn; }
const appName = import.meta.env.VITE_APP_NAME || 'StudyFlow';
createInertiaApp({
    title: (title) => `${title} · ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) { createRoot(el).render(<App {...props} />); },
    progress: { color: '#f59e0b' },
});
