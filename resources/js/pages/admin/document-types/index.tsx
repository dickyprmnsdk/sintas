import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import DocumentTypeController from '@/actions/App/Http/Controllers/Admin/DocumentTypeController';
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
import type { ListFilters, Paginated } from '@/types';

type DocumentTypeRow = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
};

export default function DocumentTypesIndex({
    documentTypes,
    filters,
}: {
    documentTypes: Paginated<DocumentTypeRow>;
    filters: ListFilters;
}) {
    const { t } = useTranslation();
    const { can } = useCan();
    /** undefined = closed, null = creating, row = editing */
    const [editing, setEditing] = useState<DocumentTypeRow | null | undefined>(
        undefined,
    );
    const [deleting, setDeleting] = useState<DocumentTypeRow | null>(null);

    const columns: DataTableColumn<DocumentTypeRow>[] = [
        {
            header: t('master.documents.columns.name'),

            cell: (row) => <span className="font-medium">{row.name}</span>,
        },
        {
            header: t('master.documents.columns.description'),
            className: 'whitespace-normal',
            cell: (row) => (
                <span className="text-sm text-muted-foreground">
                    {row.description ?? '–'}
                </span>
            ),
        },
        {
            header: t('master.documents.columns.status'),
            cell: (row) => (
                <Badge variant={row.is_active ? 'secondary' : 'outline'}>
                    {row.is_active
                        ? t('master.status.active')
                        : t('master.status.inactive')}
                </Badge>
            ),
        },
        {
            header: t('table.actions'),
            className: 'w-48',
            cell: (row) => (
                <div className="flex justify-center gap-2">
                    {can('u-documents') && (
                        <EditButton onClick={() => setEditing(row)} />
                    )}
                    {can('d-documents') && (
                        <DeleteButton onClick={() => setDeleting(row)} />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('master.documents.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('master.documents.title')}
                    description={t('master.documents.description')}
                />

                <DataTable
                    data={documentTypes}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('master.documents.searchPlaceholder')}
                    emptyMessage={t('master.documents.empty')}
                    actions={
                        can('c-documents') && (
                            <AddButton onClick={() => setEditing(null)} />
                        )
                    }
                    bulkDelete={
                        can('d-documents')
                            ? {
                                  itemLabel: t('master.documents.itemLabel'),
                                  onConfirm: (ids) =>
                                      router.delete(
                                          DocumentTypeController.destroyMany.url(),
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
                <DialogContent>
                    {editing !== undefined && (
                        <DocumentTypeForm
                            key={editing?.id ?? 'new'}
                            documentType={editing}
                            onSuccess={() => setEditing(undefined)}
                        />
                    )}
                </DialogContent>
            </Dialog>

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={deleting?.name ?? ''}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(
                            DocumentTypeController.destroy.url(deleting.id),
                            { preserveScroll: true },
                        );
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

function DocumentTypeForm({
    documentType,
    onSuccess,
}: {
    documentType: DocumentTypeRow | null;
    onSuccess: () => void;
}) {
    const { t } = useTranslation();

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {documentType
                        ? t('master.documents.editTitle')
                        : t('master.documents.createTitle')}
                </DialogTitle>
                <DialogDescription>
                    {t('master.documents.formDescription')}
                </DialogDescription>
            </DialogHeader>

            <Form
                {...(documentType
                    ? DocumentTypeController.update.form(documentType.id)
                    : DocumentTypeController.store.form())}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <FormField
                            id="name"
                            label={t('master.documents.fields.name')}
                            error={errors.name}
                        >
                            <Input
                                id="name"
                                name="name"
                                required
                                maxLength={150}
                                defaultValue={documentType?.name ?? ''}
                                placeholder={t(
                                    'master.documents.fields.namePlaceholder',
                                )}
                            />
                        </FormField>
                        <FormField
                            id="description"
                            label={t('master.documents.fields.description')}
                            error={errors.description}
                        >
                            <Textarea
                                id="description"
                                name="description"
                                rows={3}
                                maxLength={1000}
                                defaultValue={documentType?.description ?? ''}
                            />
                        </FormField>
                        <FormField
                            id="is_active"
                            label={t('master.documents.fields.status')}
                            error={errors.is_active}
                        >
                            <Select
                                name="is_active"
                                defaultValue={
                                    documentType === null ||
                                    documentType.is_active
                                        ? '1'
                                        : '0'
                                }
                            >
                                <SelectTrigger
                                    id="is_active"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="1">
                                        {t('master.status.active')}
                                    </SelectItem>
                                    <SelectItem value="0">
                                        {t('master.status.inactive')}
                                    </SelectItem>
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

DocumentTypesIndex.layout = {
    breadcrumbs: [
        {
            title: 'master.documents.title',
            href: DocumentTypeController.index(),
        },
    ],
};
