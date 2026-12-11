import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * Pagina spre care navighează utilizatorul, cât timp se încarcă (altfel null).
 * Se completează doar după 150 ms, ca la răspunsurile rapide să nu clipească nimic.
 */
const pendingPath = ref<string | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;
let listening = false;

function listen() {
    if (listening) {
        return;
    }

    listening = true;

    router.on('start', (event) => {
        const visit = event.detail.visit;

        // doar schimbările de pagină (GET); filtrele din catalog își au propriul skeleton
        if (visit.method !== 'get' || visit.preserveState === true) {
            return;
        }

        clearTimeout(timer);
        timer = setTimeout(() => {
            pendingPath.value = visit.url.pathname;
        }, 150);
    });

    router.on('finish', () => {
        clearTimeout(timer);
        pendingPath.value = null;
    });
}

export function useNavigation() {
    listen();

    return { pendingPath };
}
