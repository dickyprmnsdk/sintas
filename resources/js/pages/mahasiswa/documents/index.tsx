import { Head, router } from '@inertiajs/react';
import { Download, Presentation } from 'lucide-react';
import { useState } from 'react';
import DraftController from '@/actions/App/Http/Controllers/Supervision/DraftController';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
import { AddButton, DataTable, DeleteButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import mahasiswa from '@/routes/mahasiswa';
import type { ListFilters, Paginated } from '@/types';

type DocumentRow = {
    id: number;
    stage: string;
    topic: string;
    version: number;
    file_name: string;
    size: number;
    uploaded_at: string | null;
    download_url: string;
    presentation_name: string | null;
    presentation_url: string | null;
    can_delete: boolean;
    reviews: { position: number; status: 'approved' | 'revision_requested' }[];
};

export default function MyDocumentsIndex({
    documents,
    filters,
    hasThesis,
}: {
    documents: Paginated<DocumentRow>;
    filters: ListFilters;
    hasThesis: boolean;
}) {
    const { t, translateKey, locale } = useTranslation();
    const [deleting, setDeleting] = useState<DocumentRow | null>(null);

    const columns: DataTableColumn<DocumentRow>[] = [
        {
            header: t('progress.documents.columns.draft'),
            className: 'whitespace-normal',
            cell: (row) => (
                <span className="font-medium">
                    {translateKey(`supervision.stages.${row.stage}`)} ·{' '}
                    {row.topic} · v{row.version}
                </span>
            ),
        },
        {
            header: t('progress.documents.columns.file'),
            className: 'whitespace-normal',
            cell: (row) => (
                <>
                    <div>{row.file_name}</div>
                    <div className="text-xs text-muted-foreground">
                        {Math.max(1, Math.round(row.size / 1024))} KB
                    </div>
                    {row.presentation_url && (
                        <a
                            href={row.presentation_url}
                            className="mt-1 inline-flex items-center gap-1 text-xs text-primary hover:underline"
                        >
                            <Presentation className="size-3" />
                            {row.presentation_name}
                        </a>
                    )}
                </>
            ),
        },
        {
            header: t('progress.documents.columns.uploadedAt'),
            cell: (row) =>
                row.uploaded_at ? formatDateTime(row.uploaded_at, locale) : '–',
        },
        {
            header: t('progress.documents.columns.reviews'),
            cell: (row) => (
                <div className="flex flex-wrap justify-center gap-1">
                    {row.reviews.length === 0 ? (
                        <span className="text-xs text-muted-foreground">
                            {t('supervision.draft.notReviewed')}
                        </span>
                    ) : (
                        row.reviews.map((review) => (
                            <Badge
                                key={review.position}
                                variant={
                                    review.status === 'approved'
                                        ? 'secondary'
                                        : 'outline'
                                }
                            >
                                {t('progress.supervisorPosition', {
                                    position: review.position,
                                })}
                                :{' '}
                                {t(
                                    `supervision.draft.reviewStatus.${review.status}`,
                                )}
                            </Badge>
                        ))
                    )}
                </div>
            ),
        },
        {
            header: t('table.actions'),
            className: 'w-56',
            cell: (row) => (
                <div className="flex justify-center gap-2">
                    <AddButton asChild className="h-9">
                        <a href={row.download_url}>
                            <Download />
                            {t('progress.documents.download')}
                        </a>
                    </AddButton>
                    {row.can_delete && (
                        <DeleteButton onClick={() => setDeleting(row)} />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('progress.documents.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('progress.documents.title')}
                    description={t('progress.documents.description')}
                />

                {!hasThesis && (
                    <Alert>
                        <AlertDescription>
                            {t('progress.documents.noThesis')}
                        </AlertDescription>
                    </Alert>
                )}

                <DataTable
                    data={documents}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'progress.documents.searchPlaceholder',
                    )}
                    emptyMessage={t('progress.documents.empty')}
                />
            </div>

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={
                    deleting
                        ? `${translateKey(`supervision.stages.${deleting.stage}`)} · ${deleting.topic} · v${deleting.version}`
                        : ''
                }
                details={t('supervision.draft.deleteDetails')}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(
                            DraftController.destroy.url(deleting.id),
                            {
                                preserveScroll: true,
                            },
                        );
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

MyDocumentsIndex.layout = {
    breadcrumbs: [
        {
            title: 'progress.documents.title',
            href: mahasiswa.documents.index(),
        },
    ],
};
