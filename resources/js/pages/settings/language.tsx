import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import LanguageTabs from '@/components/language-tabs';
import { useTranslation } from '@/hooks/use-translation';
import { edit as editLanguage } from '@/routes/language';

export default function Language() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('settings.language.headTitle')} />

            <h1 className="sr-only">{t('settings.language.headTitle')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('settings.language.title')}
                    description={t('settings.language.description')}
                />
                <LanguageTabs />
            </div>
        </>
    );
}

Language.layout = {
    breadcrumbs: [
        {
            title: 'settings.language.headTitle',
            href: editLanguage(),
        },
    ],
};
