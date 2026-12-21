import { Form, Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useState } from 'react';
import RegistrationController from '@/actions/App/Http/Controllers/Prodi/RegistrationController';
import { DataTable, EditButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useCan } from '@/hooks/use-can';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ListFilters, Paginated } from '@/types';

type RegistrationStatus =
    | 'submitted'
    | 'revision_requested'
    | 'verified'
    | 'rejected';

type RegistrationRow = {
    id: number;
    status: RegistrationStatus;
    type: 'proposal_seminar' | 'final_defense';
    period: string;
    study_program: string;
    student: { name: string; nim: string };
    thesis_title: string | null;
    submitted_at: string;
    verified_at: string | null;
    verified_by: string | null;
    verification_notes: string | null;
    documents: {
        document_type: string;
        original_name: string;
        download_url: string;
    }[];
};

const DECISIONS = ['verified', 'revision_requested', 'rejected'] as const;

export default function RegistrationsIndex({
    registrations,
    filters,
    statuses,
}: {
    registrations: Paginated<RegistrationRow>;
    filters: ListFilters & { status: RegistrationStatus };
    statuses: RegistrationStatus[];
}) {
    const { t, locale } = useTranslation();
    const [reviewing, setReviewing] = useState<RegistrationRow | null>(null);

    const columns: DataTableColumn<RegistrationRow>[] = [
        {
            header: t('activities.verification.columns.student'),
            cell: (row) => (
                <>
                    <div className="font-medium">{row.student.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.student.nim} · {row.study_program}
                    </div>
                </>
            ),
        },
        {
            header: t('activities.verification.columns.period'),
            className: 'whitespace-normal',
            cell: (row) => (
                <>
                    <div className="font-medium">{row.period}</div>
                    <div className="text-xs text-muted-foreground">
                        {t(`activities.types.${row.type}`)}
                    </div>
                </>
            ),
        },
        {
            header: t('activities.verification.columns.submittedAt'),
            cell: (row) => formatDateTime(row.submitted_at, locale),
        },
        {
            header: t('activities.verification.columns.status'),
            cell: (row) => (
                <Badge variant="secondary">
                    {t(`activities.statuses.${row.status}`)}
                </Badge>
            ),
        },
        {
            header: t('table.actions'),
            className: 'w-32',
            cell: (row) => (
                <EditButton onClick={() => setReviewing(row)}>
                    {row.status === 'submitted'
                        ? t('activities.verification.review')
                        : t('activities.verification.view')}
                </EditButton>
            ),
        },
    ];

    return (
        <>
            <Head title={t('activities.verification.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.verification.title')}
                    description={t('activities.verification.description')}
                />

                <DataTable
                    data={registrations}
                    filters={filters}
                    columns={columns}
                    filter={{
                        name: 'status',
                        value: filters.status,
                        label: t('table.filterStatus'),
                        options: statuses.map((status) => ({
                            value: status,
                            label: t(`activities.statuses.${status}`),
                        })),
                    }}
                    searchPlaceholder={t(
                        'activities.verification.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.verification.empty')}
                />
            </div>

            <Dialog
                open={reviewing !== null}
                onOpenChange={(open) => !open && setReviewing(null)}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    {reviewing && (
                        <ReviewPanel
                            key={reviewing.id}
                            registration={reviewing}
                            onDecided={() => setReviewing(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

function ReviewPanel({
    registration,
    onDecided,
}: {
    registration: RegistrationRow;
    onDecided: () => void;
}) {
    const { t, locale } = useTranslation();
    const { can } = useCan();
    const [decision, setDecision] =
        useState<(typeof DECISIONS)[number]>('verified');

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {t('activities.verification.dialogTitle')}
                </DialogTitle>
            </DialogHeader>

            <div className="grid gap-1">
                <p className="font-semibold">
                    {registration.student.name} · {registration.student.nim}
                </p>
                <p className="text-sm text-muted-foreground">
                    {t(`activities.types.${registration.type}`)} ·{' '}
                    {registration.period}
                </p>
                {registration.thesis_title && (
                    <p className="text-sm">{registration.thesis_title}</p>
                )}
            </div>

            <div className="grid gap-2">
                <p className="text-sm font-semibold">
                    {t('activities.verification.documents')}
                </p>
                <ul className="grid gap-2">
                    {registration.documents.map((document) => (
                        <li
                            key={document.download_url}
                            className="flex min-w-0 items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm"
                        >
                            <span className="grid min-w-0">
                                <span className="font-medium">
                                    {document.document_type}
                                </span>
                                <span className="truncate text-xs text-muted-foreground">
                                    {document.original_name}
                                </span>
                            </span>
                            <a
                                href={document.download_url}
                                className="shrink-0 text-primary"
                                aria-label={document.original_name}
                            >
                                <Download className="size-4" />
                            </a>
                        </li>
                    ))}
                </ul>
            </div>

            {registration.status === 'submitted' &&
            can('verify-registrations') ? (
                <Form
                    {...RegistrationController.decide.form(registration.id)}
                    transform={(data) => ({ ...data, decision })}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onDecided}
                    className="grid gap-4 border-t pt-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label>
                                    {t('activities.verification.decision')}
                                </Label>
                                <div className="grid gap-2 sm:grid-cols-3">
                                    {DECISIONS.map((option) => (
                                        <button
                                            key={option}
                                            type="button"
                                            onClick={() => setDecision(option)}
                                            aria-pressed={decision === option}
                                            className={cn(
                                                'rounded-lg border p-3 text-sm font-medium transition-colors',
                                                decision === option
                                                    ? 'border-primary bg-muted'
                                                    : 'hover:bg-muted/50',
                                            )}
                                        >
                                            {t(
                                                `activities.verification.decisions.${option}`,
                                            )}
                                        </button>
                                    ))}
                                </div>
                                <InputError message={errors.decision} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="notes">
                                    {t('activities.verification.notes')}
                                </Label>
                                <Textarea
                                    id="notes"
                                    name="notes"
                                    rows={3}
                                    maxLength={2000}
                                    placeholder={t(
                                        'activities.verification.notesPlaceholder',
                                    )}
                                />
                                <InputError message={errors.notes} />
                            </div>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        {t('common.cancel')}
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>
                                    {t(
                                        'activities.verification.submitDecision',
                                    )}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            ) : (
                <div className="grid gap-2 border-t pt-4 text-sm">
                    {registration.verified_by && registration.verified_at && (
                        <p className="text-muted-foreground">
                            {t('activities.verification.decidedBy', {
                                name: registration.verified_by,
                                date: formatDateTime(
                                    registration.verified_at,
                                    locale,
                                ),
                            })}
                        </p>
                    )}
                    {registration.verification_notes && (
                        <p className="whitespace-pre-line">
                            {registration.verification_notes}
                        </p>
                    )}
                </div>
            )}
        </>
    );
}

RegistrationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'activities.verification.title',
            href: RegistrationController.index(),
        },
    ],
};
