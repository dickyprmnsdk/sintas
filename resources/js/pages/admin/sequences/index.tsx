import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import NumberingSequenceController from '@/actions/App/Http/Controllers/Admin/NumberingSequenceController';
import {
    AddButton,
    DataTable,
    DeleteButton,
    EditButton,
} from '@/components/data-table';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
import type { DataTableColumn } from '@/components/data-table';
import { FormField } from '@/components/form-field';
import Heading from '@/components/heading';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useCan } from '@/hooks/use-can';
import { useTranslation } from '@/hooks/use-translation';
import type { ListFilters, Paginated } from '@/types';

type SequenceRow = {
    id: number;
    module: string;
    prefix: string;
    format: string;
    next_number: number;
    increment: number;
    padding: number;
    reset_type: 'none' | 'yearly' | 'monthly';
    preview: string;
};

export default function SequencesIndex({
    sequences,
    filters,
    resetTypes,
}: {
    sequences: Paginated<SequenceRow>;
    filters: ListFilters;
    resetTypes: SequenceRow['reset_type'][];
}) {
    const { t } = useTranslation();
    const { can } = useCan();
    /** undefined = closed, null = creating, row = editing */
    const [editing, setEditing] = useState<SequenceRow | null | undefined>(
        undefined,
    );
    const [deleting, setDeleting] = useState<SequenceRow | null>(null);

    const columns: DataTableColumn<SequenceRow>[] = [
        {
            header: t('master.sequences.columns.module'),

            cell: (row) => <span className="font-mono">{row.module}</span>,
        },
        {
            header: t('master.sequences.columns.format'),
            cell: (row) => (
                <span className="font-mono text-sm">{row.format}</span>
            ),
        },
        {
            header: t('master.sequences.columns.next'),
            cell: (row) => (
                <span className="font-mono font-semibold">{row.preview}</span>
            ),
        },
        {
            header: t('master.sequences.columns.reset'),
            cell: (row) => t(`master.sequences.resetTypes.${row.reset_type}`),
        },
        {
            header: t('table.actions'),
            className: 'w-48',
            cell: (row) => (
                <div className="flex justify-center gap-2">
                    {can('u-sequences') && (
                        <EditButton onClick={() => setEditing(row)} />
                    )}
                    {can('d-sequences') && (
                        <DeleteButton onClick={() => setDeleting(row)} />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('master.sequences.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('master.sequences.title')}
                    description={t('master.sequences.description')}
                />

                <DataTable
                    data={sequences}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('master.sequences.searchPlaceholder')}
                    emptyMessage={t('master.sequences.empty')}
                    actions={
                        can('c-sequences') && (
                            <AddButton onClick={() => setEditing(null)} />
                        )
                    }
                    bulkDelete={
                        can('d-sequences')
                            ? {
                                  itemLabel: t('master.sequences.itemLabel'),
                                  onConfirm: (ids) =>
                                      router.delete(
                                          NumberingSequenceController.destroyMany.url(),
                                          {
                                              data: { ids },
                                              preserveScroll: true,
                                          },
                                      ),
                              }
                            : undefined
                    }
                />
            </div>

            <Dialog
                open={editing !== undefined}
                onOpenChange={(open) => !open && setEditing(undefined)}
            >
                <DialogContent className="sm:max-w-2xl">
                    {editing !== undefined && (
                        <SequenceForm
                            key={editing?.id ?? 'new'}
                            sequence={editing}
                            resetTypes={resetTypes}
                            onSuccess={() => setEditing(undefined)}
                        />
                    )}
                </DialogContent>
            </Dialog>

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={deleting?.module ?? ''}
                details={t('master.sequences.deleteDescription')}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(
                            NumberingSequenceController.destroy.url(
                                deleting.id,
                            ),
                            { preserveScroll: true },
                        );
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

function SequenceForm({
    sequence,
    resetTypes,
    onSuccess,
}: {
    sequence: SequenceRow | null;
    resetTypes: SequenceRow['reset_type'][];
    onSuccess: () => void;
}) {
    const { t } = useTranslation();

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {sequence
                        ? t('master.sequences.editTitle')
                        : t('master.sequences.createTitle')}
                </DialogTitle>
                <DialogDescription>
                    {t('master.sequences.formDescription')}
                </DialogDescription>
            </DialogHeader>

            <Form
                {...(sequence
                    ? NumberingSequenceController.update.form(sequence.id)
                    : NumberingSequenceController.store.form())}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <FormField
                                id="module"
                                label={t('master.sequences.fields.module')}
                                error={errors.module}
                            >
                                <Input
                                    id="module"
                                    name="module"
                                    required
                                    maxLength={100}
                                    defaultValue={sequence?.module ?? ''}
                                    placeholder={t(
                                        'master.sequences.fields.modulePlaceholder',
                                    )}
                                    className="font-mono"
                                />
                            </FormField>
                            <FormField
                                id="prefix"
                                label={t('master.sequences.fields.prefix')}
                                error={errors.prefix}
                            >
                                <Input
                                    id="prefix"
                                    name="prefix"
                                    required
                                    maxLength={50}
                                    defaultValue={sequence?.prefix ?? ''}
                                />
                            </FormField>
                        </div>
                        <FormField
                            id="format"
                            label={t('master.sequences.fields.format')}
                            error={errors.format}
                        >
                            <Input
                                id="format"
                                name="format"
                                required
                                maxLength={150}
                                defaultValue={
                                    sequence?.format ??
                                    '{prefix}/{year}/{roman_month}/{seq}'
                                }
                                className="font-mono"
                            />
                        </FormField>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <FormField
                                id="next_number"
                                label={t('master.sequences.fields.nextNumber')}
                                error={errors.next_number}
                            >
                                <Input
                                    id="next_number"
                                    name="next_number"
                                    type="number"
                                    min={1}
                                    required
                                    defaultValue={sequence?.next_number ?? 1}
                                />
                            </FormField>
                            <FormField
                                id="increment"
                                label={t('master.sequences.fields.increment')}
                                error={errors.increment}
                            >
                                <Input
                                    id="increment"
                                    name="increment"
                                    type="number"
                                    min={1}
                                    required
                                    defaultValue={sequence?.increment ?? 1}
                                />
                            </FormField>
                            <FormField
                                id="padding"
                                label={t('master.sequences.fields.padding')}
                                error={errors.padding}
                            >
                                <Input
                                    id="padding"
                                    name="padding"
                                    type="number"
                                    min={1}
                                    max={10}
                                    required
                                    defaultValue={sequence?.padding ?? 3}
                                />
                            </FormField>
                        </div>
                        <FormField
                            id="reset_type"
                            label={t('master.sequences.fields.reset')}
                            error={errors.reset_type}
                        >
                            <Select
                                name="reset_type"
                                defaultValue={sequence?.reset_type ?? 'yearly'}
                            >
                                <SelectTrigger
                                    id="reset_type"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {resetTypes.map((type) => (
                                        <SelectItem key={type} value={type}>
                                            {t(
                                                `master.sequences.resetTypes.${type}`,
                                            )}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </FormField>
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

SequencesIndex.layout = {
    breadcrumbs: [
        {
            title: 'master.sequences.title',
            href: NumberingSequenceController.index(),
        },
    ],
};
