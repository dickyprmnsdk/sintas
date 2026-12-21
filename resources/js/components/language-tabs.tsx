import type { HTMLAttributes } from 'react';
import type { SegmentedTab } from '@/components/segmented-tabs';
import { SegmentedTabs } from '@/components/segmented-tabs';
import { updateLocale, useTranslation } from '@/hooks/use-translation';
import type { Locale } from '@/lib/i18n';

function LocaleCode({ code }: { code: string }) {
    return (
        <span className="-ml-1 rounded-sm border px-1 text-[10px] leading-4 font-semibold uppercase">
            {code}
        </span>
    );
}

export default function LanguageTabs(
    props: Omit<HTMLAttributes<HTMLDivElement>, 'onChange'>,
) {
    const { locale, t } = useTranslation();

    const tabs: SegmentedTab<Locale>[] = [
        {
            value: 'id',
            label: t('settings.language.indonesian'),
            prefix: <LocaleCode code="id" />,
        },
        {
            value: 'en',
            label: t('settings.language.english'),
            prefix: <LocaleCode code="en" />,
        },
    ];

    return (
        <SegmentedTabs
            tabs={tabs}
            value={locale}
            onChange={(next) => next !== locale && updateLocale(next)}
            {...props}
        />
    );
}
