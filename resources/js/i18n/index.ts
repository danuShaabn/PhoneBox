import { usePage } from '@inertiajs/vue3';
import type { App } from 'vue';
import en from '@/i18n/en';
import ru from '@/i18n/ru';

/*
 * Traducerile interfeței. Textul în română e chiar cheia:
 *   $t('Coșul meu')           → „Coșul meu” / „My cart” / „Моя корзина”
 *   $t('{count} produse', { count: 3 })
 * Dacă o traducere lipsește, apare textul în română (nu o cheie goală).
 */
export type Locale = 'ro' | 'en' | 'ru';

const messages: Record<Exclude<Locale, 'ro'>, Record<string, string>> = {
    en,
    ru,
};

/** Limba curentă, trimisă de server la fiecare pagină (middleware-ul SetLocale). */
export function currentLocale(): Locale {
    return (usePage().props.locale as Locale | undefined) ?? 'ro';
}

export function t(
    text: string,
    params?: Record<string, string | number>,
): string {
    const locale = currentLocale();
    let result = locale === 'ro' ? text : (messages[locale][text] ?? text);

    if (import.meta.env.DEV && locale !== 'ro' && !(text in messages[locale])) {
        console.warn(`[i18n] lipsește traducerea (${locale}): ${text}`);
    }

    if (params) {
        result = result.replace(/\{(\w+)\}/g, (match, key: string) =>
            key in params ? String(params[key]) : match,
        );
    }

    return result;
}

/** Ordinea formelor de plural din cheie / traducere, după regulile fiecărei limbi. */
const PLURAL_FORMS: Record<Locale, Intl.LDMLPluralRule[]> = {
    ro: ['one', 'other'], // 1 produs | 3 produse
    en: ['one', 'other'], // 1 product | 3 products
    ru: ['one', 'few', 'many'], // 1 товар | 3 товара | 5 товаров
};

/**
 * Text cu plural: $tc('{count} produs|{count} produse', 3) → „3 produse”.
 * Forma se alege după regulile oficiale ale limbii (Intl.PluralRules).
 */
export function tc(
    text: string,
    count: number,
    params: Record<string, string | number> = {},
): string {
    const locale = currentLocale();
    const forms = t(text).split('|');
    const rule = new Intl.PluralRules(intlLocale()).select(count);
    const index = PLURAL_FORMS[locale].indexOf(rule);
    const form =
        forms[
            index === -1 ? forms.length - 1 : Math.min(index, forms.length - 1)
        ];

    return form.replace(/\{(\w+)\}/g, (match, key: string) =>
        key === 'count'
            ? String(count)
            : key in params
              ? String(params[key])
              : match,
    );
}

/** Codul pentru Intl (date, numere): ro-MD, en-GB, ru-RU. */
export function intlLocale(): string {
    return { ro: 'ro-MD', en: 'en-GB', ru: 'ru-RU' }[currentLocale()];
}

/** Face `$t` disponibil în toate template-urile. */
export const i18n = {
    install(app: App) {
        app.config.globalProperties.$t = t;
        app.config.globalProperties.$tc = tc;
    },
};

declare module 'vue' {
    interface ComponentCustomProperties {
        $t: typeof t;
        $tc: typeof tc;
    }
}
