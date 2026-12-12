import { t } from '@/i18n';

/*
 * Validare în browser, imediat după ce utilizatorul părăsește câmpul (blur).
 * Serverul validează oricum din nou (asta e regula de siguranță); aici doar
 * arătăm greșelile mai devreme, cu aceleași mesaje.
 * Fiecare funcție întoarce mesajul de eroare sau null dacă valoarea e bună.
 */

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const PHONE = /^[0-9+\s()-]{6,20}$/;

export function required(
    value: string | null | undefined,
    label: string,
): string | null {
    return value?.trim()
        ? null
        : t('Completează {field}.', { field: t(label) });
}

export function email(value: string | null | undefined): string | null {
    if (!value?.trim()) {
        return t('Completează emailul.');
    }

    return EMAIL.test(value.trim())
        ? null
        : t('Emailul nu pare corect (de exemplu nume@exemplu.md).');
}

export function password(
    value: string | null | undefined,
    min = 8,
): string | null {
    if (!value) {
        return t('Completează parola.');
    }

    return value.length >= min
        ? null
        : t('Parola trebuie să aibă cel puțin {min} caractere.', { min });
}

export function samePassword(
    confirmation: string | null | undefined,
    original: string,
): string | null {
    return confirmation === original ? null : t('Parolele nu coincid.');
}

export function phone(
    value: string | null | undefined,
    optional = false,
): string | null {
    if (!value?.trim()) {
        return optional ? null : t('Completează numărul de telefon.');
    }

    return PHONE.test(value.trim())
        ? null
        : t('Numărul nu pare corect (de exemplu 069 123 456).');
}

/** Mută focusul pe primul câmp cu eroare (după ce serverul a respins formularul). */
export function focusFirstError() {
    // după o pauză scurtă: întâi se termină click-ul pe buton și se afișează erorile
    setTimeout(() => {
        document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    }, 50);
}
