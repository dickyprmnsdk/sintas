import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import TitleSubmissionController from '@/actions/App/Http/Controllers/Prodi/TitleSubmissionController';
import { DataTable, EditButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import {
    EligibilityChecklist,
    EligibilityStatusCard,
} from '@/components/eligibility-summary';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { TitleOptionList } from '@/components/title-option-list';
import type { TitleOption } from '@/components/title-option-list';
import { TitleStatusBadge } from '@/components/title-status-badge';
import type { TitleSubmissionStatus } from '@/components/title-status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Eligibility, ListFilters, Paginated } from '@/types';

type SubmissionRow = {
    id: number;
    options: TitleOption[];
    selected_option_id: number | null;
    status: TitleSubmissionStatus;
    submitted_at: string;
    decided_at: string | null;
    decided_by: string | null;
    decision_notes: string | null;
    eligibility: Eligibility;
    student: { nim: string; name: string; study_program: string };
    history: {
        id: number;
        titles: string[];
        chosen_title: string | null;
        status: TitleSubmissionStatus;
        submitted_at: string;
        decision_notes: string | null;
    }[];
};

type Props = {
    submissions: Paginated<SubmissionRow>;
    filters: ListFilters & { status: TitleSubmissionStatus };
    statuses: TitleSubmissionStatus[];
};

const DECISIONS = ['approved', 'revision_requested', 'rejected'] as const;

export default function TitleSubmissionsIndex({
    submissions,
    filters,
    statuses,
}: Props) {
    const { t, locale } = useTranslation();
    const [reviewing, setReviewing] = useState<SubmissionRow | null>(null);

    const columns: DataTableColumn<SubmissionRow>[] = [
        {
            header: t('thesis.review.columns.student'),

            cell: (row) => (
                <>
                    <div className="font-medium">{row.student.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.student.nim} · {row.student.study_program}
                    </div>
                </>
            ),
        },
        {
            header: t('thesis.review.columns.title'),
            className: 'whitespace-normal',
            cell: (row) => (
                <ol className="grid justify-items-center gap-1">
                    {row.options.map((option) => (
                        <li
                            key={option.id}
                            className={cn(
                                'flex gap-2',
                                option.id === row.selected_option_id &&
                                    'font-semibold text-emerald-700 dark:text-emerald-300',
                            )}
                        >
                            <span className="text-muted-foreground">
                                {option.position}.
                            </span>
                            <span className="line-clamp-1">{option.title}</span>
                        </li>
                    ))}
                </ol>
            ),
        },
        {
            header: t('thesis.review.columns.submittedAt'),
            cell: (row) => formatDate(row.submitted_at, locale),
        },
        {
            header: t('thesis.review.columns.status'),
            cell: (row) => <TitleStatusBadge status={row.status} />,
        },
        {
            header: t('table.actions'),
            className: 'w-32',
            cell: (row) => (
                <EditButton onClick={() => setReviewing(row)}>
                    {row.status === 'submitted'
                        ? t('thesis.review.review')
                        : t('thesis.review.view')}
                </EditButton>
            ),
        },
    ];

    return (
        <>
            <Head title={t('thesis.review.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('thesis.review.title')}
                    description={t('thesis.review.description')}
                />

                <DataTable
                    data={submissions}
                    filters={filters}
                    columns={columns}
                    filter={{
                        name: 'status',
                        value: filters.status,
                        label: t('table.filterStatus'),
                        options: statuses.map((status) => ({
                            value: status,
                            label: t(`thesis.status.${status}`),
                        })),
                    }}
                    searchPlaceholder={t('thesis.review.searchPlaceholder')}
                    emptyMessage={t('thesis.review.empty')}
                />
            </div>

            <Dialog
                open={reviewing !== null}
                onOpenChange={(open) => !open && setReviewing(null)}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-4xl">
                    {reviewing && (
                        <ReviewPanel
                            key={reviewing.id}
                            submission={reviewing}
                            onDecided={() => setReviewing(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

function ReviewPanel({
    submission,
    onDecided,
}: {
    submission: SubmissionRow;
    onDecided: () => void;
}) {
    const { t, locale } = useTranslation();
    const [decision, setDecision] =
        useState<(typeof DECISIONS)[number]>('approved');
    const [optionId, setOptionId] = useState<number | null>(null);
    const isPending = submission.status === 'submitted';

    return (
        <>
            <DialogHeader>
                <DialogTitle>{t('thesis.review.dialogTitle')}</DialogTitle>
            </DialogHeader>

            <div className="grid gap-1">
                <p className="text-sm text-muted-foreground">
                    {submission.student.name} · {submission.student.nim} ·{' '}
                    {submission.student.study_program}
                </p>
                <p className="text-xs text-muted-foreground">
                    {t('thesis.submission.submittedOn', {
                        date: formatDate(submission.submitted_at, locale),
                    })}
                </p>
            </div>

            {!isPending && (
                <div className="grid gap-2">
                    <p className="text-sm font-semibold">
                        {t('thesis.review.proposedTitles')}
                    </p>
                    <TitleOptionList
                        options={submission.options}
                        selectedOptionId={submission.selected_option_id}
                        showSummary
                    />
                </div>
            )}

            <div className="grid gap-3">
                <p className="text-sm font-semibold">
                    {t('thesis.review.eligibilityAtSubmission')}
                </p>
                <EligibilityStatusCard eligibility={submission.eligibility} />
                <EligibilityChecklist eligibility={submission.eligibility} />
            </div>

            {submission.history.length > 0 && (
                <div className="grid gap-2">
                    <p className="text-sm font-semibold">
                        {t('thesis.review.previousSubmissions')}
                    </p>
                    <ul className="grid gap-2">
                        {submission.history.map((previous) => (
                            <li
                                key={previous.id}
                                className="grid gap-1 rounded-lg border p-3 text-sm"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <ol className="grid list-decimal gap-0.5 pl-5">
                                        {previous.titles.map((title) => (
                                            <li
                                                key={title}
                                                className={cn(
                                                    title ===
                                                        previous.chosen_title &&
                                                        'font-semibold text-emerald-700 dark:text-emerald-300',
                                                )}
                                            >
                                                {title}
                                            </li>
                                        ))}
                                    </ol>
                                    <TitleStatusBadge
                                        status={previous.status}
                                    />
                                </div>
                                {previous.decision_notes && (
                                    <p className="whitespace-pre-line text-muted-foreground">
                                        {previous.decision_notes}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {isPending ? (
                <Form
                    {...TitleSubmissionController.decide.form(submission.id)}
                    transform={(data) => ({
                        ...data,
                        decision,
                        option_id: decision === 'approved' ? optionId : null,
                    })}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onDecided}
                    className="grid gap-4 border-t pt-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label>{t('thesis.review.decision')}</Label>
                                <div className="grid gap-2 sm:grid-cols-3">
                                    {DECISIONS.map((option) => (
                                        <button
                                            key={option}
                                            type="button"
                                            onClick={() => setDecision(option)}
                                            aria-pressed={decision === option}
                                            className={cn(
                                                'rounded-lg border p-3 text-sm font-medium transition-colors',
                                                decision === option
                                                    ? 'border-primary bg-muted'
                                                    : 'hover:bg-muted/50',
                                            )}
                                        >
                                            {t(
                                                `thesis.review.decisions.${option}`,
                                            )}
                                        </button>
                                    ))}
                                </div>
                                <InputError message={errors.decision} />
                            </div>
                            <div className="grid gap-2">
                                <Label>
                                    {decision === 'approved'
                                        ? t('thesis.review.chooseTitle')
                                        : t('thesis.review.proposedTitles')}
                                </Label>
                                <div
                                    className="grid gap-2"
                                    role={
                                        decision === 'approved'
                                            ? 'radiogroup'
                                            : undefined
                                    }
                                >
                                    {submission.options.map((option) => {
                                        const isSelectable =
                                            decision === 'approved';
                                        const isSelected =
                                            isSelectable &&
                                            optionId === option.id;

                                        return (
                                            <button
                                                key={option.id}
                                                type="button"
                                                role={
                                                    isSelectable
                                                        ? 'radio'
                                                        : undefined
                                                }
                                                aria-checked={
                                                    isSelectable
                                                        ? isSelected
                                                        : undefined
                                                }
                                                disabled={!isSelectable}
                                                onClick={() =>
                                                    setOptionId(option.id)
                                                }
                                                className={cn(
                                                    'flex items-start gap-3 rounded-lg border p-3 text-left text-sm transition-colors disabled:cursor-default',
                                                    isSelectable &&
                                                        'hover:bg-muted/50',
                                                    isSelected &&
                                                        'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500 hover:bg-emerald-50 dark:bg-emerald-950/40',
                                                )}
                                            >
                                                <span
                                                    className={cn(
                                                        'flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold',
                                                        isSelected &&
                                                            'bg-emerald-600 text-white',
                                                    )}
                                                >
                                                    {option.position}
                                                </span>
                                                <span className="grid gap-1">
                                                    <span className="font-medium">
                                                        {option.title}
                                                    </span>
                                                    <span className="whitespace-pre-line text-muted-foreground">
                                                        {option.summary}
                                                    </span>
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>
                                <InputError message={errors.option_id} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="notes">
                                    {t('thesis.review.notes')}
                                </Label>
                                <Textarea
                                    id="notes"
                                    name="notes"
                                    rows={4}
                                    maxLength={2000}
                                    placeholder={t(
                                        'thesis.review.notesPlaceholder',
                                    )}
                                />
                                <InputError message={errors.notes} />
                            </div>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        {t('common.cancel')}
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>
                                    {t('thesis.review.submitDecision')}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            ) : (
                <div className="grid gap-2 border-t pt-4 text-sm">
                    {submission.decided_by && submission.decided_at && (
                        <p className="text-muted-foreground">
                            {t('thesis.review.decidedBy', {
                                name: submission.decided_by,
                                date: formatDate(submission.decided_at, locale),
                            })}
                        </p>
                    )}
                    {submission.decision_notes && (
                        <p className="whitespace-pre-line">
                            {submission.decision_notes}
                        </p>
                    )}
                </div>
            )}
        </>
    );
}

TitleSubmissionsIndex.layout = {
    breadcrumbs: [
        {
            title: 'thesis.review.title',
            href: TitleSubmissionController.index(),
        },
    ],
};
