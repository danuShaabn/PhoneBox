import {
    BatteryCharging,
    Headphones,
    Layers,
    ShieldCheck,
    Smartphone,
} from 'lucide-vue-next';
import type { Component } from 'vue';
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

/** Iconița pentru fiecare categorie, după slug (placeholder când produsul n-are imagine). */
const categoryIcons: Record<string, Component> = {
    telefoane: Smartphone,
    huse: ShieldCheck,
    incarcatoare: BatteryCharging,
    casti: Headphones,
    folii: Layers,
};

export function categoryIcon(slug?: string): Component {
    return (slug && categoryIcons[slug]) || Smartphone;
}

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
