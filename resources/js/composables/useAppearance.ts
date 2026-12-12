import { ref } from 'vue';
import { currentConsent, onConsentChange } from '@/composables/useConsent';

export type Appearance = 'light' | 'dark' | 'system';

const STORAGE_KEY = 'appearance';
const media = window.matchMedia('(prefers-color-scheme: dark)');

function stored(): Appearance | null {
    try {
        return localStorage.getItem(STORAGE_KEY) as Appearance | null;
    } catch {
        return null; // stocarea poate fi blocată (de exemplu în modul privat)
    }
}

// o singură stare pentru toată aplicația (navbar-ul magazinului și cel de admin)
const appearance = ref<Appearance>(stored() ?? 'system');

/** Pune sau scoate clasa `.dark` de pe <html>. */
function apply() {
    const dark =
        appearance.value === 'dark' ||
        (appearance.value === 'system' && media.matches);

    document.documentElement.classList.toggle('dark', dark);
}

// pe „system”, tema urmează setarea sistemului de operare chiar și după încărcare
media.addEventListener('change', apply);

/** Tema se ține minte doar cu acordul pentru cookies de preferințe. */
function persist() {
    try {
        if (currentConsent()?.preferences) {
            localStorage.setItem(STORAGE_KEY, appearance.value);
        } else {
            localStorage.removeItem(STORAGE_KEY);
        }
    } catch {
        // stocarea e blocată: tema rămâne doar pentru pagina curentă
    }
}

// dacă utilizatorul își retrage acordul, ștergem tema salvată (sau o salvăm, dacă îl dă)
onConsentChange(persist);

export function useAppearance() {
    function setAppearance(value: Appearance) {
        appearance.value = value;
        persist();
        apply();
    }

    return { appearance, setAppearance };
}
