import en from '@/lang/en';
import id from '@/lang/id';

export type Translations = typeof en;

export type Locale = 'id' | 'en';

export const LOCALES: Locale[] = ['id', 'en'];

export const DEFAULT_LOCALE: Locale = 'id';

/**
 * Every dot-separated path to a string in the translation map,
 * e.g. "common.save" or "admin.users.title".
 */
type Leaves<T> = {
    [K in keyof T & string]: T[K] extends string ? K : `${K}.${Leaves<T[K]>}`;
}[keyof T & string];

export type TranslationKey = Leaves<Translations>;

export type TranslationParams = Record<string, string | number>;

const dictionaries: Record<Locale, Translations> = { en, id };

export function isLocale(value: unknown): value is Locale {
    return LOCALES.includes(value as Locale);
}

function lookup(dictionary: Translations, key: string): string | undefined {
    const value = key
        .split('.')
        .reduce<unknown>(
            (node, segment) =>
                node !== null && typeof node === 'object'
                    ? (node as Record<string, unknown>)[segment]
                    : undefined,
            dictionary,
        );

    return typeof value === 'string' ? value : undefined;
}

/**
 * Translate a key, replacing ":name" placeholders with params.
 *
 * Accepts any string so keys sent by the server (toasts, menu titles) can be
 * translated too; text that is not a known key is returned unchanged.
 */
export function translate(
    locale: Locale,
    key: string,
    params?: TranslationParams,
): string {
    const text =
        lookup(dictionaries[locale], key) ??
        lookup(dictionaries.en, key) ??
        key;

    if (!params) {
        return text;
    }

    return text.replace(/:(\w+)/g, (placeholder, name: string) =>
        name in params ? String(params[name]) : placeholder,
    );
}
