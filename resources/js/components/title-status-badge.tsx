import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export type TitleSubmissionStatus =
    | 'submitted'
    | 'revision_requested'
    | 'rejected'
    | 'approved';

const styles: Record<TitleSubmissionStatus, string> = {
    submitted:
        'border-transparent bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-200',
    revision_requested:
        'border-transparent bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200',
    rejected:
        'border-transparent bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-200',
    approved:
        'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200',
};

export function TitleStatusBadge({
    status,
}: {
    status: TitleSubmissionStatus;
}) {
    const { t } = useTranslation();

    return (
        <Badge className={cn(styles[status])}>
            {t(`thesis.status.${status}`)}
        </Badge>
    );
}
