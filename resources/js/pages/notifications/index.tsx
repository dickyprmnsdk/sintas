import { Head, router } from '@inertiajs/react';
import { CheckCheck } from 'lucide-react';
import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
import { AddButton, DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ListFilters, Paginated } from '@/types';

type NotificationRow = {
    id: string;
    message: string;
    params: Record<string, string | number>;
    url: string | null;
    read_at: string | null;
    created_at: string | null;
};

export default function NotificationsIndex({
    notifications,
    filters,
}: {
    notifications: Paginated<NotificationRow>;
    filters: ListFilters;
}) {
    const { t, translateKey, locale } = useTranslation();
    const hasUnread = notifications.data.some((row) => row.read_at === null);

    /** DataTable keys rows by a number; notification IDs are UUIDs. */
    const rows = notifications.data.map((row, index) => ({
        ...row,
        key: row.id,
        id: index,
    }));

    const tableColumns: DataTableColumn<(typeof rows)[number]>[] = [
        {
            header: t('notifications.columns.message'),
            className: 'whitespace-normal',
            cell: (row) => (
                <button
                    type="button"
                    onClick={() =>
                        router.post(
                            NotificationController.read.url(row.key),
                            {},
                            { preserveScroll: true },
                        )
                    }
                    className={cn(
                        'flex w-full items-start justify-center gap-2 text-center hover:underline',
                        row.read_at === null && 'font-semibold',
                    )}
                >
                    {row.read_at === null && (
                        <Badge className="shrink-0">
                            {t('notifications.unread')}
                        </Badge>
                    )}
                    <span>
                        {translateKey(
                            `notifications.messages.${row.message}`,
                            row.params,
                        )}
                    </span>
                </button>
            ),
        },
        {
            header: t('notifications.columns.time'),
            className: 'w-56',
            cell: (row) =>
                row.created_at ? formatDateTime(row.created_at, locale) : '–',
        },
    ];

    return (
        <>
            <Head title={t('notifications.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('notifications.title')}
                    description={t('notifications.description')}
                />

                <DataTable
                    data={{ ...notifications, data: rows }}
                    filters={filters}
                    columns={tableColumns}
                    searchPlaceholder={t('notifications.searchPlaceholder')}
                    emptyMessage={t('notifications.empty')}
                    bulkDelete={{
                        itemLabel: t('notifications.itemLabel'),
                        onConfirm: (ids) =>
                            router.delete(
                                NotificationController.destroyMany.url(),
                                {
                                    data: {
                                        ids: rows
                                            .filter((row) =>
                                                ids.includes(row.id),
                                            )
                                            .map((row) => row.key),
                                    },
                                    preserveScroll: true,
                                },
                            ),
                    }}
                    actions={
                        hasUnread && (
                            <AddButton
                                onClick={() =>
                                    router.post(
                                        NotificationController.readAll.url(),
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <CheckCheck />
                                {t('notifications.markAllRead')}
                            </AddButton>
                        )
                    }
                />
            </div>
        </>
    );
}

NotificationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'notifications.title',
            href: NotificationController.index(),
        },
    ],
};
