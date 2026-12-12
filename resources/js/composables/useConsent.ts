import { ref } from 'vue';

/*
 * Consimțământul pentru cookies și stocare locală.
 * Alegerea se păstrează 6 luni într-un cookie strict necesar („cookie_consent”).
 *
 * - necessary: sesiunea, protecția CSRF, „ține-mă minte”, alegerea de aici (mereu active)
 * - preferences: tema aleasă (salvată în localStorage)
 * - offline: service worker-ul și paginile salvate pentru folosire fără internet
 */
export type Consent = {
    preferences: boolean;
    offline: boolean;
};

const COOKIE = 'cookie_consent';
const MAX_AGE = 60 * 60 * 24 * 180; // 6 luni

function read(): Consent | null {
    const raw = document.cookie
        .split('; ')
        .find((part) => part.startsWith(`${COOKIE}=`))
        ?.split('=')[1];

    if (!raw) {
        return null;
    }

    try {
        const value = JSON.parse(decodeURIComponent(raw));

        return {
            preferences: value.preferences === true,
            offline: value.offline === true,
        };
    } catch {
        return null;
    }
}

/** Alegerea curentă (null = utilizatorul n-a ales încă: arătăm bannerul). */
const consent = ref<Consent | null>(read());
/** Panoul de setări e deschis (din banner, din butonul din colț sau din politică). */
const settingsOpen = ref(false);

const listeners: ((value: Consent) => void)[] = [];

export function useConsent() {
    function save(value: Consent) {
        consent.value = value;
        settingsOpen.value = false;
        document.cookie = `${COOKIE}=${encodeURIComponent(JSON.stringify(value))}; max-age=${MAX_AGE}; path=/; SameSite=Lax`;
        listeners.forEach((listener) => listener(value));
    }

    return { consent, settingsOpen, save };
}

/** Rulează la fiecare alegere salvată (de exemplu: pornește / oprește modul offline). */
export function onConsentChange(listener: (value: Consent) => void) {
    listeners.push(listener);
}

/** Pentru cod din afara componentelor (app.ts, useAppearance). */
export function currentConsent(): Consent | null {
    return consent.value;
}
