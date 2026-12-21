import { Head } from '@inertiajs/react';
import { ExternalLink, Presentation } from 'lucide-react';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { useBoardRole } from '@/hooks/use-board-role';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import dosen from '@/routes/dosen';
import type { ListFilters, Paginated } from '@/types';

type ScheduleRow = {
    id: number;
    type: 'proposal_seminar' | 'final_defense';
    student: { name: string; nim: string };
    thesis_title: string | null;
    starts_at: string;
    ends_at: string;
    room: string | null;
    location: string | null;
    meeting_url: string | null;
    role: { kind: 'supervisor' | 'examiner'; position: number | null };
    is_past: boolean;
    presentation_url: string | null;
};

export default function MySchedulesIndex({
    schedules,
    filters,
}: {
    schedules: Paginated<ScheduleRow>;
    filters: ListFilters;
}) {
    const { t, locale } = useTranslation();
    const boardRole = useBoardRole();

    const columns: DataTableColumn<ScheduleRow>[] = [
        {
            header: t('activities.mySchedules.columns.student'),
            className: 'whitespace-normal',
            cell: (row) => (
                <div className={cn(row.is_past && 'opacity-60')}>
                    <div className="font-medium">{row.student.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.student.nim}
                    </div>
                    {row.thesis_title && (
                        <div className="mt-1 line-clamp-2 text-xs">
                            {row.thesis_title}
                        </div>
                    )}
                </div>
            ),
        },
        {
            header: t('activities.mySchedules.columns.activity'),
            cell: (row) => t(`activities.types.${row.type}`),
        },
        {
            header: t('activities.mySchedules.columns.time'),
            cell: (row) => (
                <div className="text-sm">
                    <div>{formatDateTime(row.starts_at, locale)}</div>
                    <div className="text-muted-foreground">
                        – {formatDateTime(row.ends_at, locale)}
                    </div>
                    {row.is_past && (
                        <Badge variant="outline">
                            {t('activities.mySchedules.done')}
                        </Badge>
                    )}
                </div>
            ),
        },
        {
            header: t('activities.mySchedules.columns.place'),
            className: 'whitespace-normal',
            cell: (row) => (
                <div className="grid justify-items-center gap-1 text-sm">
                    <span>{row.room ?? t('activities.schedules.online')}</span>
                    {row.location && (
                        <span className="text-xs text-muted-foreground">
                            {row.location}
                        </span>
                    )}
                    {row.meeting_url && (
                        <a
                            href={row.meeting_url}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1 text-xs text-primary hover:underline"
                        >
                            <ExternalLink className="size-3" />
                            {t('activities.mySchedules.join')}
                        </a>
                    )}
                    {row.presentation_url && (
                        <a
                            href={row.presentation_url}
                            className="inline-flex items-center gap-1 text-xs text-primary hover:underline"
                        >
                            <Presentation className="size-3" />
                            {t('activities.registration.presentation.download')}
                        </a>
                    )}
                </div>
            ),
        },
        {
            header: t('activities.mySchedules.columns.role'),
            cell: (row) => (
                <Badge variant="secondary">
                    {boardRole(row.type, row.role.kind, row.role.position)}
                </Badge>
            ),
        },
    ];

    return (
        <>
            <Head title={t('activities.mySchedules.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.mySchedules.title')}
                    description={t('activities.mySchedules.description')}
                />

                <DataTable
                    data={schedules}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'activities.mySchedules.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.mySchedules.empty')}
                />
            </div>
        </>
    );
}

MySchedulesIndex.layout = {
    breadcrumbs: [
        {
            title: 'activities.mySchedules.title',
            href: dosen.schedules.index(),
        },
    ],
};
