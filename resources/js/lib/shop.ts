import { intlLocale, t } from '@/i18n';
import type { CategoryColor } from '@/types';

/** 27999 → „27.999 lei” / „27,999 MDL” / „27 999 лей” (după limba aleasă) */
export function formatPrice(value: number): string {
    const number = new Intl.NumberFormat(intlLocale(), {
        maximumFractionDigits: 0,
    }).format(value);

    return `${number} ${t('lei')}`;
}

/**
 * Clasele Tailwind pentru fiecare culoare de categorie.
 * Sunt scrise complet (nu `bg-${color}`), altfel Tailwind nu le găsește la build.
 */
export const categoryBg: Record<CategoryColor, string> = {
    lavender: 'bg-lavender',
    peach: 'bg-peach',
    sky: 'bg-sky',
    mint: 'bg-mint',
    rose: 'bg-rose',
};

/** „2026-12-11T17:20:00Z” → „11 decembrie 2026 la 19:20” (în limba aleasă) */
export function formatDate(value: string): string {
    return new Intl.DateTimeFormat(intlLocale(), {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}

/**
 * „iPhone 16 Pro 256 GB” → numărul rămâne lipit de unitate (spațiu care nu se rupe),
 * ca titlurile să nu se despartă urât pe rânduri („256 / GB”).
 */
export function productName(name: string): string {
    return name.replace(/(\d) (GB|TB|W|mAh|m)\b/g, '$1 $2');
}
