import { Link } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { t } = useTranslation();

    return (
        <div className="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
            <div className="w-full max-w-sm">
                <div className="flex flex-col gap-8">
                    <div className="flex flex-col items-center gap-6">
                        <Link href={home()} className="flex justify-center">
                            <img
                                src="/images/sintasi-logo.svg"
                                alt={t('common.appName')}
                                className="h-24 w-auto max-w-full dark:rounded-xl dark:bg-white dark:px-4 dark:py-2"
                            />
                        </Link>

                        <div className="w-full space-y-1 text-center">
                            <h1 className="text-xl font-medium">{title}</h1>
                            <p className="text-center text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
