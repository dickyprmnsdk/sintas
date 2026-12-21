import { Head, router, usePoll } from '@inertiajs/react';
import { Loader2, RefreshCw } from 'lucide-react';
import { useEffect, useState } from 'react';
import SyncController from '@/actions/App/Http/Controllers/Admin/SyncController';
import { AddButton, DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import { quietPollOptions } from '@/lib/polling';
import { cn } from '@/lib/utils';
import type { ListFilters, Paginated } from '@/types';

type SyncStatus =
    | 'queued'
    | 'running'
    | 'succeeded'
    | 'partially_failed'
    | 'failed';

type SyncRunRow = {
    id: number;
    status: SyncStatus;
    is_demo: boolean;
    triggered_by: string | null;
    created_at: string | null;
    started_at: string | null;
    finished_at: string | null;
    stats: Record<string, Record<string, number>> | null;
    failures: { message: string; params: Record<string, string> }[];
    error_message: string | null;
};

type Props = {
    syncRuns: Paginated<SyncRunRow>;
    filters: ListFilters;
    hasActiveRun: boolean;
};

const statusStyles: Record<SyncStatus, string> = {
    queued: 'border-transparent bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
    running:
        'border-transparent bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-200',
    succeeded:
        'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200',
    partially_failed:
        'border-transparent bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200',
    failed: 'border-transparent bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-200',
};

function statTotal(
    stats: SyncRunRow['stats'],
    group: string,
    keys: string[],
): number {
    return keys.reduce((total, key) => total + (stats?.[group]?.[key] ?? 0), 0);
}

export default function SyncIndex({ syncRuns, filters, hasActiveRun }: Props) {
    const { t, translateKey, locale } = useTranslation();
    const [selectedRun, setSelectedRun] = useState<SyncRunRow | null>(null);
    const { start, stop } = usePoll(
        3000,
        () => quietPollOptions(['syncRuns', 'hasActiveRun'], () => stop()),
        { autoStart: false },
    );

    useEffect(() => {
        if (hasActiveRun) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [hasActiveRun, start, stop]);

    const columns: DataTableColumn<SyncRunRow>[] = [
        {
            header: t('sync.columns.startedAt'),
            cell: (row) =>
                row.created_at ? formatDateTime(row.created_at, locale) : '–',
        },
        {
            header: t('sync.columns.status'),
            cell: (row) => (
                <Badge className={cn(statusStyles[row.status])}>
                    {row.status === 'running' && (
                        <Loader2 className="animate-spin" />
                    )}
                    {t(`sync.status.${row.status}`)}
                </Badge>
            ),
        },
        {
            header: t('sync.columns.triggeredBy'),
            cell: (row) => row.triggered_by ?? t('sync.system'),
        },
        {
            header: t('sync.columns.summary'),
            cell: (row) =>
                row.stats
                    ? t('sync.summary', {
                          students: statTotal(row.stats, 'students', [
                              'created',
                              'updated',
                          ]),
                          lecturers: statTotal(row.stats, 'lecturers', [
                              'created',
                              'updated',
                          ]),
                          accounts: statTotal(row.stats, 'accounts', [
                              'created',
                          ]),
                      })
                    : '–',
        },
        {
            header: t('sync.columns.failures'),
            cell: (row) => (
                <span
                    className={cn(
                        row.failures.length > 0 &&
                            'font-semibold text-red-600 dark:text-red-400',
                    )}
                >
                    {row.failures.length}
                </span>
            ),
        },
        {
            header: t('table.actions'),
            className: 'w-32',
            cell: (row) => (
                <Button
                    variant="outline"
                    className="h-9 px-4 text-xs font-semibold uppercase"
                    disabled={!row.status || !row.finished_at}
                    onClick={() => setSelectedRun(row)}
                >
                    {t('sync.viewDetails')}
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title={t('sync.title')} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={t('sync.title')}
                        description={t('sync.description')}
                    />
                    <AddButton
                        disabled={hasActiveRun}
                        onClick={() =>
                            router.post(
                                SyncController.store.url(),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <RefreshCw
                            className={cn(hasActiveRun && 'animate-spin')}
                        />
                        {t('sync.syncNow')}
                    </AddButton>
                </div>

                {hasActiveRun && (
                    <Alert>
                        <Loader2 className="animate-spin" />
                        <AlertDescription>
                            {t('sync.inProgress')}
                        </AlertDescription>
                    </Alert>
                )}

                <DataTable
                    data={syncRuns}
                    filters={filters}
                    columns={columns}
                    emptyMessage={t('sync.empty')}
                />
            </div>

            <Dialog
                open={selectedRun !== null}
                onOpenChange={(open) => !open && setSelectedRun(null)}
            >
                <DialogContent className="sm:max-w-2xl">
                    {selectedRun && (
                        <>
                            <DialogHeader>
                                <DialogTitle>
                                    {t('sync.detailsTitle', {
                                        id: selectedRun.id,
                                    })}
                                </DialogTitle>
                            </DialogHeader>

                            {selectedRun.started_at &&
                                selectedRun.finished_at && (
                                    <p className="text-sm text-muted-foreground">
                                        {t('sync.duration', {
                                            seconds: Math.max(
                                                0,
                                                Math.round(
                                                    (new Date(
                                                        selectedRun.finished_at,
                                                    ).getTime() -
                                                        new Date(
                                                            selectedRun.started_at,
                                                        ).getTime()) /
                                                        1000,
                                                ),
                                            ),
                                        })}
                                    </p>
                                )}

                            {selectedRun.stats && (
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {Object.entries(selectedRun.stats).map(
                                        ([group, counts]) => (
                                            <div
                                                key={group}
                                                className="rounded-lg border p-3"
                                            >
                                                <p className="text-sm font-medium">
                                                    {translateKey(
                                                        `sync.stats.${group}`,
                                                    )}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {Object.entries(counts)
                                                        .map(
                                                            ([key, value]) =>
                                                                `${value} ${translateKey(`sync.stats.${key}`)}`,
                                                        )
                                                        .join(' · ')}
                                                </p>
                                            </div>
                                        ),
                                    )}
                                </div>
                            )}

                            {selectedRun.error_message && (
                                <Alert variant="destructive">
                                    <AlertTitle>
                                        {t('sync.errorMessage')}
                                    </AlertTitle>
                                    <AlertDescription>
                                        {selectedRun.error_message}
                                    </AlertDescription>
                                </Alert>
                            )}

                            <div className="max-h-64 space-y-1 overflow-y-auto">
                                {selectedRun.failures.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        {t('sync.noFailures')}
                                    </p>
                                ) : (
                                    <ul className="list-inside list-disc text-sm text-red-700 dark:text-red-300">
                                        {selectedRun.failures.map(
                                            (failure, index) => (
                                                <li key={index}>
                                                    {translateKey(
                                                        failure.message,
                                                        failure.params,
                                                    )}
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                )}
                            </div>
                        </>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

SyncIndex.layout = {
    breadcrumbs: [{ title: 'sync.title', href: SyncController.index() }],
};
