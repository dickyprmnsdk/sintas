import { Form, Head, router } from '@inertiajs/react';
import { CheckCircle2, Send } from 'lucide-react';
import { useState } from 'react';
import GraduationDecisionController from '@/actions/App/Http/Controllers/Prodi/GraduationDecisionController';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
import { AddButton, DataTable, DeleteButton } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { FormField } from '@/components/form-field';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useCan } from '@/hooks/use-can';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/format';
import type { ListFilters, Paginated } from '@/types';

type DecisionRow = {
    id: number;
    decree_number: string;
    decided_on: string;
    notes: string | null;
    published_at: string | null;
    period: string;
    study_program: string;
    students: {
        name: string;
        nim: string;
        gpa: string | null;
        predicate: GraduationPredicate | null;
    }[];
};

type GraduationPredicate = 'satisfactory' | 'very_satisfactory' | 'cum_laude';

type PeriodOption = { id: number; name: string; candidates_count: number };

export default function GraduationDecisionsIndex({
    decisions,
    filters,
    periods,
    sequenceReady,
}: {
    decisions: Paginated<DecisionRow>;
    filters: ListFilters;
    periods: PeriodOption[];
    sequenceReady: boolean;
}) {
    const { t, locale } = useTranslation();
    const { can } = useCan();
    const [isCreating, setIsCreating] = useState(false);
    const [deleting, setDeleting] = useState<DecisionRow | null>(null);

    const columns: DataTableColumn<DecisionRow>[] = [
        {
            header: t('activities.graduations.columns.decree'),
            cell: (row) => (
                <>
                    <div className="font-mono font-medium">
                        {row.decree_number}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {formatDate(row.decided_on, locale)}
                    </div>
                </>
            ),
        },
        {
            header: t('activities.graduations.columns.period'),
            cell: (row) => (
                <>
                    <div>{row.period}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.study_program}
                    </div>
                </>
            ),
        },
        {
            header: t('activities.graduations.columns.students'),
            className: 'whitespace-normal',
            cell: (row) => (
                <ul className="grid gap-0.5 text-sm">
                    {row.students.map((student) => (
                        <li key={student.nim}>
                            {student.name}{' '}
                            <span className="text-xs text-muted-foreground">
                                ({student.nim})
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                {student.predicate
                                    ? t('activities.graduations.gpaPredicate', {
                                          gpa: student.gpa ?? '–',
                                          predicate: t(
                                              `activities.graduations.predicates.${student.predicate}`,
                                          ),
                                      })
                                    : t('activities.graduations.noPredicate', {
                                          gpa: student.gpa ?? '–',
                                      })}
                            </span>
                        </li>
                    ))}
                </ul>
            ),
        },
        {
            header: t('activities.graduations.columns.status'),
            cell: (row) =>
                row.published_at ? (
                    <Badge>
                        <CheckCircle2 />
                        {t('activities.graduations.published')}
                    </Badge>
                ) : (
                    <Badge variant="outline">
                        {t('activities.graduations.draft')}
                    </Badge>
                ),
        },
        {
            header: t('table.actions'),
            className: 'w-80',
            cell: (row) =>
                row.published_at === null && (
                    <div className="flex flex-nowrap items-center justify-center gap-2">
                        {can('u-graduation-decisions') && (
                            <AddButton
                                className="h-9"
                                onClick={() =>
                                    router.post(
                                        GraduationDecisionController.publish.url(
                                            row.id,
                                        ),
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <Send />
                                {t('activities.graduations.publish')}
                            </AddButton>
                        )}
                        {can('d-graduation-decisions') && (
                            <DeleteButton onClick={() => setDeleting(row)} />
                        )}
                    </div>
                ),
        },
    ];

    return (
        <>
            <Head title={t('activities.graduations.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.graduations.title')}
                    description={t('activities.graduations.description')}
                />

                {!sequenceReady && (
                    <Alert>
                        <AlertDescription>
                            {t('activities.graduations.sequenceMissing')}
                        </AlertDescription>
                    </Alert>
                )}

                <DataTable
                    data={decisions}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'activities.graduations.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.graduations.empty')}
                    actions={
                        can('c-graduation-decisions') && (
                            <AddButton
                                disabled={!sequenceReady}
                                onClick={() => setIsCreating(true)}
                            />
                        )
                    }
                />
            </div>

            <Dialog open={isCreating} onOpenChange={setIsCreating}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {t('activities.graduations.createTitle')}
                        </DialogTitle>
                        <DialogDescription>
                            {t('activities.graduations.createDescription')}
                        </DialogDescription>
                    </DialogHeader>
                    {periods.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {t('activities.graduations.noCandidates')}
                        </p>
                    ) : (
                        <Form
                            {...GraduationDecisionController.store.form()}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setIsCreating(false)}
                            className="grid gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <FormField
                                        id="activity_period_id"
                                        label={t(
                                            'activities.graduations.fields.period',
                                        )}
                                        error={errors.activity_period_id}
                                    >
                                        <Select
                                            name="activity_period_id"
                                            defaultValue={String(periods[0].id)}
                                        >
                                            <SelectTrigger
                                                id="activity_period_id"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {periods.map((period) => (
                                                    <SelectItem
                                                        key={period.id}
                                                        value={String(
                                                            period.id,
                                                        )}
                                                    >
                                                        {t(
                                                            'activities.graduations.fields.periodOption',
                                                            {
                                                                name: period.name,
                                                                count: period.candidates_count,
                                                            },
                                                        )}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </FormField>
                                    <FormField
                                        id="decided_on"
                                        label={t(
                                            'activities.graduations.fields.decidedOn',
                                        )}
                                        error={errors.decided_on}
                                    >
                                        <Input
                                            id="decided_on"
                                            name="decided_on"
                                            type="date"
                                            required
                                            defaultValue={new Date()
                                                .toISOString()
                                                .slice(0, 10)}
                                        />
                                    </FormField>
                                    <FormField
                                        id="notes"
                                        label={t(
                                            'activities.graduations.fields.notes',
                                        )}
                                        error={errors.notes}
                                    >
                                        <Textarea
                                            id="notes"
                                            name="notes"
                                            rows={2}
                                            maxLength={2000}
                                        />
                                    </FormField>
                                    <DialogFooter className="gap-2">
                                        <DialogClose asChild>
                                            <Button
                                                type="button"
                                                variant="outline"
                                            >
                                                {t('common.cancel')}
                                            </Button>
                                        </DialogClose>
                                        <Button disabled={processing}>
                                            {t('common.save')}
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    )}
                </DialogContent>
            </Dialog>

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={deleting?.decree_number ?? ''}
                details={t('activities.graduations.deleteDetails')}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(
                            GraduationDecisionController.destroy.url(
                                deleting.id,
                            ),
                            { preserveScroll: true },
                        );
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

GraduationDecisionsIndex.layout = {
    breadcrumbs: [
        {
            title: 'activities.graduations.title',
            href: GraduationDecisionController.index(),
        },
    ],
};
