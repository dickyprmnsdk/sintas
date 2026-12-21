import type { Locale } from '@/lib/i18n';

const CAMPUS_TIME_ZONE = 'Asia/Jakarta';

function intlLocale(locale: Locale): string {
    return locale === 'id' ? 'id-ID' : 'en-US';
}

/**
 * Format an ISO timestamp as date and time in the campus time zone.
 */
export function formatDateTime(value: string, locale: Locale): string {
    return new Intl.DateTimeFormat(intlLocale(locale), {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: CAMPUS_TIME_ZONE,
    }).format(new Date(value));
}

/**
 * Format an ISO timestamp as a date in the campus time zone.
 */
export function formatDate(value: string, locale: Locale): string {
    return new Intl.DateTimeFormat(intlLocale(locale), {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: CAMPUS_TIME_ZONE,
    }).format(new Date(value));
}
