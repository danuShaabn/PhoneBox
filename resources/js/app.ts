import { createInertiaApp, router } from '@inertiajs/vue3';
import { notify } from '@/composables/useToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    // bara de progres de sus: cobalt, apare doar dacă încărcarea durează peste 250 ms
    progress: {
        color: '#1F4BFF',
        delay: 250,
    },
});

/*
 * Fără internet, o cerere Inertia eșuează cu „networkError”.
 * - la o navigare (GET), deschidem pagina normal: service worker-ul o servește
 *   din cache (dacă a fost vizitată) sau arată pagina „Ești offline”;
 * - la o acțiune (coș, favorite, formular), arătăm un mesaj clar.
 */
let lastVisit: { method: string; url: URL } | null = null;

router.on('start', (event) => {
    lastVisit = {
        method: event.detail.visit.method,
        url: event.detail.visit.url,
    };
});

router.on('networkError', (event) => {
    event.preventDefault();

    if (lastVisit?.method === 'get') {
        window.location.href = lastVisit.url.href;

        return;
    }

    notify(
        'Nu ești conectat la internet. Încearcă din nou când revine conexiunea.',
    );
});

// service worker-ul (public/sw.js) face site-ul să meargă și offline; doar în build-ul final
if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => {
        void navigator.serviceWorker.register('/sw.js');
    });
}
