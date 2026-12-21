import { Head, setLayoutProps, usePage } from '@inertiajs/react';
import { Construction } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    /** Translation key of the menu name, e.g. "nav.rooms". */
    title: string;
    /** Translation key of the menu description, e.g. "placeholder.rooms". */
    description: string;
    /** Development phase, e.g. "1C". */
    phase: string;
};

/**
 * Placeholder for a planned menu whose route and access rule already exist
 * but whose feature has not been built yet.
 */
export default function UnderConstruction({
    title,
    description,
    phase,
}: Props) {
    const { url } = usePage();
    const { t, translateKey } = useTranslation();
    const translatedTitle = translateKey(title);

    setLayoutProps({ breadcrumbs: [{ title, href: url }] });

    return (
        <>
            <Head title={translatedTitle} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={translatedTitle}
                    description={translateKey(description)}
                />

                <div className="flex flex-col items-center justify-center gap-4 rounded-xl border border-dashed bg-card px-6 py-16 text-center">
                    <div className="flex size-14 items-center justify-center rounded-full bg-muted">
                        <Construction className="size-7 text-muted-foreground" />
                    </div>
                    <div className="space-y-1">
                        <p className="text-lg font-semibold">
                            {t('placeholder.heading')}
                        </p>
                        <p className="max-w-md text-sm text-muted-foreground">
                            {t('placeholder.body')}
                        </p>
                    </div>
                    <Badge variant="secondary">
                        {t('placeholder.phase', { phase })}
                    </Badge>
                </div>
            </div>
        </>
    );
}
