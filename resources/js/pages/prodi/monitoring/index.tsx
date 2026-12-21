import { Form, Head } from '@inertiajs/react';
import { CheckCircle2, Clock, RefreshCcw } from 'lucide-react';
import { useState } from 'react';
import TitleChangeController from '@/actions/App/Http/Controllers/Prodi/TitleChangeController';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { FormField } from '@/components/form-field';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate, formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import prodi from '@/routes/prodi';
import type { ListFilters, Paginated } from '@/types';

type ThesisRow = {
    id: number;
    student: { name: string; nim: string; study_program: string };
    title: string | null;
    period: {
        status: PeriodStatus | null;
        deadline: string | null;
        extension_deadline: string | null;
    };
    can_change_title: boolean;
    supervisors: {
        position: number;
        name: string;
        last_activity_at: string | null;
        pending_reviews: number;
    }[];
    approvals: { stage: string; approved: number; complete: boolean }[];
};

type PeriodStatus = 'on_track' | 'extension' | 'overdue';

const periodStyles: Record<PeriodStatus, string> = {
    on_track:
        'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
    extension:
        'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
    overdue:
        'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
};

export default function MonitoringIndex({
    theses,
    filters,
}: {
    theses: Paginated<ThesisRow>;
    filters: ListFilters;
}) {
    const { t, translateKey, locale } = useTranslation();
    const [changing, setChanging] = useState<ThesisRow | null>(null);

    const columns: DataTableColumn<ThesisRow>[] = [
        {
            header: t('progress.monitoring.columns.student'),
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
            header: t('progress.monitoring.columns.title'),
            className: 'whitespace-normal',
            cell: (row) => (
                <span className="line-clamp-2">{row.title ?? '–'}</span>
            ),
        },
        {
            header: t('progress.monitoring.columns.period'),
            cell: (row) =>
                row.period.status === null ? (
                    <span className="text-muted-foreground">–</span>
                ) : (
                    <div className="flex flex-col items-start gap-1">
                        <Badge
                            variant="outline"
                            className={periodStyles[row.period.status]}
                        >
                            {t(
                                `progress.monitoring.period.${row.period.status}`,
                            )}
                        </Badge>
                        <span className="text-xs text-muted-foreground">
                            {t(
                                row.period.status === 'on_track'
                                    ? 'progress.monitoring.period.until'
                                    : 'progress.monitoring.period.extensionUntil',
                                {
                                    date: formatDate(
                                        (row.period.status === 'on_track'
                                            ? row.period.deadline
                                            : row.period.extension_deadline) ??
                                            '',
                                        locale,
                                    ),
                                },
                            )}
                        </span>
                        {row.period.status === 'overdue' &&
                            row.can_change_title && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setChanging(row)}
                                >
                                    <RefreshCcw />
                                    {t('progress.monitoring.titleChange.open')}
                                </Button>
                            )}
                    </div>
                ),
        },
        {
            header: t('progress.monitoring.columns.supervisors'),
            className: 'whitespace-normal',
            cell: (row) =>
                row.supervisors.length === 0 ? (
                    <span className="text-muted-foreground">
                        {t('progress.monitoring.noSupervisors')}
                    </span>
                ) : (
                    <div className="grid gap-2">
                        {row.supervisors.map((supervisor) => (
                            <div key={supervisor.position} className="grid">
                                <span className="font-medium">
                                    {t('progress.supervisorPosition', {
                                        position: supervisor.position,
                                    })}
                                    : {supervisor.name}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {supervisor.last_activity_at
                                        ? t(
                                              'progress.monitoring.lastActivity',
                                              {
                                                  time: formatDateTime(
                                                      supervisor.last_activity_at,
                                                      locale,
                                                  ),
                                              },
                                          )
                                        : t('progress.monitoring.noActivity')}
                                </span>
                                <span
                                    className={cn(
                                        'text-xs',
                                        supervisor.pending_reviews > 0
                                            ? 'font-medium text-amber-700 dark:text-amber-300'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {supervisor.pending_reviews > 0
                                        ? t(
                                              'progress.monitoring.pendingReviews',
                                              {
                                                  count: supervisor.pending_reviews,
                                              },
                                          )
                                        : t(
                                              'progress.monitoring.noPendingReviews',
                                          )}
                                </span>
                            </div>
                        ))}
                    </div>
                ),
        },
        {
            header: t('progress.monitoring.columns.approvals'),
            cell: (row) => (
                <div className="flex flex-col items-center gap-1">
                    {row.approvals.map((approval) => (
                        <Badge
                            key={approval.stage}
                            variant={
                                approval.complete ? 'secondary' : 'outline'
                            }
                        >
                            {approval.complete ? <CheckCircle2 /> : <Clock />}
                            {translateKey(
                                `supervision.approvalStages.${approval.stage}`,
                            )}{' '}
                            {t('progress.monitoring.approvedCount', {
                                count: approval.approved,
                            })}
                        </Badge>
                    ))}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('progress.monitoring.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('progress.monitoring.title')}
                    description={t('progress.monitoring.description')}
                />

                <DataTable
                    data={theses}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'progress.monitoring.searchPlaceholder',
                    )}
                    emptyMessage={t('progress.monitoring.empty')}
                />
            </div>

            <Dialog
                open={changing !== null}
                onOpenChange={(open) => !open && setChanging(null)}
            >
                <DialogContent>
                    {changing && (
                        <TitleChangeForm
                            key={changing.id}
                            thesis={changing}
                            onSuccess={() => setChanging(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

function TitleChangeForm({
    thesis,
    onSuccess,
}: {
    thesis: ThesisRow;
    onSuccess: () => void;
}) {
    const { t } = useTranslation();

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {t('progress.monitoring.titleChange.title', {
                        name: thesis.student.name,
                    })}
                </DialogTitle>
                <DialogDescription>
                    {t('progress.monitoring.titleChange.description')}
                </DialogDescription>
            </DialogHeader>

            <Form
                {...TitleChangeController.store.form(thesis.id)}
                options={{ preserveScroll: true }}
                onSuccess={onSuccess}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <p className="rounded-lg border bg-muted/40 px-3 py-2 text-sm">
                            {thesis.title ?? '–'}
                        </p>
                        <FormField
                            id="reason"
                            label={t('progress.monitoring.titleChange.reason')}
                            error={errors.reason}
                        >
                            <Textarea
                                id="reason"
                                name="reason"
                                rows={3}
                                required
                                minLength={10}
                                maxLength={1000}
                                placeholder={t(
                                    'progress.monitoring.titleChange.reasonPlaceholder',
                                )}
                            />
                        </FormField>
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    {t('common.cancel')}
                                </Button>
                            </DialogClose>
                            <Button variant="destructive" disabled={processing}>
                                {t('progress.monitoring.titleChange.submit')}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}

MonitoringIndex.layout = {
    breadcrumbs: [
        { title: 'progress.monitoring.title', href: prodi.monitoring.index() },
    ],
};
