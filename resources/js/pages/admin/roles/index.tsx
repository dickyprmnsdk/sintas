import { Head, Link, router } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { useState } from 'react';
import RoleController from '@/actions/App/Http/Controllers/Admin/RoleController';
import {
    AddButton,
    DataTable,
    DeleteButton,
    EditButton,
} from '@/components/data-table';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { useCan } from '@/hooks/use-can';
import { useRoleText } from '@/hooks/use-role-text';
import type { RoleSummary } from '@/hooks/use-role-text';
import { useTranslation } from '@/hooks/use-translation';
import type { ListFilters, Paginated } from '@/types';

type RoleRow = RoleSummary & {
    id: number;
    users_count: number;
    permissions_count: number;
};

export default function RolesIndex({
    roles,
    filters,
}: {
    roles: Paginated<RoleRow>;
    filters: ListFilters;
}) {
    const { t } = useTranslation();
    const { can } = useCan();
    const roleText = useRoleText();
    const [deleting, setDeleting] = useState<RoleRow | null>(null);
    const isDeletable = (role: RoleRow): boolean =>
        !role.is_system && role.users_count === 0;

    const columns: DataTableColumn<RoleRow>[] = [
        {
            header: t('access.roles.columns.name'),
            cell: (role) => (
                <div className="flex flex-wrap items-center justify-center gap-2">
                    <span className="font-medium">{roleText.name(role)}</span>
                    {role.is_system && (
                        <Badge variant="outline">
                            <Lock />
                            {t('access.roles.system')}
                        </Badge>
                    )}
                </div>
            ),
        },
        {
            header: t('access.roles.columns.accounts'),
            cell: (role) => role.users_count,
        },
        {
            header: t('access.roles.columns.permissions'),
            cell: (role) =>
                t('access.roles.permissionsCount', {
                    count: role.permissions_count,
                }),
        },
        {
            header: t('table.actions'),
            className: 'w-48',
            cell: (role) => (
                <div className="flex justify-center gap-2">
                    {can('u-roles') && (
                        <EditButton asChild>
                            <Link href={RoleController.edit(role.id)}>
                                {t('common.edit')}
                            </Link>
                        </EditButton>
                    )}
                    {can('d-roles') && !role.is_system && (
                        <DeleteButton
                            disabled={!isDeletable(role)}
                            title={
                                role.users_count > 0
                                    ? t('access.roles.inUse')
                                    : undefined
                            }
                            onClick={() => setDeleting(role)}
                        />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('access.roles.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('access.roles.title')}
                    description={t('access.roles.description')}
                />

                <DataTable
                    data={roles}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('access.roles.searchPlaceholder')}
                    emptyMessage={t('access.roles.empty')}
                    actions={
                        can('c-roles') && (
                            <AddButton asChild>
                                <Link href={RoleController.create()}>
                                    {t('common.addNew')}
                                </Link>
                            </AddButton>
                        )
                    }
                    bulkDelete={
                        can('d-roles')
                            ? {
                                  itemLabel: t('access.roles.itemLabel'),
                                  canSelect: isDeletable,
                                  onConfirm: (ids) =>
                                      router.delete(
                                          RoleController.destroyMany.url(),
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

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={deleting ? roleText.name(deleting) : ''}
                details={t('access.roles.deleteDescription')}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(RoleController.destroy.url(deleting.id), {
                            preserveScroll: true,
                        });
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

RolesIndex.layout = {
    breadcrumbs: [
        { title: 'access.roles.title', href: RoleController.index() },
    ],
};
