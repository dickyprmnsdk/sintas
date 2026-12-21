import { CheckCircle2 } from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export type TitleOption = {
    id: number;
    position: number;
    title: string;
    summary: string;
};

/**
 * The alternative titles of one submission, numbered by the student's
 * preference, with the title the Kaprodi approved highlighted.
 */
export function TitleOptionList({
    options,
    selectedOptionId,
    showSummary = false,
}: {
    options: TitleOption[];
    selectedOptionId: number | null;
    showSummary?: boolean;
}) {
    const { t } = useTranslation();

    return (
        <ol className="grid gap-2">
            {options.map((option) => {
                const isChosen = option.id === selectedOptionId;

                return (
                    <li
                        key={option.id}
                        className={cn(
                            'flex items-start gap-3 rounded-lg border px-3 py-2 text-sm',
                            isChosen &&
                                'border-emerald-300 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-950/40',
                        )}
                    >
                        <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold">
                            {option.position}
                        </span>
                        <span className="grid flex-1 gap-1">
                            <span className="font-medium">{option.title}</span>
                            {showSummary && (
                                <span className="whitespace-pre-line text-muted-foreground">
                                    {option.summary}
                                </span>
                            )}
                        </span>
                        {isChosen && (
                            <span className="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                <CheckCircle2 className="size-4" />
                                {t('thesis.submission.chosen')}
                            </span>
                        )}
                    </li>
                );
            })}
        </ol>
    );
}
