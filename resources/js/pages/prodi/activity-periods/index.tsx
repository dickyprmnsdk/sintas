import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import ActivityPeriodController from '@/actions/App/Http/Controllers/Prodi/ActivityPeriodController';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
import {
    AddButton,
    DataTable,
    DeleteButton,
    EditButton,
} from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { FormField } from '@/components/form-field';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { formatDateTime } from '@/lib/format';
import type { ListFilters, Paginated } from '@/types';

type PeriodRow = {
    id: number;
    study_program_id: number;
    study_program: string;
    type: 'proposal_seminar' | 'final_defense';
    name: string;
    opens_at: string;
    closes_at: string;
    quota: number | null;
    notes: string | null;
    is_open: boolean;
    registrations_count: number;
    document_type_ids: number[];
    document_types: string[];
};

type ProgramOption = { id: number; name: string; types: string[] };
type DocumentTypeOption = { id: number; name: string };

/** ISO date → value of an <input type="datetime-local"> in local time. */
function toLocalInput(iso: string | undefined): string {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/**
 * A datetime-local value is in the browser's time zone; send it with its
 * offset so the server stores the moment the Sekprodi meant.
 */
function toIsoString(value: unknown): string {
    if (typeof value !== 'string' || value === '') {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? value : date.toISOString();
}

export default function ActivityPeriodsIndex({
    periods,
    filters,
    studyPrograms,
    documentTypes,
}: {
    periods: Paginated<PeriodRow>;
    filters: ListFilters;
    studyPrograms: ProgramOption[];
    documentTypes: DocumentTypeOption[];
}) {
    const { t, locale } = useTranslation();
    const { can } = useCan();
    /** undefined = closed, null = creating, row = editing */
    const [editing, setEditing] = useState<PeriodRow | null | undefined>(
        undefined,
    );
    const [deleting, setDeleting] = useState<PeriodRow | null>(null);

    const columns: DataTableColumn<PeriodRow>[] = [
        {
            header: t('activities.periods.columns.name'),
            className: 'whitespace-normal',
            cell: (row) => (
                <>
                    <div className="font-medium">{row.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {t(`activities.types.${row.type}`)}
                    </div>
                </>
            ),
        },
        {
            header: t('activities.periods.columns.program'),
            cell: (row) => row.study_program,
        },
        {
            header: t('activities.periods.columns.schedule'),
            cell: (row) => (
                <div className="text-sm">
                    <div>{formatDateTime(row.opens_at, locale)}</div>
                    <div className="text-muted-foreground">
                        – {formatDateTime(row.closes_at, locale)}
                    </div>
                </div>
            ),
        },
        {
            header: t('activities.periods.columns.registrations'),
            cell: (row) => (
                <>
                    <div className="font-medium">{row.registrations_count}</div>
                    {row.quota !== null && (
                        <div className="text-xs text-muted-foreground">
                            {t('activities.periods.quota', {
                                quota: row.quota,
                            })}
                        </div>
                    )}
                </>
            ),
        },
        {
            header: t('activities.periods.columns.status'),
            cell: (row) => (
                <Badge variant={row.is_open ? 'secondary' : 'outline'}>
                    {row.is_open
                        ? t('activities.periods.open')
                        : t('activities.periods.closed')}
                </Badge>
            ),
        },
        {
            header: t('table.actions'),
            className: 'w-48',
            cell: (row) => (
                <div className="flex justify-center gap-2">
                    {can('u-activity-periods') && (
                        <EditButton onClick={() => setEditing(row)} />
                    )}
                    {can('d-activity-periods') && (
                        <DeleteButton
                            disabled={row.registrations_count > 0}
                            onClick={() => setDeleting(row)}
                        />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('activities.periods.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.periods.title')}
                    description={t('activities.periods.description')}
                />

                <DataTable
                    data={periods}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'activities.periods.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.periods.empty')}
                    actions={
                        can('c-activity-periods') && (
                            <AddButton onClick={() => setEditing(null)} />
                        )
                    }
                />
            </div>

            <Dialog
                open={editing !== undefined}
                onOpenChange={(open) => !open && setEditing(undefined)}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    {editing !== undefined && (
                        <PeriodForm
                            key={editing?.id ?? 'new'}
                            period={editing}
                            studyPrograms={studyPrograms}
                            documentTypes={documentTypes}
                            onSuccess={() => setEditing(undefined)}
                        />
                    )}
                </DialogContent>
            </Dialog>

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={deleting?.name ?? ''}
                details={t('activities.periods.deleteDetails')}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(
                            ActivityPeriodController.destroy.url(deleting.id),
                            { preserveScroll: true },
                        );
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

function PeriodForm({
    period,
    studyPrograms,
    documentTypes,
    onSuccess,
}: {
    period: PeriodRow | null;
    studyPrograms: ProgramOption[];
    documentTypes: DocumentTypeOption[];
    onSuccess: () => void;
}) {
    const { t } = useTranslation();
    const isLocked = (period?.registrations_count ?? 0) > 0;
    const [programId, setProgramId] = useState(
        period ? String(period.study_program_id) : '',
    );
    const types =
        studyPrograms.find((program) => String(program.id) === programId)
            ?.types ?? [];
    const [type, setType] = useState<string>(period?.type ?? '');
    const selectedType = types.includes(type) ? type : (types[0] ?? '');

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {period
                        ? t('activities.periods.editTitle')
                        : t('activities.periods.createTitle')}
                </DialogTitle>
                <DialogDescription>
                    {t('activities.periods.formDescription')}
                </DialogDescription>
            </DialogHeader>

            <Form
                {...(period
                    ? ActivityPeriodController.update.form(period.id)
                    : ActivityPeriodController.store.form())}
                transform={(data) => ({
                    ...data,
                    study_program_id: programId,
                    type: selectedType,
                    opens_at: toIsoString(data.opens_at),
                    closes_at: toIsoString(data.closes_at),
                })}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <FormField
                                id="study_program_id"
                                label={t('activities.periods.fields.program')}
                                error={errors.study_program_id}
                            >
                                <Select
                                    value={programId}
                                    onValueChange={setProgramId}
                                    disabled={isLocked}
                                >
                                    <SelectTrigger
                                        id="study_program_id"
                                        className="w-full"
                                    >
                                        <SelectValue
                                            placeholder={t(
                                                'activities.periods.fields.programPlaceholder',
                                            )}
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {studyPrograms.map((program) => (
                                            <SelectItem
                                                key={program.id}
                                                value={String(program.id)}
                                            >
                                                {program.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </FormField>
                            <FormField
                                id="type"
                                label={t('activities.periods.fields.type')}
                                error={errors.type}
                            >
                                <Select
                                    value={selectedType}
                                    onValueChange={setType}
                                    disabled={isLocked || types.length === 0}
                                >
                                    <SelectTrigger id="type" className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {types.map((value) => (
                                            <SelectItem
                                                key={value}
                                                value={value}
                                            >
                                                {t(
                                                    `activities.types.${value as PeriodRow['type']}`,
                                                )}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </FormField>
                        </div>
                        <FormField
                            id="name"
                            label={t('activities.periods.fields.name')}
                            error={errors.name}
                        >
                            <Input
                                id="name"
                                name="name"
                                required
                                maxLength={150}
                                defaultValue={period?.name ?? ''}
                                placeholder={t(
                                    'activities.periods.fields.namePlaceholder',
                                )}
                            />
                        </FormField>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <FormField
                                id="opens_at"
                                label={t('activities.periods.fields.opensAt')}
                                error={errors.opens_at}
                            >
                                <Input
                                    id="opens_at"
                                    name="opens_at"
                                    type="datetime-local"
                                    required
                                    defaultValue={toLocalInput(
                                        period?.opens_at,
                                    )}
                                />
                            </FormField>
                            <FormField
                                id="closes_at"
                                label={t('activities.periods.fields.closesAt')}
                                error={errors.closes_at}
                            >
                                <Input
                                    id="closes_at"
                                    name="closes_at"
                                    type="datetime-local"
                                    required
                                    defaultValue={toLocalInput(
                                        period?.closes_at,
                                    )}
                                />
                            </FormField>
                            <FormField
                                id="quota"
                                label={t('activities.periods.fields.quota')}
                                error={errors.quota}
                            >
                                <Input
                                    id="quota"
                                    name="quota"
                                    type="number"
                                    min={1}
                                    defaultValue={period?.quota ?? ''}
                                />
                            </FormField>
                        </div>
                        <FormField
                            id="notes"
                            label={t('activities.periods.fields.notes')}
                            error={errors.notes}
                        >
                            <Textarea
                                id="notes"
                                name="notes"
                                rows={2}
                                maxLength={2000}
                                defaultValue={period?.notes ?? ''}
                            />
                        </FormField>
                        <fieldset className="grid gap-2">
                            <Label asChild>
                                <legend>
                                    {t('activities.periods.fields.documents')}
                                </legend>
                            </Label>
                            {documentTypes.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('activities.periods.fields.noDocuments')}
                                </p>
                            ) : (
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {documentTypes.map((documentType) => (
                                        <Label
                                            key={documentType.id}
                                            className="flex cursor-pointer items-center gap-2 rounded-md border p-2 font-normal"
                                        >
                                            <Checkbox
                                                name="document_type_ids[]"
                                                value={String(documentType.id)}
                                                disabled={isLocked}
                                                defaultChecked={period?.document_type_ids.includes(
                                                    documentType.id,
                                                )}
                                            />
                                            {documentType.name}
                                        </Label>
                                    ))}
                                </div>
                            )}
                            <InputError message={errors.document_type_ids} />
                        </fieldset>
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

ActivityPeriodsIndex.layout = {
    breadcrumbs: [
        {
            title: 'activities.periods.title',
            href: ActivityPeriodController.index(),
        },
    ],
};
