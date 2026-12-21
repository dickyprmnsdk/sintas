import { Form, Head, router } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { useState } from 'react';
import PermissionController from '@/actions/App/Http/Controllers/Admin/PermissionController';
import {
    AddButton,
    DataTable,
    DeleteButton,
    EditButton,
} from '@/components/data-table';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useCan } from '@/hooks/use-can';
import { useTranslation } from '@/hooks/use-translation';
import { actionLabel } from '@/lib/permissions';
import type { ListFilters, Paginated } from '@/types';

type PermissionRow = {
    id: number;
    title: string | null;
    name: string;
    feature: string | null;
    is_system: boolean;
};

type FeatureOption = { value: string; label: string };

export default function PermissionsIndex({
    permissions,
    filters,
    features,
}: {
    permissions: Paginated<PermissionRow>;
    filters: ListFilters;
    features: FeatureOption[];
}) {
    const { t, translateKey } = useTranslation();
    const { can } = useCan();
    /** undefined = closed, null = creating, row = editing */
    const [editing, setEditing] = useState<PermissionRow | null | undefined>(
        undefined,
    );
    const [deleting, setDeleting] = useState<PermissionRow | null>(null);

    const columns: DataTableColumn<PermissionRow>[] = [
        {
            header: t('access.permissions.columns.title'),
            cell: (row) => actionLabel(row.title, translateKey),
        },
        {
            header: t('access.permissions.columns.name'),
            cell: (row) => (
                <div className="flex flex-wrap items-center justify-center gap-2">
                    <span className="font-mono text-sm">{row.name}</span>
                    {row.is_system && (
                        <Badge
                            variant="outline"
                            title={t('access.permissions.system')}
                        >
                            <Lock />
                        </Badge>
                    )}
                </div>
            ),
        },
        {
            header: t('access.permissions.columns.feature'),
            cell: (row) => row.feature ?? '–',
        },
        {
            header: t('table.actions'),
            className: 'w-48',
            cell: (row) => (
                <div className="flex justify-center gap-2">
                    {can('u-permissions') && (
                        <EditButton onClick={() => setEditing(row)} />
                    )}
                    {can('d-permissions') && (
                        <DeleteButton
                            disabled={row.is_system}
                            title={
                                row.is_system
                                    ? t('access.permissions.systemLocked')
                                    : undefined
                            }
                            onClick={() => setDeleting(row)}
                        />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('access.permissions.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('access.permissions.title')}
                    description={t('access.permissions.description')}
                />

                <DataTable
                    data={permissions}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'access.permissions.searchPlaceholder',
                    )}
                    emptyMessage={t('access.permissions.empty')}
                    actions={
                        can('c-permissions') && (
                            <AddButton onClick={() => setEditing(null)} />
                        )
                    }
                    bulkDelete={
                        can('d-permissions')
                            ? {
                                  itemLabel: t('access.permissions.itemLabel'),
                                  canSelect: (row) => !row.is_system,
                                  onConfirm: (ids) =>
                                      router.delete(
                                          PermissionController.destroyMany.url(),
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
                        <PermissionForm
                            key={editing?.id ?? 'new'}
                            permission={editing}
                            features={features}
                            onSuccess={() => setEditing(undefined)}
                        />
                    )}
                </DialogContent>
            </Dialog>

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={deleting?.name ?? ''}
                details={t('access.permissions.deleteDescription')}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(
                            PermissionController.destroy.url(deleting.id),
                            { preserveScroll: true },
                        );
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

function PermissionForm({
    permission,
    features,
    onSuccess,
}: {
    permission: PermissionRow | null;
    features: FeatureOption[];
    onSuccess: () => void;
}) {
    const { t } = useTranslation();
    const isLocked = permission?.is_system ?? false;

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {permission
                        ? t('access.permissions.editTitle')
                        : t('access.permissions.createTitle')}
                </DialogTitle>
                <DialogDescription>
                    {isLocked
                        ? t('access.permissions.systemLocked')
                        : t('access.permissions.formDescription')}
                </DialogDescription>
            </DialogHeader>

            <Form
                {...(permission
                    ? PermissionController.update.form(permission.id)
                    : PermissionController.store.form())}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="title">
                                {t('access.permissions.fields.title')}
                            </Label>
                            <Input
                                id="title"
                                name="title"
                                required
                                maxLength={100}
                                defaultValue={permission?.title ?? ''}
                                placeholder={t(
                                    'access.permissions.fields.titlePlaceholder',
                                )}
                            />
                            <InputError message={errors.title} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="name">
                                {t('access.permissions.fields.name')}
                            </Label>
                            <Input
                                id="name"
                                name="name"
                                required
                                readOnly={isLocked}
                                maxLength={125}
                                defaultValue={permission?.name ?? ''}
                                placeholder={t(
                                    'access.permissions.fields.namePlaceholder',
                                )}
                                className="font-mono"
                            />
                            <InputError message={errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="feature">
                                {t('access.permissions.fields.feature')}
                            </Label>
                            <Select
                                name="feature"
                                defaultValue={permission?.feature ?? undefined}
                                disabled={isLocked}
                            >
                                <SelectTrigger id="feature" className="w-full">
                                    <SelectValue
                                        placeholder={t(
                                            'access.permissions.fields.featurePlaceholder',
                                        )}
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    {features.map((feature) => (
                                        <SelectItem
                                            key={feature.value}
                                            value={feature.value}
                                        >
                                            {feature.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {isLocked && (
                                <input
                                    type="hidden"
                                    name="feature"
                                    value={permission?.feature ?? ''}
                                />
                            )}
                            <InputError message={errors.feature} />
                        </div>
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

PermissionsIndex.layout = {
    breadcrumbs: [
        {
            title: 'access.permissions.title',
            href: PermissionController.index(),
        },
    ],
};
