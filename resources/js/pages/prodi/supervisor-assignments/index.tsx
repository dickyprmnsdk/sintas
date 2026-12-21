import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import SupervisorAssignmentController from '@/actions/App/Http/Controllers/Prodi/SupervisorAssignmentController';
import { AddButton, DataTable, EditButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { OverQuotaConfirm } from '@/components/over-quota-confirm';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/format';
import type { ListFilters, Paginated } from '@/types';

type Supervisor = {
    lecturer_id: number;
    name: string;
    decree_number: string | null;
};

type ThesisRow = {
    id: number;
    title: string;
    student: { nim: string; name: string; study_program: string };
    supervisors: Partial<Record<'1' | '2', Supervisor>>;
    history: {
        position: number;
        name: string;
        assigned_at: string;
        ended_at: string | null;
        end_reason: string | null;
    }[];
};

type LecturerOption = {
    id: number;
    name: string;
    study_program: string | null;
    active_supervisions_count: number;
};

export default function SupervisorAssignmentsIndex({
    theses,
    filters,
    quota,
    lecturers,
}: {
    theses: Paginated<ThesisRow>;
    filters: ListFilters;
    quota: number | null;
    lecturers: LecturerOption[];
}) {
    const { t } = useTranslation();
    const [editing, setEditing] = useState<ThesisRow | null>(null);

    const supervisorCell = (supervisor: Supervisor | undefined) =>
        supervisor ? (
            <div className="grid">
                <span>{supervisor.name}</span>
                {supervisor.decree_number && (
                    <span className="text-xs text-muted-foreground">
                        {t('common.decree', {
                            number: supervisor.decree_number,
                        })}
                    </span>
                )}
            </div>
        ) : (
            <span className="text-xs text-muted-foreground">
                {t('thesis.supervisors.notAssigned')}
            </span>
        );

    const columns: DataTableColumn<ThesisRow>[] = [
        {
            header: t('thesis.supervisors.columns.student'),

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
            header: t('thesis.supervisors.columns.title'),
            className: 'whitespace-normal',
            cell: (row) => <span className="line-clamp-2">{row.title}</span>,
        },
        {
            header: t('thesis.supervisors.columns.supervisor1'),
            className: 'whitespace-normal',
            cell: (row) => supervisorCell(row.supervisors['1']),
        },
        {
            header: t('thesis.supervisors.columns.supervisor2'),
            className: 'whitespace-normal',
            cell: (row) => supervisorCell(row.supervisors['2']),
        },
        {
            header: t('table.actions'),
            className: 'w-32',
            cell: (row) =>
                row.supervisors['1'] || row.supervisors['2'] ? (
                    <EditButton onClick={() => setEditing(row)}>
                        {t('thesis.supervisors.change')}
                    </EditButton>
                ) : (
                    <AddButton className="h-9" onClick={() => setEditing(row)}>
                        {t('thesis.supervisors.assign')}
                    </AddButton>
                ),
        },
    ];

    return (
        <>
            <Head title={t('thesis.supervisors.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('thesis.supervisors.title')}
                    description={t('thesis.supervisors.description')}
                />

                <DataTable
                    data={theses}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'thesis.supervisors.searchPlaceholder',
                    )}
                    emptyMessage={t('thesis.supervisors.empty')}
                />
            </div>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
            >
                <DialogContent className="sm:max-w-xl">
                    {editing && (
                        <AssignForm
                            key={editing.id}
                            thesis={editing}
                            lecturers={lecturers}
                            quota={quota}
                            onSuccess={() => setEditing(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

function AssignForm({
    thesis,
    lecturers,
    quota,
    onSuccess,
}: {
    thesis: ThesisRow;
    lecturers: LecturerOption[];
    quota: number | null;
    onSuccess: () => void;
}) {
    const { t, locale } = useTranslation();
    /* A lecturer chosen for one position is hidden from the other. */
    const [selected, setSelected] = useState<Record<'1' | '2', string>>({
        '1': thesis.supervisors['1']
            ? String(thesis.supervisors['1'].lecturer_id)
            : '',
        '2': thesis.supervisors['2']
            ? String(thesis.supervisors['2'].lecturer_id)
            : '',
    });
    const isAtQuota = (
        lecturer: LecturerOption,
        position: '1' | '2',
    ): boolean =>
        quota !== null &&
        lecturer.active_supervisions_count >= quota &&
        thesis.supervisors[position]?.lecturer_id !== lecturer.id;

    const lecturerSelect = (position: '1' | '2') => (
        <Select
            name={`supervisor_${position}_id`}
            value={selected[position]}
            onValueChange={(value) =>
                setSelected((current) => ({ ...current, [position]: value }))
            }
        >
            <SelectTrigger id={`supervisor_${position}_id`} className="w-full">
                <SelectValue
                    placeholder={t('thesis.supervisors.selectLecturer')}
                />
            </SelectTrigger>
            <SelectContent>
                {lecturers
                    .filter(
                        (lecturer) =>
                            String(lecturer.id) !==
                            selected[position === '1' ? '2' : '1'],
                    )
                    .map((lecturer) => (
                        <SelectItem
                            key={lecturer.id}
                            value={String(lecturer.id)}
                        >
                            {lecturer.name}
                            <span className="ml-1 text-xs text-muted-foreground">
                                (
                                {quota !== null
                                    ? t('thesis.supervisors.quotaCount', {
                                          count: lecturer.active_supervisions_count,
                                          max: quota,
                                      })
                                    : t('thesis.supervisors.activeCount', {
                                          count: lecturer.active_supervisions_count,
                                      })}
                                )
                            </span>
                            {isAtQuota(lecturer, position) && (
                                <span className="ml-1 text-xs text-amber-700 dark:text-amber-300">
                                    · {t('thesis.supervisors.full')}
                                </span>
                            )}
                        </SelectItem>
                    ))}
            </SelectContent>
        </Select>
    );

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {t('thesis.supervisors.dialogTitle', {
                        name: thesis.student.name,
                    })}
                </DialogTitle>
                <DialogDescription>
                    {thesis.title}
                    {quota !== null && (
                        <span className="mt-1 block">
                            {t('thesis.supervisors.quotaHint', { max: quota })}
                        </span>
                    )}
                </DialogDescription>
            </DialogHeader>

            <Form
                {...SupervisorAssignmentController.store.form(thesis.id)}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        {(['1', '2'] as const).map((position) => (
                            <div key={position} className="grid gap-2">
                                <Label htmlFor={`supervisor_${position}_id`}>
                                    {t('thesis.supervisorPosition', {
                                        position,
                                    })}
                                </Label>
                                {lecturerSelect(position)}
                                <InputError
                                    message={
                                        errors[`supervisor_${position}_id`]
                                    }
                                />
                            </div>
                        ))}

                        {(thesis.supervisors['1'] ||
                            thesis.supervisors['2']) && (
                            <div className="grid gap-2">
                                <Label htmlFor="reason">
                                    {t('thesis.supervisors.reason')}
                                </Label>
                                <Textarea
                                    id="reason"
                                    name="reason"
                                    rows={3}
                                    maxLength={1000}
                                    placeholder={t(
                                        'thesis.supervisors.reasonPlaceholder',
                                    )}
                                />
                                <InputError message={errors.reason} />
                            </div>
                        )}

                        {thesis.history.length > 0 && (
                            <div className="grid gap-1 text-xs text-muted-foreground">
                                <p className="font-semibold">
                                    {t('thesis.supervisors.history')}
                                </p>
                                {thesis.history.map((item, index) => (
                                    <p key={index}>
                                        {t('thesis.supervisors.historyItem', {
                                            position: item.position,
                                            name: item.name,
                                            date: item.ended_at
                                                ? formatDate(
                                                      item.ended_at,
                                                      locale,
                                                  )
                                                : '–',
                                            reason: item.end_reason ?? '–',
                                        })}
                                    </p>
                                ))}
                            </div>
                        )}

                        <OverQuotaConfirm message={errors.over_quota} />

                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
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

SupervisorAssignmentsIndex.layout = {
    breadcrumbs: [
        {
            title: 'thesis.supervisors.title',
            href: SupervisorAssignmentController.index(),
        },
    ],
};
