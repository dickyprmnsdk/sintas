import { Head, Link, router } from '@inertiajs/react';
import { KeyRound, Plus } from 'lucide-react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import { AddButton, DataTable, EditButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { useCan } from '@/hooks/use-can';
import { useRoleText } from '@/hooks/use-role-text';
import type { RoleSummary } from '@/hooks/use-role-text';
import { useTranslation } from '@/hooks/use-translation';
import type { ListFilters, Paginated } from '@/types';

type UserRow = {
    is_deletable: boolean;
    id: number;
    name: string;
    email: string;
    username: string | null;
    must_change_password: boolean;
    roles: RoleSummary[];
    program_scopes: { role: string; study_program: string }[];
};

export default function UsersIndex({
    users,
    filters,
}: {
    users: Paginated<UserRow>;
    filters: ListFilters;
}) {
    const { t, translateKey } = useTranslation();
    const roleText = useRoleText();
    const { can } = useCan();

    const columns: DataTableColumn<UserRow>[] = [
        {
            header: t('admin.users.columns.name'),

            cell: (row) => (
                <>
                    <div className="font-medium">{row.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.email}
                    </div>
                </>
            ),
        },
        {
            header: t('admin.users.columns.username'),
            cell: (row) => (
                <span className="font-mono">{row.username ?? '–'}</span>
            ),
        },
        {
            header: t('admin.users.columns.roles'),
            cell: (row) => (
                <div className="flex flex-wrap justify-center gap-1">
                    {row.roles.map((role) => (
                        <Badge key={role.name} variant="secondary">
                            {roleText.short(role)}
                        </Badge>
                    ))}
                    {row.must_change_password && (
                        <Badge
                            variant="outline"
                            title={t('admin.users.initialPasswordHint')}
                        >
                            <KeyRound />
                            {t('admin.users.initialPasswordBadge')}
                        </Badge>
                    )}
                </div>
            ),
        },
        {
            header: t('admin.users.columns.scopes'),
            cell: (row) => (
                <span className="text-xs text-muted-foreground">
                    {row.program_scopes.length === 0
                        ? '–'
                        : row.program_scopes
                              .map(
                                  (scope) =>
                                      `${translateKey(`roles.short.${scope.role}`)}: ${scope.study_program}`,
                              )
                              .join(', ')}
                </span>
            ),
        },
        {
            header: t('table.actions'),
            className: 'w-32',
            cell: (row) => (
                <EditButton asChild>
                    <Link href={UserController.edit(row.id)}>
                        {t('common.edit')}
                    </Link>
                </EditButton>
            ),
        },
    ];

    return (
        <>
            <Head title={t('admin.users.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('admin.users.title')}
                    description={t('admin.users.description')}
                />

                <DataTable
                    data={users}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('admin.users.searchPlaceholder')}
                    emptyMessage={t('admin.users.empty')}
                    bulkDelete={
                        can('d-users')
                            ? {
                                  itemLabel: t('admin.users.itemLabel'),
                                  canSelect: (row) => row.is_deletable,
                                  onConfirm: (ids) =>
                                      router.delete(
                                          UserController.destroyMany.url(),
                                          {
                                              data: { ids },
                                              preserveScroll: true,
                                          },
                                      ),
                              }
                            : undefined
                    }
                    actions={
                        <AddButton asChild>
                            <Link href={UserController.create()}>
                                <Plus />
                                {t('common.addNew')}
                            </Link>
                        </AddButton>
                    }
                />
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'admin.users.title', href: UserController.index() }],
};
