import { router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { DEFAULT_LOCALE, isLocale, translate } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { FlashToast } from '@/types/ui';

type AlertType = FlashToast['type'];

type ShownAlert = { type: AlertType; message: string; key: number };

/** Errors of these fields have no form input to sit under (delete actions). */
const UNATTACHED_ERROR_FIELDS = [
    'ids',
    'role',
    'approval',
    'registration',
    'files',
    'schedule',
];

const HIDE_AFTER_MS = 5000;

const styles: Record<AlertType, { box: string; icon: string }> = {
    success: {
        box: 'border-green-400 bg-green-100 text-green-700 dark:border-green-700 dark:bg-green-950 dark:text-green-200',
        icon: 'text-green-500',
    },
    error: {
        box: 'border-red-400 bg-red-100 text-red-700 dark:border-red-700 dark:bg-red-950 dark:text-red-200',
        icon: 'text-red-500',
    },
    warning: {
        box: 'border-orange-400 bg-orange-100 text-orange-700 dark:border-orange-700 dark:bg-orange-950 dark:text-orange-200',
        icon: 'text-orange-500',
    },
    info: {
        box: 'border-sky-400 bg-sky-100 text-sky-700 dark:border-sky-700 dark:bg-sky-950 dark:text-sky-200',
        icon: 'text-sky-500',
    },
};

function currentLocale() {
    const pageLocale = document.documentElement.lang;

    return isLocale(pageLocale) ? pageLocale : DEFAULT_LOCALE;
}

/**
 * Alert box in the top-right corner for flashed messages (the server sends a
 * translation key) and for validation errors of delete actions. It hides
 * itself after five seconds and can be closed by hand.
 */
export function FlashAlert() {
    const [alert, setAlert] = useState<ShownAlert | null>(null);
    const timeout = useRef<ReturnType<typeof setTimeout> | null>(null);

    const show = useCallback((type: AlertType, message: string) => {
        setAlert({ type, message, key: Date.now() });

        if (timeout.current) {
            clearTimeout(timeout.current);
        }

        timeout.current = setTimeout(() => setAlert(null), HIDE_AFTER_MS);
    }, []);

    useEffect(() => {
        const stopFlash = router.on('flash', (event) => {
            const data = (event as CustomEvent).detail?.flash?.toast as
                | FlashToast
                | undefined;

            if (data) {
                show(
                    data.type,
                    translate(currentLocale(), data.message, data.params),
                );
            }
        });

        const stopError = router.on('error', (event) => {
            const errors = ((event as CustomEvent).detail?.errors ??
                {}) as Record<string, string>;
            const field = UNATTACHED_ERROR_FIELDS.find((name) => errors[name]);

            if (field) {
                show('error', errors[field]);
            }
        });

        return () => {
            stopFlash();
            stopError();

            if (timeout.current) {
                clearTimeout(timeout.current);
            }
        };
    }, [show]);

    if (!alert) {
        return null;
    }

    const locale = currentLocale();

    return (
        <div
            key={alert.key}
            role="alert"
            className={cn(
                'fixed top-4 right-4 z-[60] flex max-w-[calc(100%-2rem)] items-start gap-3 rounded-md border px-4 py-3 shadow-md sm:right-6 sm:max-w-md',
                'animate-in fade-in slide-in-from-top-2',
                styles[alert.type].box,
            )}
        >
            <p className="text-sm">
                <strong className="font-bold">
                    {translate(locale, `toast.titles.${alert.type}`)}
                </strong>{' '}
                {alert.message}
            </p>
            <button
                type="button"
                onClick={() => setAlert(null)}
                aria-label={translate(locale, 'common.close')}
                className={cn(
                    'shrink-0 rounded p-0.5 hover:bg-black/5',
                    styles[alert.type].icon,
                )}
            >
                <X className="size-5" />
            </button>
        </div>
    );
}
