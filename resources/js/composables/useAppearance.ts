import { ref } from 'vue';

export type Appearance = 'light' | 'dark' | 'system';

const STORAGE_KEY = 'appearance';
const media = window.matchMedia('(prefers-color-scheme: dark)');

// o singură stare pentru toată aplicația (navbar-ul magazinului și cel de admin)
const appearance = ref<Appearance>(
    (localStorage.getItem(STORAGE_KEY) as Appearance | null) ?? 'system',
);

/** Pune sau scoate clasa `.dark` de pe <html>. */
function apply() {
    const dark =
        appearance.value === 'dark' ||
        (appearance.value === 'system' && media.matches);

    document.documentElement.classList.toggle('dark', dark);
}

// pe „system”, tema urmează setarea sistemului de operare chiar și după încărcare
media.addEventListener('change', apply);

export function useAppearance() {
    function setAppearance(value: Appearance) {
        appearance.value = value;
        localStorage.setItem(STORAGE_KEY, value);
        apply();
    }

    return { appearance, setAppearance };
}
