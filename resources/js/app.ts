import { createInertiaApp, router } from '@inertiajs/vue3';
import { currentConsent, onConsentChange } from '@/composables/useConsent';
import { notify } from '@/composables/useToast';
import { i18n, t } from '@/i18n';

const appName = import.meta.env.VITE_APP_NAME || 'PhoneBox';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    withApp: (app) => {
        // traducerile: $t('text') în orice template
        app.use(i18n);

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
        t(
            'Nu ești conectat la internet. Încearcă din nou când revine conexiunea.',
        ),
    );
});

/*
 * Modul offline (public/sw.js) pornește doar cu acordul utilizatorului (cookies „Offline”).
 * Dacă acordul e retras, oprim service worker-ul și ștergem paginile salvate.
 */
function applyOfflineConsent(enabled: boolean) {
    if (!('serviceWorker' in navigator) || !import.meta.env.PROD) {
        return;
    }

    if (enabled) {
        void navigator.serviceWorker.register('/sw.js');

        return;
    }

    void navigator.serviceWorker
        .getRegistrations()
        .then((registrations) =>
            registrations.forEach((registration) => registration.unregister()),
        );

    if ('caches' in window) {
        void caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key.startsWith('phonebox-'))
                        .map((key) => caches.delete(key)),
                ),
            );
    }
}

window.addEventListener('load', () =>
    applyOfflineConsent(currentConsent()?.offline === true),
);
onConsentChange((consent) => applyOfflineConsent(consent.offline));
