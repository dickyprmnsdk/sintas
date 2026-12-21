import type { LucideIcon } from 'lucide-react';
import type { HTMLAttributes, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type SegmentedTab<T extends string> = {
    value: T;
    label: string;
    icon?: LucideIcon;
    /** Custom leading visual, e.g. a language code badge. */
    prefix?: ReactNode;
};

/**
 * Pill-style option switcher used for appearance and language settings.
 */
export function SegmentedTabs<T extends string>({
    tabs,
    value,
    onChange,
    className,
    ...props
}: {
    tabs: SegmentedTab<T>[];
    value: T;
    onChange: (value: T) => void;
} & Omit<HTMLAttributes<HTMLDivElement>, 'onChange'>) {
    return (
        <div
            role="radiogroup"
            className={cn(
                'inline-flex gap-1 rounded-lg bg-neutral-100 p-1 dark:bg-neutral-800',
                className,
            )}
            {...props}
        >
            {tabs.map(({ value: tabValue, icon: Icon, label, prefix }) => (
                <button
                    key={tabValue}
                    type="button"
                    role="radio"
                    aria-checked={value === tabValue}
                    onClick={() => onChange(tabValue)}
                    className={cn(
                        'flex items-center rounded-md px-3.5 py-1.5 transition-colors',
                        value === tabValue
                            ? 'bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100'
                            : 'text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60',
                    )}
                >
                    {Icon && <Icon className="-ml-1 h-4 w-4" />}
                    {prefix}
                    <span className="ml-1.5 text-sm">{label}</span>
                </button>
            ))}
        </div>
    );
}
