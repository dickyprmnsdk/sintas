import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import WorkflowController from '@/actions/App/Http/Controllers/Admin/WorkflowController';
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
import { useTranslation } from '@/hooks/use-translation';
import type { ListFilters, Paginated } from '@/types';

type WorkflowRow = {
    id: number;
    name: string;
    subject: string;
    is_active: boolean;
    steps_count: number;
    approvals_count: number;
};

export default function WorkflowsIndex({
    workflows,
    filters,
}: {
    workflows: Paginated<WorkflowRow>;
    filters: ListFilters;
}) {
    const { t, translateKey } = useTranslation();
    const { can } = useCan();
    const [deleting, setDeleting] = useState<WorkflowRow | null>(null);

    const columns: DataTableColumn<WorkflowRow>[] = [
        {
            header: t('master.workflows.columns.name'),

            cell: (row) => <span className="font-medium">{row.name}</span>,
        },
        {
            header: t('master.workflows.columns.subject'),
            cell: (row) =>
                translateKey(`master.workflows.subjects.${row.subject}`),
        },
        {
            header: t('master.workflows.columns.steps'),
            cell: (row) =>
                t('master.workflows.stepsCount', { count: row.steps_count }),
        },
        {
            header: t('master.workflows.columns.status'),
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
                    {can('u-workflows') && (
                        <EditButton asChild>
                            <Link href={WorkflowController.edit(row.id)}>
                                {t('common.edit')}
                            </Link>
                        </EditButton>
                    )}
                    {can('d-workflows') && (
                        <DeleteButton
                            disabled={row.approvals_count > 0}
                            onClick={() => setDeleting(row)}
                        />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('master.workflows.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('master.workflows.title')}
                    description={t('master.workflows.description')}
                />

                <DataTable
                    data={workflows}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('master.workflows.searchPlaceholder')}
                    emptyMessage={t('master.workflows.empty')}
                    actions={
                        can('c-workflows') && (
                            <AddButton asChild>
                                <Link href={WorkflowController.create()}>
                                    {t('common.addNew')}
                                </Link>
                            </AddButton>
                        )
                    }
                    bulkDelete={
                        can('d-workflows')
                            ? {
                                  itemLabel: t('master.workflows.itemLabel'),
                                  canSelect: (row) => row.approvals_count === 0,
                                  onConfirm: (ids) =>
                                      router.delete(
                                          WorkflowController.destroyMany.url(),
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
                itemName={deleting?.name ?? ''}
                details={t('master.workflows.deleteDescription')}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(
                            WorkflowController.destroy.url(deleting.id),
                            { preserveScroll: true },
                        );
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

WorkflowsIndex.layout = {
    breadcrumbs: [
        { title: 'master.workflows.title', href: WorkflowController.index() },
    ],
};
