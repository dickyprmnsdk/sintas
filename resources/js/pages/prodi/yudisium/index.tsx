import { Head } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import prodi from '@/routes/prodi';
import type { ListFilters, Paginated } from '@/types';

type ParticipantRow = {
    id: number;
    student: { name: string; nim: string };
    thesis_title: string | null;
    period: string;
    status: 'submitted' | 'revision_requested' | 'verified' | 'rejected';
    decree_number: string | null;
    is_graduated: boolean;
};

export default function YudisiumIndex({
    participants,
    filters,
}: {
    participants: Paginated<ParticipantRow>;
    filters: ListFilters;
}) {
    const { t } = useTranslation();

    const columns: DataTableColumn<ParticipantRow>[] = [
        {
            header: t('activities.yudisium.columns.student'),
            className: 'whitespace-normal',
            cell: (row) => (
                <>
                    <div className="font-medium">{row.student.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.student.nim}
                    </div>
                    {row.thesis_title && (
                        <div className="mt-1 line-clamp-2 text-xs">
                            {row.thesis_title}
                        </div>
                    )}
                </>
            ),
        },
        {
            header: t('activities.yudisium.columns.period'),
            cell: (row) => row.period,
        },
        {
            header: t('activities.yudisium.columns.status'),
            cell: (row) => (
                <Badge variant="secondary">
                    {t(`activities.statuses.${row.status}`)}
                </Badge>
            ),
        },
        {
            header: t('activities.yudisium.columns.decree'),
            cell: (row) =>
                row.decree_number ? (
                    <div className="grid justify-items-center gap-1">
                        <span className="font-mono text-sm">
                            {row.decree_number}
                        </span>
                        {row.is_graduated ? (
                            <Badge>
                                <CheckCircle2 />
                                {t('activities.yudisium.graduated')}
                            </Badge>
                        ) : (
                            <Badge variant="outline">
                                {t('activities.yudisium.decreeDraft')}
                            </Badge>
                        )}
                    </div>
                ) : (
                    '–'
                ),
        },
    ];

    return (
        <>
            <Head title={t('activities.yudisium.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.yudisium.title')}
                    description={t('activities.yudisium.description')}
                />

                <DataTable
                    data={participants}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'activities.yudisium.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.yudisium.empty')}
                />
            </div>
        </>
    );
}

YudisiumIndex.layout = {
    breadcrumbs: [
        { title: 'activities.yudisium.title', href: prodi.yudisium.index() },
    ],
};
