import {
    CircleAlert,
    CircleCheck,
    CircleHelp,
    CircleX,
    Clock,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Eligibility, EligibilityItem, EligibilityStatus } from '@/types';

const statusStyles: Record<
    EligibilityStatus,
    { icon: LucideIcon; className: string; iconClassName: string }
> = {
    eligible: {
        icon: CircleCheck,
        className:
            'border-emerald-200 bg-emerald-50 dark:border-emerald-900 dark:bg-emerald-950/40',
        iconClassName: 'text-emerald-600 dark:text-emerald-400',
    },
    not_eligible: {
        icon: CircleX,
        className:
            'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/40',
        iconClassName: 'text-red-600 dark:text-red-400',
    },
    unverified: {
        icon: CircleHelp,
        className:
            'border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900/40',
        iconClassName: 'text-slate-500 dark:text-slate-400',
    },
    needs_refresh: {
        icon: Clock,
        className:
            'border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/40',
        iconClassName: 'text-amber-600 dark:text-amber-400',
    },
};

const itemIcons: Record<
    EligibilityItem['status'],
    { icon: LucideIcon; className: string }
> = {
    passed: { icon: CircleCheck, className: 'text-emerald-600' },
    failed: { icon: CircleX, className: 'text-red-600' },
    unknown: { icon: CircleAlert, className: 'text-slate-400' },
};

/**
 * Overall eligibility status with the reason in plain language.
 */
export function EligibilityStatusCard({
    eligibility,
}: {
    eligibility: Eligibility;
}) {
    const { t, locale } = useTranslation();
    const style = statusStyles[eligibility.status];
    const Icon = style.icon;

    return (
        <div
            className={cn(
                'flex items-start gap-4 rounded-xl border p-5',
                style.className,
            )}
        >
            <Icon
                className={cn('mt-0.5 size-7 shrink-0', style.iconClassName)}
            />
            <div className="grid gap-1">
                <p className="text-lg font-semibold">
                    {t(`eligibility.status.${eligibility.status}`)}
                </p>
                <p className="text-sm text-muted-foreground">
                    {t(`eligibility.statusDescription.${eligibility.status}`)}
                </p>
                {eligibility.reason && (
                    <p className="text-sm">
                        {t(`eligibility.reasons.${eligibility.reason}`, {
                            date: eligibility.snapshot
                                ? formatDate(
                                      eligibility.snapshot.synced_at,
                                      locale,
                                  )
                                : '',
                            days: eligibility.rule?.max_data_age_days ?? '',
                        })}
                    </p>
                )}
            </div>
        </div>
    );
}

/**
 * One row per requirement: the student's value next to the requirement.
 */
export function EligibilityChecklist({
    eligibility,
}: {
    eligibility: Eligibility;
}) {
    const { t, translateKey, locale } = useTranslation();

    if (eligibility.items.length === 0) {
        return null;
    }

    const formatValue = (value: string | number | null): string =>
        value === null
            ? t('eligibility.values.none')
            : typeof value === 'number' || /^[0-9.]+$/.test(value)
              ? String(value)
              : translateKey(`eligibility.values.${value}`);

    const formatRequired = (item: EligibilityItem): string =>
        item.requirement === 'gpa' || item.requirement === 'credits'
            ? t('eligibility.minimum', { value: String(item.required) })
            : item.requirement === 'd_grades' || item.requirement === 'e_grades'
              ? t('eligibility.maximum', { value: String(item.required) })
              : formatValue(item.required);

    return (
        <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
            <ul className="divide-y">
                {eligibility.items.map((item) => {
                    const { icon: Icon, className } = itemIcons[item.status];

                    return (
                        <li
                            key={item.requirement}
                            className="flex items-center gap-4 px-5 py-4"
                        >
                            <Icon
                                className={cn('size-5 shrink-0', className)}
                            />
                            <div className="grid flex-1 gap-0.5">
                                <span className="font-medium">
                                    {t(
                                        `eligibility.requirements.${item.requirement}`,
                                    )}
                                </span>
                                <span className="text-sm text-muted-foreground">
                                    {t('eligibility.actualRequired', {
                                        actual: formatValue(item.actual),
                                        required: formatRequired(item),
                                    })}
                                </span>
                            </div>
                            <span
                                className={cn('text-sm font-medium', className)}
                            >
                                {t(`eligibility.itemStatus.${item.status}`)}
                            </span>
                        </li>
                    );
                })}
            </ul>
            {eligibility.snapshot && eligibility.rule && (
                <p className="border-t bg-muted/40 px-5 py-3 text-xs text-muted-foreground">
                    {t('eligibility.meta', {
                        date: formatDate(
                            eligibility.snapshot.synced_at,
                            locale,
                        ),
                        period:
                            eligibility.snapshot.academic_period_code ?? '–',
                        version: eligibility.rule.version,
                    })}
                </p>
            )}
        </div>
    );
}
