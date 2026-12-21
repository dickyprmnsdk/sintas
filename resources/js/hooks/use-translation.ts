import { router, usePage } from '@inertiajs/react';
import type { Locale, TranslationKey, TranslationParams } from '@/lib/i18n';
import { DEFAULT_LOCALE, isLocale, translate } from '@/lib/i18n';

export type UseTranslationReturn = {
    locale: Locale;
    /** Translate a known key from resources/js/lang. */
    t: (key: TranslationKey, params?: TranslationParams) => string;
    /** Translate a key that arrives as data (server props, toasts); unknown text is returned as-is. */
    translateKey: (key: string, params?: TranslationParams) => string;
};

/**
 * The active language comes from the server (the "locale" cookie), so server
 * messages such as validation errors use the same language as the interface.
 */
export function useTranslation(): UseTranslationReturn {
    const { locale } = usePage().props;
    const currentLocale = isLocale(locale) ? locale : DEFAULT_LOCALE;

    return {
        locale: currentLocale,
        t: (key, params) => translate(currentLocale, key, params),
        translateKey: (key, params) => translate(currentLocale, key, params),
    };
}

/**
 * Switch the interface language and reload the page props in that language.
 */
export function updateLocale(locale: Locale): void {
    const maxAge = 365 * 24 * 60 * 60;

    document.cookie = `locale=${locale};path=/;max-age=${maxAge};SameSite=Lax`;
    document.documentElement.lang = locale;

    router.reload();
}
