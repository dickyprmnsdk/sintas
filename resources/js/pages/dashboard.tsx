import { Head, Link, usePage } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useState } from 'react';
import {
    EligibilityChecklist,
    EligibilityStatusCard,
} from '@/components/eligibility-summary';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/format';
import { menuIcon } from '@/lib/menu-icons';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import type { Eligibility, NavigationItem, NavigationLink } from '@/types';

type Tone = 'default' | 'attention' | 'success';

type Card = {
    key: string;
    value: number | string | null;
    href: string;
    tone: Tone;
};

type Section = {
    role: 'kaprodi' | 'sekprodi' | 'dosen' | 'mahasiswa';
    cards: Card[];
};

type Props = {
    sections: Section[];
    eligibility: Eligibility | null;
};

/** Cards whose value is a date rather than a count. */
const DATE_CARDS = ['supervisionDeadline'];

const toneStyles: Record<Tone, string> = {
    default: 'border-border',
    attention:
        'border-amber-300 bg-amber-50/60 dark:border-amber-800 dark:bg-amber-950/30',
    success: 'border-border',
};

const valueStyles: Record<Tone, string> = {
    default: 'text-foreground',
    attention: 'text-amber-700 dark:text-amber-300',
    success: 'text-emerald-700 dark:text-emerald-400',
};

/**
 * Every page in the user's menu becomes a quick action, in sidebar order;
 * the dashboard itself is left out.
 */
function quickActions(navigation: NavigationItem[]): NavigationLink[] {
    return navigation.flatMap((item) => {
        if (item.tag === 'dashboard') {
            return [];
        }

        const links = item.children.filter((child) => child.href !== null);

        return links.length > 0 ? links : item.href !== null ? [item] : [];
    });
}

/**
 * Indonesian parts of the day: pagi until 10, siang until 14, sore until 17,
 * malam after that and before dawn.
 */
function partOfDay(
    hour: number,
): 'morning' | 'afternoon' | 'evening' | 'night' {
    if (hour >= 4 && hour < 11) {
        return 'morning';
    }

    if (hour >= 11 && hour < 15) {
        return 'afternoon';
    }

    if (hour >= 15 && hour < 18) {
        return 'evening';
    }

    return 'night';
}

export default function Dashboard({ sections, eligibility }: Props) {
    const { t, translateKey, locale } = useTranslation();
    const { auth, navigation } = usePage().props as unknown as {
        auth: { user: { name: string } };
        navigation: NavigationItem[];
    };
    const actions = quickActions(navigation ?? []);
    const cards = sections.flatMap((section) => section.cards);

    const formatValue = (card: Card): string => {
        if (card.key === 'stage') {
            return translateKey(`dashboard.stages.${String(card.value)}`);
        }

        if (DATE_CARDS.includes(card.key)) {
            return card.value === null
                ? '–'
                : formatDate(String(card.value), locale);
        }

        return String(card.value ?? 0);
    };

    return (
        <>
            <Head title={t('nav.dashboard')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t(
                        `dashboard.greeting.${partOfDay(new Date().getHours())}`,
                        {
                            name: auth.user.name,
                        },
                    )}
                    description={t('dashboard.description')}
                />

                {cards.length > 0 && (
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                        {cards.map((card) => (
                            <Link
                                key={card.key}
                                href={card.href}
                                className={cn(
                                    'group flex flex-col gap-1 rounded-xl border bg-card p-4 shadow-xs transition hover:shadow-sm',
                                    toneStyles[card.tone],
                                )}
                            >
                                <span className="text-xs text-muted-foreground">
                                    {translateKey(
                                        `dashboard.cards.${card.key}`,
                                    )}
                                </span>
                                <span
                                    className={cn(
                                        'flex items-center justify-between gap-2 text-2xl font-semibold',
                                        typeof card.value !== 'number' &&
                                            'text-base',
                                        valueStyles[card.tone],
                                    )}
                                >
                                    {formatValue(card)}
                                    <ChevronRight className="size-4 shrink-0 text-muted-foreground transition group-hover:translate-x-0.5" />
                                </span>
                            </Link>
                        ))}
                    </div>
                )}

                {eligibility && (
                    <EligibilitySection eligibility={eligibility} />
                )}

                <section className="flex flex-col gap-3">
                    <h2 className="text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                        {t('dashboard.quickActions')}
                    </h2>
                    {actions.length === 0 ? (
                        <p className="rounded-xl border border-dashed bg-card px-6 py-10 text-center text-sm text-muted-foreground">
                            {t('dashboard.noActions')}
                        </p>
                    ) : (
                        <div className="grid grid-cols-[repeat(auto-fill,minmax(15rem,1fr))] gap-2">
                            {actions.map((link) => {
                                const Icon = menuIcon(link.icon);

                                return (
                                    <Link
                                        key={link.tag}
                                        href={link.href!}
                                        title={link.title}
                                        className="group flex h-11 min-w-0 items-center gap-2.5 rounded-lg border bg-card px-2 shadow-xs transition hover:border-primary/40 hover:bg-muted/40"
                                    >
                                        <span className="flex size-7 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary transition group-hover:bg-primary group-hover:text-primary-foreground">
                                            <Icon className="size-4" />
                                        </span>
                                        <span className="truncate text-sm font-medium">
                                            {link.title}
                                        </span>
                                    </Link>
                                );
                            })}
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

function EligibilitySection({ eligibility }: { eligibility: Eligibility }) {
    const { t } = useTranslation();
    const [isOpen, setIsOpen] = useState(eligibility.status !== 'eligible');

    return (
        <section className="flex flex-col gap-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                    {t('dashboard.eligibilityTitle')}
                </h2>
                {eligibility.items.length > 0 && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => setIsOpen((open) => !open)}
                    >
                        {isOpen
                            ? t('dashboard.eligibilityHide')
                            : t('dashboard.eligibilityDetails')}
                    </Button>
                )}
            </div>
            <EligibilityStatusCard eligibility={eligibility} />
            {isOpen && <EligibilityChecklist eligibility={eligibility} />}
        </section>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'nav.dashboard',
            href: dashboard(),
        },
    ],
};
