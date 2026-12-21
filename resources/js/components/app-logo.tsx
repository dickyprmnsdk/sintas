import { usePage } from '@inertiajs/react';

/**
 * The SINTASI logo with the STIE Latifah Mubarokiah emblem. When the sidebar
 * is collapsed to icons only the emblem is shown.
 */
export default function AppLogo() {
    const { name } = usePage().props;

    return (
        <>
            <img
                src="/images/stie-lm-emblem.png"
                alt={String(name)}
                className="hidden size-8 shrink-0 object-contain group-data-[collapsible=icon]:block"
            />
            <img
                src="/images/sintasi-logo.svg"
                alt={String(name)}
                className="h-14 w-auto max-w-full object-contain group-data-[collapsible=icon]:hidden dark:rounded-md dark:bg-white dark:px-1.5 dark:py-0.5"
            />
        </>
    );
}
