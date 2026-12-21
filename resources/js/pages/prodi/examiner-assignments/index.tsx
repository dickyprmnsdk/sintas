import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import ExaminerAssignmentController from '@/actions/App/Http/Controllers/Prodi/ExaminerAssignmentController';
import { DataTable, EditButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { FormField } from '@/components/form-field';
import { OverQuotaConfirm } from '@/components/over-quota-confirm';
import Heading from '@/components/heading';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useCan } from '@/hooks/use-can';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { ListFilters, Paginated } from '@/types';

type Person = {
    lecturer_id: number;
    name: string;
    decree_number?: string | null;
};

type ThesisRow = {
    id: number;
    stage: 'proposal_seminar' | 'final_defense';
    examiner_positions: number[];
    title: string | null;
    student: { nim: string; name: string; study_program: string };
    supervisors: {
        position: number;
        assesses: boolean;
        lecturer_id: number;
        name: string;
    }[];
    examiners: Partial<Record<'1' | '2', Person>>;
    history: {
        position: number;
        name: string;
        ended_at: string | null;
        end_reason: string | null;
    }[];
};

type LecturerOption = {
    id: number;
    name: string;
    semester_examinations_count: number;
};

type Workload = { quota: number | null; semester: string | null };

export default function ExaminerAssignmentsIndex({
    theses,
    filters,
    workload,
    lecturers,
}: {
    theses: Paginated<ThesisRow>;
    filters: ListFilters;
    workload: Workload;
    lecturers: LecturerOption[];
}) {
    const { t } = useTranslation();
    const { can } = useCan();
    const [editing, setEditing] = useState<ThesisRow | null>(null);

    const examinerCell = (row: ThesisRow, position: '1' | '2') => {
        const examiner = row.examiners[position];

        if (!row.examiner_positions.includes(Number(position))) {
            return (
                <span className="text-xs text-muted-foreground">
                    {t('activities.examiners.notNeeded')}
                </span>
            );
        }

        return examiner ? (
            <div className="grid">
                <span>{examiner.name}</span>
                {examiner.decree_number && (
                    <span className="text-xs text-muted-foreground">
                        {t('common.decree', { number: examiner.decree_number })}
                    </span>
                )}
            </div>
        ) : (
            <span className="text-muted-foreground">
                {t('activities.examiners.notAssigned')}
            </span>
        );
    };

    const columns: DataTableColumn<ThesisRow>[] = [
        {
            header: t('activities.examiners.columns.student'),
            className: 'whitespace-normal',
            cell: (row) => (
                <>
                    <div className="font-medium">{row.student.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.student.nim} · {row.student.study_program}
                    </div>
                    <Badge variant="secondary" className="mt-1">
                        {t(`activities.types.${row.stage}`)}
                    </Badge>
                    {row.title && (
                        <div className="mt-1 line-clamp-2 text-xs">
                            {row.title}
                        </div>
                    )}
                </>
            ),
        },
        {
            header: t('activities.examiners.columns.supervisors'),
            className: 'whitespace-normal',
            cell: (row) => (
                <div className="grid gap-0.5 text-sm">
                    {row.supervisors.map((supervisor) => (
                        <span
                            key={supervisor.position}
                            className={cn(
                                !supervisor.assesses &&
                                    'text-muted-foreground line-through',
                            )}
                            title={
                                supervisor.assesses
                                    ? undefined
                                    : t('activities.examiners.notOnPanel')
                            }
                        >
                            {supervisor.position}. {supervisor.name}
                        </span>
                    ))}
                </div>
            ),
        },
        {
            header: t('activities.examiners.columns.examiner1'),
            cell: (row) => examinerCell(row, '1'),
        },
        {
            header: t('activities.examiners.columns.examiner2'),
            cell: (row) => examinerCell(row, '2'),
        },
        {
            header: t('table.actions'),
            className: 'w-32',
            cell: (row) =>
                can('assign-examiner-assignments') && (
                    <EditButton onClick={() => setEditing(row)}>
                        {row.examiners['1']
                            ? t('activities.examiners.change')
                            : t('activities.examiners.assign')}
                    </EditButton>
                ),
        },
    ];

    return (
        <>
            <Head title={t('activities.examiners.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.examiners.title')}
                    description={t('activities.examiners.description')}
                />

                <DataTable
                    data={theses}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'activities.examiners.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.examiners.empty')}
                />
            </div>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
            >
                <DialogContent className="sm:max-w-xl">
                    {editing && (
                        <ExaminerForm
                            key={editing.id}
                            thesis={editing}
                            lecturers={lecturers}
                            workload={workload}
                            onSuccess={() => setEditing(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

function ExaminerForm({
    thesis,
    lecturers,
    workload,
    onSuccess,
}: {
    thesis: ThesisRow;
    lecturers: LecturerOption[];
    workload: Workload;
    onSuccess: () => void;
}) {
    const { t } = useTranslation();
    const supervisorIds = thesis.supervisors.map(
        (supervisor) => supervisor.lecturer_id,
    );
    const candidates = lecturers.filter(
        (lecturer) => !supervisorIds.includes(lecturer.id),
    );
    const hasExaminers = thesis.examiners['1'] !== undefined;
    /* A lecturer chosen for one position is hidden from the other. */
    const [selected, setSelected] = useState<Record<'1' | '2', string>>({
        '1': thesis.examiners['1']
            ? String(thesis.examiners['1'].lecturer_id)
            : '',
        '2': thesis.examiners['2']
            ? String(thesis.examiners['2'].lecturer_id)
            : '',
    });
    const isAtQuota = (
        lecturer: LecturerOption,
        position: '1' | '2',
    ): boolean =>
        workload.quota !== null &&
        lecturer.semester_examinations_count >= workload.quota &&
        thesis.examiners[position]?.lecturer_id !== lecturer.id;

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {t('activities.examiners.dialogTitle', {
                        activity: t(`activities.types.${thesis.stage}`),
                        name: thesis.student.name,
                    })}
                </DialogTitle>
                <DialogDescription>
                    {t('activities.examiners.supervisorHint', {
                        names: thesis.supervisors
                            .map((supervisor) => supervisor.name)
                            .join(', '),
                    })}
                    <span className="mt-1 block">
                        {workload.quota !== null && workload.semester
                            ? t('activities.examiners.quotaHint', {
                                  max: workload.quota,
                                  semester: workload.semester,
                              })
                            : t('activities.examiners.noSemester')}
                    </span>
                </DialogDescription>
            </DialogHeader>

            <Form
                {...ExaminerAssignmentController.store.form(thesis.id)}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <p className="text-sm text-muted-foreground">
                            {t(`activities.examiners.panel.${thesis.stage}`)}
                        </p>
                        {(['1', '2'] as const)
                            .filter((position) =>
                                thesis.examiner_positions.includes(
                                    Number(position),
                                ),
                            )
                            .map((position) => (
                                <FormField
                                    key={position}
                                    id={`examiner_${position}_id`}
                                    label={t('activities.examiners.examiner', {
                                        position,
                                    })}
                                    error={errors[`examiner_${position}_id`]}
                                >
                                    <Select
                                        name={`examiner_${position}_id`}
                                        value={selected[position]}
                                        onValueChange={(value) =>
                                            setSelected((current) => ({
                                                ...current,
                                                [position]: value,
                                            }))
                                        }
                                    >
                                        <SelectTrigger
                                            id={`examiner_${position}_id`}
                                            className="w-full"
                                        >
                                            <SelectValue
                                                placeholder={t(
                                                    'activities.examiners.selectLecturer',
                                                )}
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {candidates
                                                .filter(
                                                    (lecturer) =>
                                                        String(lecturer.id) !==
                                                        selected[
                                                            position === '1'
                                                                ? '2'
                                                                : '1'
                                                        ],
                                                )
                                                .map((lecturer) => (
                                                    <SelectItem
                                                        key={lecturer.id}
                                                        value={String(
                                                            lecturer.id,
                                                        )}
                                                    >
                                                        {lecturer.name} (
                                                        {workload.quota !== null
                                                            ? t(
                                                                  'activities.examiners.semesterCount',
                                                                  {
                                                                      count: lecturer.semester_examinations_count,
                                                                      max: workload.quota,
                                                                  },
                                                              )
                                                            : t(
                                                                  'activities.examiners.activeCount',
                                                                  {
                                                                      count: lecturer.semester_examinations_count,
                                                                  },
                                                              )}
                                                        )
                                                        {isAtQuota(
                                                            lecturer,
                                                            position,
                                                        ) && (
                                                            <span className="ml-1 text-xs text-amber-700 dark:text-amber-300">
                                                                ·{' '}
                                                                {t(
                                                                    'activities.examiners.full',
                                                                )}
                                                            </span>
                                                        )}
                                                    </SelectItem>
                                                ))}
                                        </SelectContent>
                                    </Select>
                                </FormField>
                            ))}
                        {hasExaminers && (
                            <FormField
                                id="reason"
                                label={t('activities.examiners.reason')}
                                error={errors.reason}
                            >
                                <Textarea
                                    id="reason"
                                    name="reason"
                                    rows={2}
                                    maxLength={1000}
                                    placeholder={t(
                                        'activities.examiners.reasonPlaceholder',
                                    )}
                                />
                            </FormField>
                        )}
                        {thesis.history.length > 0 && (
                            <div className="grid gap-1 text-xs text-muted-foreground">
                                <p className="font-semibold">
                                    {t('activities.examiners.history')}
                                </p>
                                {thesis.history.map((item, index) => (
                                    <p key={index}>
                                        {t('activities.examiners.historyItem', {
                                            position: item.position,
                                            name: item.name,
                                            reason: item.end_reason ?? '–',
                                        })}
                                    </p>
                                ))}
                            </div>
                        )}
                        <OverQuotaConfirm message={errors.over_quota} />
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    {t('common.cancel')}
                                </Button>
                            </DialogClose>
                            <Button disabled={processing}>
                                {t('common.save')}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}

ExaminerAssignmentsIndex.layout = {
    breadcrumbs: [
        {
            title: 'activities.examiners.title',
            href: ExaminerAssignmentController.index(),
        },
    ],
};
