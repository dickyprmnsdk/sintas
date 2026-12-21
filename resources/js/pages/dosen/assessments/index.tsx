import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import AssessmentController from '@/actions/App/Http/Controllers/Dosen/AssessmentController';
import { DataTable, EditButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { FormField } from '@/components/form-field';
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
import { Textarea } from '@/components/ui/textarea';
import { useBoardRole } from '@/hooks/use-board-role';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import dosen from '@/routes/dosen';
import type { ListFilters, Paginated } from '@/types';

type ScheduleRow = {
    id: number;
    type: 'proposal_seminar' | 'final_defense';
    student: { name: string; nim: string };
    thesis_title: string | null;
    starts_at: string;
    has_started: boolean;
    is_assessor: boolean;
    role: { kind: 'supervisor' | 'examiner'; position: number } | null;
    is_finalized: boolean;
    rubric: {
        version: number;
        passing_score: number;
        components: { id: number; name: string; weight: number }[];
    } | null;
    assessment: {
        total_score: number;
        notes: string | null;
        submitted_at: string;
        scores: Record<string, number>;
    } | null;
};

export default function AssessmentsIndex({
    schedules,
    filters,
}: {
    schedules: Paginated<ScheduleRow>;
    filters: ListFilters;
}) {
    const { t, locale } = useTranslation();
    const boardRole = useBoardRole();
    const [assessing, setAssessing] = useState<ScheduleRow | null>(null);

    const columns: DataTableColumn<ScheduleRow>[] = [
        {
            header: t('activities.assessments.columns.student'),
            className: 'whitespace-normal',
            cell: (row) => (
                <>
                    <div className="font-medium">{row.student.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.student.nim}
                    </div>
                </>
            ),
        },
        {
            header: t('activities.assessments.columns.activity'),
            cell: (row) => t(`activities.types.${row.type}`),
        },
        {
            header: t('activities.assessments.columns.time'),
            cell: (row) => formatDateTime(row.starts_at, locale),
        },
        {
            header: t('activities.assessments.columns.role'),
            cell: (row) =>
                row.role ? (
                    <Badge variant="secondary">
                        {boardRole(row.type, row.role.kind, row.role.position)}
                    </Badge>
                ) : (
                    '–'
                ),
        },
        {
            header: t('activities.assessments.columns.score'),
            cell: (row) =>
                row.assessment ? (
                    <span className="font-semibold">
                        {row.assessment.total_score.toFixed(2)}
                    </span>
                ) : (
                    <span className="text-muted-foreground">
                        {t('activities.assessments.notSubmitted')}
                    </span>
                ),
        },
        {
            header: t('table.actions'),
            className: 'w-40',
            cell: (row) => {
                if (row.is_finalized) {
                    return (
                        <Badge variant="outline">
                            {t('activities.assessments.finalized')}
                        </Badge>
                    );
                }

                if (!row.has_started) {
                    return (
                        <span className="text-xs text-muted-foreground">
                            {t('activities.assessments.notStarted')}
                        </span>
                    );
                }

                if (!row.rubric) {
                    return (
                        <span className="text-xs text-muted-foreground">
                            {t('activities.assessments.noRubric')}
                        </span>
                    );
                }

                return (
                    row.is_assessor && (
                        <EditButton onClick={() => setAssessing(row)}>
                            {row.assessment
                                ? t('activities.assessments.edit')
                                : t('activities.assessments.assess')}
                        </EditButton>
                    )
                );
            },
        },
    ];

    return (
        <>
            <Head title={t('activities.assessments.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.assessments.title')}
                    description={t('activities.assessments.description')}
                />

                <DataTable
                    data={schedules}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'activities.assessments.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.assessments.empty')}
                />
            </div>

            <Dialog
                open={assessing !== null}
                onOpenChange={(open) => !open && setAssessing(null)}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    {assessing?.rubric && (
                        <AssessmentForm
                            key={assessing.id}
                            schedule={assessing}
                            onSuccess={() => setAssessing(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

function AssessmentForm({
    schedule,
    onSuccess,
}: {
    schedule: ScheduleRow;
    onSuccess: () => void;
}) {
    const { t } = useTranslation();
    const rubric = schedule.rubric!;
    const [scores, setScores] = useState<Record<string, string>>(() =>
        Object.fromEntries(
            rubric.components.map((component) => [
                String(component.id),
                schedule.assessment?.scores[component.id] !== undefined
                    ? String(schedule.assessment.scores[component.id])
                    : '',
            ]),
        ),
    );
    const [notes, setNotes] = useState(schedule.assessment?.notes ?? '');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const total = rubric.components.reduce(
        (sum, component) =>
            sum +
            ((Number(scores[component.id]) || 0) * component.weight) / 100,
        0,
    );

    function submit(event: React.FormEvent): void {
        event.preventDefault();
        router.put(
            AssessmentController.store.url(schedule.id),
            { scores, notes },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (bag) => setErrors(bag),
                onSuccess,
            },
        );
    }

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {t('activities.assessments.dialogTitle', {
                        name: schedule.student.name,
                    })}
                </DialogTitle>
                <DialogDescription>
                    {t('activities.assessments.rubricInfo', {
                        version: rubric.version,
                        passing: rubric.passing_score,
                    })}
                </DialogDescription>
            </DialogHeader>

            <form onSubmit={submit} className="grid gap-4">
                {rubric.components.map((component) => (
                    <FormField
                        key={component.id}
                        id={`score-${component.id}`}
                        label={`${component.name} (${component.weight}%)`}
                        error={errors[`scores.${component.id}`]}
                    >
                        <Input
                            id={`score-${component.id}`}
                            type="number"
                            min={0}
                            max={100}
                            step="0.01"
                            required
                            value={scores[component.id] ?? ''}
                            onChange={(event) =>
                                setScores({
                                    ...scores,
                                    [component.id]: event.target.value,
                                })
                            }
                        />
                    </FormField>
                ))}
                <InputError message={errors.scores} />
                <p className="text-right text-lg font-semibold">
                    {t('activities.assessments.total', {
                        total: total.toFixed(2),
                    })}
                </p>
                <FormField
                    id="notes"
                    label={t('activities.assessments.notes')}
                    error={errors.notes}
                >
                    <Textarea
                        id="notes"
                        rows={3}
                        maxLength={2000}
                        value={notes}
                        onChange={(event) => setNotes(event.target.value)}
                    />
                </FormField>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button type="button" variant="outline">
                            {t('common.cancel')}
                        </Button>
                    </DialogClose>
                    <Button disabled={processing}>{t('common.save')}</Button>
                </DialogFooter>
            </form>
        </>
    );
}

AssessmentsIndex.layout = {
    breadcrumbs: [
        {
            title: 'activities.assessments.title',
            href: dosen.assessments.index(),
        },
    ],
};
