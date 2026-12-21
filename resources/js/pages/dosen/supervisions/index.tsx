import { Head } from '@inertiajs/react';
import SupervisionController from '@/actions/App/Http/Controllers/Dosen/SupervisionController';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/format';
import type { ListFilters, Paginated } from '@/types';

type AssignmentRow = {
    id: number;
    position: number;
    assigned_at: string;
    title: string;
    student: { nim: string; name: string; study_program: string };
    co_supervisor: string | null;
};

export default function SupervisionsIndex({
    assignments,
    filters,
    isLinked,
}: {
    assignments: Paginated<AssignmentRow>;
    filters: ListFilters;
    isLinked: boolean;
}) {
    const { t, locale } = useTranslation();

    const columns: DataTableColumn<AssignmentRow>[] = [
        {
            header: t('thesis.lecturer.columns.student'),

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
            header: t('thesis.lecturer.columns.title'),
            className: 'whitespace-normal',
            cell: (row) => <span className="line-clamp-2">{row.title}</span>,
        },
        {
            header: t('thesis.lecturer.columns.role'),
            cell: (row) => (
                <Badge variant="secondary">
                    {t('thesis.supervisorPosition', { position: row.position })}
                </Badge>
            ),
        },
        {
            header: t('thesis.lecturer.columns.coSupervisor'),
            className: 'whitespace-normal',
            cell: (row) => row.co_supervisor ?? '–',
        },
        {
            header: t('thesis.lecturer.columns.assignedAt'),
            cell: (row) => formatDate(row.assigned_at, locale),
        },
    ];

    return (
        <>
            <Head title={t('thesis.lecturer.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('thesis.lecturer.title')}
                    description={t('thesis.lecturer.description')}
                />

                {!isLinked && (
                    <Alert>
                        <AlertDescription>
                            {t('thesis.lecturer.notLinked')}
                        </AlertDescription>
                    </Alert>
                )}

                <DataTable
                    data={assignments}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('thesis.lecturer.searchPlaceholder')}
                    emptyMessage={t('thesis.lecturer.empty')}
                />
            </div>
        </>
    );
}

SupervisionsIndex.layout = {
    breadcrumbs: [
        { title: 'thesis.lecturer.title', href: SupervisionController.index() },
    ],
};
