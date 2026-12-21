import { Head, Link } from '@inertiajs/react';
import { MessageSquare } from 'lucide-react';
import { DataTable, EditButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import dosen from '@/routes/dosen';
import type { ListFilters, Paginated } from '@/types';

type RequestRow = {
    id: number;
    student: { name: string; nim: string };
    thesis_title: string | null;
    stage: string;
    topic: string;
    version: number;
    file_name: string;
    uploaded_at: string | null;
    position: number | null;
    conversation_id: number | null;
};

export default function ApprovalRequestsIndex({
    requests,
    filters,
    isLinked,
}: {
    requests: Paginated<RequestRow>;
    filters: ListFilters;
    isLinked: boolean;
}) {
    const { t, translateKey, locale } = useTranslation();

    const columns: DataTableColumn<RequestRow>[] = [
        {
            header: t('progress.approvalRequests.columns.student'),
            cell: (row) => (
                <>
                    <div className="font-medium">{row.student.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.student.nim}
                    </div>
                </>
            ),
        },
        {
            header: t('progress.approvalRequests.columns.draft'),
            className: 'whitespace-normal',
            cell: (row) => (
                <>
                    <div className="font-medium">
                        {translateKey(`supervision.stages.${row.stage}`)} ·{' '}
                        {row.topic} · v{row.version}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {row.file_name}
                    </div>
                </>
            ),
        },
        {
            header: t('progress.approvalRequests.columns.uploadedAt'),
            cell: (row) =>
                row.uploaded_at ? formatDateTime(row.uploaded_at, locale) : '–',
        },
        {
            header: t('progress.approvalRequests.columns.role'),
            cell: (row) =>
                row.position === null ? (
                    '–'
                ) : (
                    <Badge variant="secondary">
                        {t('progress.supervisorPosition', {
                            position: row.position,
                        })}
                    </Badge>
                ),
        },
        {
            header: t('table.actions'),
            className: 'w-36',
            cell: (row) =>
                row.conversation_id !== null && (
                    <EditButton asChild>
                        <Link
                            href={dosen.conversations.index({
                                query: { conversation: row.conversation_id },
                            })}
                        >
                            <MessageSquare />
                            {t('progress.approvalRequests.review')}
                        </Link>
                    </EditButton>
                ),
        },
    ];

    return (
        <>
            <Head title={t('progress.approvalRequests.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('progress.approvalRequests.title')}
                    description={t('progress.approvalRequests.description')}
                />

                {!isLinked && (
                    <Alert>
                        <AlertDescription>
                            {t('progress.approvalRequests.notLinked')}
                        </AlertDescription>
                    </Alert>
                )}

                <DataTable
                    data={requests}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'progress.approvalRequests.searchPlaceholder',
                    )}
                    emptyMessage={t('progress.approvalRequests.empty')}
                />
            </div>
        </>
    );
}

ApprovalRequestsIndex.layout = {
    breadcrumbs: [
        {
            title: 'progress.approvalRequests.title',
            href: dosen.approvalRequests.index(),
        },
    ],
};
