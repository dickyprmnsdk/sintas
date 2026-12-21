import { Form, Head } from '@inertiajs/react';
import { CheckCircle2, Download } from 'lucide-react';
import { useState } from 'react';
import ExaminationResultController from '@/actions/App/Http/Controllers/Prodi/ExaminationResultController';
import { DataTable, EditButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useBoardRole } from '@/hooks/use-board-role';
import { useCan } from '@/hooks/use-can';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ListFilters, Paginated } from '@/types';

type Outcome = 'passed' | 'passed_with_revision' | 'failed';
type State = 'pending' | 'finalized';

type ScheduleRow = {
    id: number;
    type: 'proposal_seminar' | 'final_defense';
    student: { name: string; nim: string };
    starts_at: string;
    assessors: {
        role: 'supervisor' | 'examiner';
        position: number;
        name: string;
        total_score: number | null;
    }[];
    is_complete: boolean;
    final_score: number | null;
    passing_score: number | null;
    recommendation: Outcome | null;
    has_started: boolean;
    result: {
        final_score: number | null;
        minutes_url: string | null;
        outcome: Outcome;
        notes: string | null;
        finalized_by: string | null;
        finalized_at: string;
    } | null;
};

const STATES: State[] = ['pending', 'finalized'];

export default function ExaminationResultsIndex({
    schedules,
    filters,
    outcomes,
}: {
    schedules: Paginated<ScheduleRow>;
    filters: ListFilters & { state: State };
    outcomes: Outcome[];
}) {
    const { t, locale } = useTranslation();
    const { can } = useCan();
    const boardRole = useBoardRole();
    const [selected, setSelected] = useState<ScheduleRow | null>(null);

    const columns: DataTableColumn<ScheduleRow>[] = [
        {
            header: t('activities.results.columns.student'),
            className: 'whitespace-normal',
            cell: (row) => (
                <>
                    <div className="font-medium">{row.student.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.student.nim} · {t(`activities.types.${row.type}`)}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {formatDateTime(row.starts_at, locale)}
                    </div>
                </>
            ),
        },
        {
            header: t('activities.results.columns.assessors'),
            className: 'whitespace-normal',
            cell: (row) => (
                <ul className="grid gap-0.5 text-sm">
                    {row.assessors.map((assessor) => (
                        <li key={`${assessor.role}-${assessor.position}`}>
                            <span className="text-muted-foreground">
                                {boardRole(
                                    row.type,
                                    assessor.role,
                                    assessor.position,
                                )}
                                :
                            </span>{' '}
                            {assessor.name}{' '}
                            <span
                                className={cn(
                                    'text-xs',
                                    assessor.total_score === null
                                        ? 'text-amber-700 dark:text-amber-300'
                                        : 'font-semibold',
                                )}
                            >
                                (
                                {assessor.total_score === null
                                    ? t('activities.results.notScored')
                                    : assessor.total_score.toFixed(2)}
                                )
                            </span>
                        </li>
                    ))}
                </ul>
            ),
        },
        {
            header: t('activities.results.columns.score'),
            cell: (row) => {
                const score = row.result
                    ? row.result.final_score
                    : row.final_score;
                const scored = row.assessors.filter(
                    (assessor) => assessor.total_score !== null,
                ).length;

                return (
                    <div className="grid justify-items-center gap-0.5">
                        <span className="font-semibold">
                            {row.is_complete && score !== null
                                ? score.toFixed(2)
                                : '–'}
                        </span>
                        {!row.result && (
                            <span className="text-xs text-muted-foreground">
                                {t('activities.results.scoredCount', {
                                    count: scored,
                                    total: row.assessors.length,
                                })}
                            </span>
                        )}
                    </div>
                );
            },
        },
        {
            header: t('activities.results.columns.outcome'),
            cell: (row) =>
                row.result ? (
                    <Badge>
                        <CheckCircle2 />
                        {t(`activities.outcomes.${row.result.outcome}`)}
                    </Badge>
                ) : (
                    <span className="text-xs text-muted-foreground">
                        {row.has_started
                            ? t('activities.results.waiting')
                            : t('activities.results.notStarted')}
                    </span>
                ),
        },
        {
            header: t('table.actions'),
            className: 'w-36',
            cell: (row) =>
                row.result ? (
                    <EditButton onClick={() => setSelected(row)}>
                        {t('activities.results.view')}
                    </EditButton>
                ) : (
                    can('finalize-examination-results') && (
                        <EditButton
                            disabled={!row.has_started}
                            onClick={() => setSelected(row)}
                        >
                            {t('activities.results.finalize')}
                        </EditButton>
                    )
                ),
        },
    ];

    return (
        <>
            <Head title={t('activities.results.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.results.title')}
                    description={t('activities.results.description')}
                />

                <DataTable
                    data={schedules}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'activities.results.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.results.empty')}
                    filter={{
                        name: 'state',
                        value: filters.state,
                        label: t('table.filterStatus'),
                        options: STATES.map((state) => ({
                            value: state,
                            label: t(`activities.results.states.${state}`),
                        })),
                    }}
                />
            </div>

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => !open && setSelected(null)}
            >
                <DialogContent className="sm:max-w-xl">
                    {selected && (
                        <ResultPanel
                            key={selected.id}
                            schedule={selected}
                            outcomes={outcomes}
                            onSuccess={() => setSelected(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

function ResultPanel({
    schedule,
    outcomes,
    onSuccess,
}: {
    schedule: ScheduleRow;
    outcomes: Outcome[];
    onSuccess: () => void;
}) {
    const { t, locale } = useTranslation();
    const boardRole = useBoardRole();
    const [outcome, setOutcome] = useState<Outcome>(
        schedule.recommendation ?? 'passed',
    );

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {t('activities.results.dialogTitle', {
                        name: schedule.student.name,
                    })}
                </DialogTitle>
                <DialogDescription>
                    {t(`activities.types.${schedule.type}`)} ·{' '}
                    {formatDateTime(schedule.starts_at, locale)}
                </DialogDescription>
            </DialogHeader>

            {schedule.result ? (
                <div className="grid gap-2 text-sm">
                    <Badge className="justify-self-start">
                        {t(`activities.outcomes.${schedule.result.outcome}`)}
                    </Badge>
                    {schedule.result.final_score !== null && (
                        <p>
                            {t('activities.registration.finalScore', {
                                score: schedule.result.final_score.toFixed(2),
                            })}
                        </p>
                    )}
                    {schedule.result.minutes_url && (
                        <a
                            href={schedule.result.minutes_url}
                            className="inline-flex items-center gap-1.5 justify-self-start font-medium text-primary underline-offset-4 hover:underline"
                        >
                            <Download className="size-4" />
                            {t('activities.results.downloadMinutes')}
                        </a>
                    )}
                    {schedule.result.notes && (
                        <p className="whitespace-pre-line">
                            {schedule.result.notes}
                        </p>
                    )}
                    {schedule.result.finalized_by && (
                        <p className="text-muted-foreground">
                            {t('activities.results.finalizedBy', {
                                name: schedule.result.finalized_by,
                                date: formatDateTime(
                                    schedule.result.finalized_at,
                                    locale,
                                ),
                            })}
                        </p>
                    )}
                </div>
            ) : (
                <Form
                    {...ExaminationResultController.finalize.form(schedule.id)}
                    transform={(data) => ({ ...data, outcome })}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onSuccess}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2 rounded-lg border p-3 text-sm">
                                <p className="font-semibold">
                                    {t('activities.results.report')}
                                </p>
                                <ul className="grid gap-1">
                                    {schedule.assessors.map((assessor) => (
                                        <li
                                            key={`${assessor.role}-${assessor.position}`}
                                            className="flex justify-between gap-3"
                                        >
                                            <span>
                                                <span className="text-muted-foreground">
                                                    {boardRole(
                                                        schedule.type,
                                                        assessor.role,
                                                        assessor.position,
                                                    )}
                                                    :
                                                </span>{' '}
                                                {assessor.name}
                                            </span>
                                            <span
                                                className={cn(
                                                    'shrink-0',
                                                    assessor.total_score ===
                                                        null
                                                        ? 'text-amber-700 dark:text-amber-300'
                                                        : 'font-semibold',
                                                )}
                                            >
                                                {assessor.total_score === null
                                                    ? t(
                                                          'activities.results.notScored',
                                                      )
                                                    : assessor.total_score.toFixed(
                                                          2,
                                                      )}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                                {schedule.is_complete &&
                                schedule.final_score !== null ? (
                                    <p className="border-t pt-2">
                                        {t('activities.results.average', {
                                            score: schedule.final_score.toFixed(
                                                2,
                                            ),
                                        })}
                                        {schedule.passing_score !== null &&
                                            ` · ${t('activities.results.passingScore', { score: schedule.passing_score.toFixed(2) })}`}
                                        {schedule.recommendation && (
                                            <span className="mt-1 block font-medium">
                                                {t(
                                                    'activities.results.recommendation',
                                                    {
                                                        outcome: t(
                                                            `activities.outcomes.${schedule.recommendation}`,
                                                        ),
                                                    },
                                                )}
                                            </span>
                                        )}
                                    </p>
                                ) : (
                                    <p className="border-t pt-2 text-amber-700 dark:text-amber-300">
                                        {t('activities.results.waitingScores')}
                                    </p>
                                )}
                            </div>
                            <div className="grid gap-2">
                                <Label>{t('activities.results.outcome')}</Label>
                                <div className="grid gap-2 sm:grid-cols-3">
                                    {outcomes.map((option) => (
                                        <button
                                            key={option}
                                            type="button"
                                            aria-pressed={outcome === option}
                                            onClick={() => setOutcome(option)}
                                            className={cn(
                                                'rounded-lg border p-3 text-sm font-medium transition-colors',
                                                outcome === option
                                                    ? 'border-primary bg-muted'
                                                    : 'hover:bg-muted/50',
                                            )}
                                        >
                                            {t(`activities.outcomes.${option}`)}
                                        </button>
                                    ))}
                                </div>
                                <InputError message={errors.outcome} />
                            </div>
                            <div className="grid gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="minutes">
                                        {t('activities.results.minutes')}
                                    </Label>
                                    <Input
                                        id="minutes"
                                        name="minutes"
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        {t('activities.results.minutesHint')}
                                    </p>
                                    <InputError message={errors.minutes} />
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="notes">
                                    {t('activities.results.notes')}
                                </Label>
                                <Textarea
                                    id="notes"
                                    name="notes"
                                    rows={3}
                                    maxLength={2000}
                                    placeholder={t(
                                        'activities.results.notesPlaceholder',
                                    )}
                                />
                                <InputError message={errors.notes} />
                            </div>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        {t('common.cancel')}
                                    </Button>
                                </DialogClose>
                                <Button
                                    disabled={
                                        processing || !schedule.is_complete
                                    }
                                >
                                    {t('activities.results.finalize')}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </>
    );
}

ExaminationResultsIndex.layout = {
    breadcrumbs: [
        {
            title: 'activities.results.title',
            href: ExaminationResultController.index(),
        },
    ],
};
