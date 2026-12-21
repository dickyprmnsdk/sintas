import { Head } from '@inertiajs/react';
import { useState } from 'react';
import AuditLogController from '@/actions/App/Http/Controllers/Admin/AuditLogController';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import type { ListFilters, Paginated } from '@/types';

type AuditEntry = {
    id: number;
    created_at: string;
    actor: string | null;
    action: string;
    subject_type: string | null;
    subject_label: string | null;
    properties: Record<string, unknown>;
    ip_address: string | null;
};

function formatValue(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '–';
    }

    if (typeof value === 'boolean') {
        return value ? '✓' : '✗';
    }

    if (typeof value === 'string' || typeof value === 'number') {
        return String(value);
    }

    return JSON.stringify(value) ?? '–';
}

export default function AuditLogsIndex({
    entries,
    filters,
}: {
    entries: Paginated<AuditEntry>;
    filters: ListFilters;
}) {
    const { t, translateKey, locale } = useTranslation();
    const [selected, setSelected] = useState<AuditEntry | null>(null);
    const actionLabel = (action: string): string =>
        translateKey(`audit.actions.${action.replace(/\./g, '_')}`);

    const columns: DataTableColumn<AuditEntry>[] = [
        {
            header: t('audit.columns.time'),
            cell: (row) => formatDateTime(row.created_at, locale),
        },
        {
            header: t('audit.columns.actor'),
            cell: (row) => row.actor ?? t('audit.system'),
        },
        {
            header: t('audit.columns.action'),
            cell: (row) => (
                <Badge variant="secondary">{actionLabel(row.action)}</Badge>
            ),
        },
        {
            header: t('audit.columns.subject'),
            className: 'whitespace-normal',
            cell: (row) => row.subject_label ?? '–',
        },
        {
            header: t('table.actions'),
            className: 'w-32',
            cell: (row) => (
                <Button
                    variant="outline"
                    className="h-9 px-4 text-xs font-semibold uppercase"
                    onClick={() => setSelected(row)}
                >
                    {t('audit.details')}
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title={t('audit.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('audit.title')}
                    description={t('audit.description')}
                />

                <DataTable
                    data={entries}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('audit.searchPlaceholder')}
                    emptyMessage={t('audit.empty')}
                />
            </div>

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => !open && setSelected(null)}
            >
                <DialogContent className="sm:max-w-xl">
                    {selected && (
                        <>
                            <DialogHeader>
                                <DialogTitle>
                                    {t('audit.detailsTitle', {
                                        id: selected.id,
                                    })}
                                </DialogTitle>
                                <DialogDescription>
                                    {actionLabel(selected.action)} ·{' '}
                                    {formatDateTime(
                                        selected.created_at,
                                        locale,
                                    )}
                                </DialogDescription>
                            </DialogHeader>
                            <div className="grid gap-1 text-sm">
                                <p>
                                    <span className="text-muted-foreground">
                                        {t('audit.columns.actor')}:
                                    </span>{' '}
                                    {selected.actor ?? t('audit.system')}
                                </p>
                                <p>
                                    <span className="text-muted-foreground">
                                        {t('audit.columns.subject')}:
                                    </span>{' '}
                                    {selected.subject_label ?? '–'}
                                </p>
                                {selected.ip_address && (
                                    <p className="text-xs text-muted-foreground">
                                        {t('audit.ip', {
                                            ip: selected.ip_address,
                                        })}
                                    </p>
                                )}
                            </div>
                            {Object.keys(selected.properties).length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('audit.noDetails')}
                                </p>
                            ) : (
                                <dl className="grid gap-2 rounded-lg border bg-muted/40 p-3 text-sm">
                                    {Object.entries(selected.properties).map(
                                        ([key, value]) => (
                                            <div
                                                key={key}
                                                className="grid gap-0.5 sm:grid-cols-[160px_1fr]"
                                            >
                                                <dt className="font-mono text-xs text-muted-foreground">
                                                    {key}
                                                </dt>
                                                <dd className="break-words whitespace-pre-wrap">
                                                    {formatValue(value)}
                                                </dd>
                                            </div>
                                        ),
                                    )}
                                </dl>
                            )}
                        </>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

AuditLogsIndex.layout = {
    breadcrumbs: [{ title: 'audit.title', href: AuditLogController.index() }],
};
