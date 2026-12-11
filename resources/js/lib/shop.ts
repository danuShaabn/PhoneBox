import type { CategoryColor } from '@/types';

const priceFormatter = new Intl.NumberFormat('ro-MD', {
    maximumFractionDigits: 0,
});

/** 27999 → „27.999 lei” */
export function formatPrice(value: number): string {
    return `${priceFormatter.format(value)} lei`;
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

const dateFormatter = new Intl.DateTimeFormat('ro-MD', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

/** „2026-12-11T17:20:00Z” → „11 decembrie 2026 la 19:20” (ora Moldovei) */
export function formatDate(value: string): string {
    return dateFormatter.format(new Date(value));
}

/**
 * „iPhone 16 Pro 256 GB” → numărul rămâne lipit de unitate (spațiu care nu se rupe),
 * ca titlurile să nu se despartă urât pe rânduri („256 / GB”).
 */
export function productName(name: string): string {
    return name.replace(/(\d) (GB|TB|W|mAh|m)\b/g, '$1 $2');
}
