import { Form, Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import AcademicPeriodController from '@/actions/App/Http/Controllers/Admin/AcademicPeriodController';
import { AddButton, DataTable, EditButton } from '@/components/data-table';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/hooks/use-can';
import { useTranslation } from '@/hooks/use-translation';
import type { Locale } from '@/lib/i18n';
import type { ListFilters, Paginated } from '@/types';

type AcademicPeriodRow = {
    id: number;
    code: string;
    name: string;
    starts_on: string;
    ends_on: string;
    is_active: boolean;
    is_deletable: boolean;
};

/**
 * Format a "YYYY-MM-DD" date in the campus time zone for the active language.
 */
function formatDate(date: string, locale: Locale): string {
    return new Intl.DateTimeFormat(locale === 'id' ? 'id-ID' : 'en-US', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(`${date}T00:00:00+07:00`));
}

export default function AcademicPeriodsIndex({
    academicPeriods,
    filters,
}: {
    academicPeriods: Paginated<AcademicPeriodRow>;
    filters: ListFilters;
}) {
    const { t, locale } = useTranslation();
    /** undefined = dialog closed, null = creating, row = editing. */
    const [editing, setEditing] = useState<AcademicPeriodRow | null>();
    const { can } = useCan();

    const columns: DataTableColumn<AcademicPeriodRow>[] = [
        {
            header: t('admin.academicPeriods.columns.code'),
            cell: (row) => <span className="font-mono">{row.code}</span>,
        },
        {
            header: t('admin.academicPeriods.columns.name'),
            cell: (row) => row.name,
        },
        {
            header: t('admin.academicPeriods.columns.startsOn'),
            cell: (row) => formatDate(row.starts_on, locale),
        },
        {
            header: t('admin.academicPeriods.columns.endsOn'),
            cell: (row) => formatDate(row.ends_on, locale),
        },
        {
            header: t('admin.academicPeriods.columns.status'),
            cell: (row) =>
                row.is_active ? (
                    <Badge>{t('common.active')}</Badge>
                ) : (
                    <Badge variant="outline">{t('common.inactive')}</Badge>
                ),
        },
        {
            header: t('table.actions'),
            className: 'w-56',
            cell: (row) => (
                <div className="flex justify-center gap-2">
                    {!row.is_active && (
                        <Button
                            variant="outline"
                            className="h-9 px-5 text-xs font-semibold uppercase"
                            asChild
                        >
                            <Link
                                href={AcademicPeriodController.activate(row.id)}
                                as="button"
                                preserveScroll
                            >
                                {t('common.activate')}
                            </Link>
                        </Button>
                    )}
                    <EditButton onClick={() => setEditing(row)} />
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('admin.academicPeriods.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('admin.academicPeriods.title')}
                    description={t('admin.academicPeriods.description')}
                />

                <DataTable
                    data={academicPeriods}
                    filters={filters}
                    columns={columns}
                    emptyMessage={t('admin.academicPeriods.empty')}
                    bulkDelete={
                        can('d-academic-periods')
                            ? {
                                  itemLabel: t(
                                      'admin.academicPeriods.itemLabel',
                                  ),
                                  canSelect: (row) => row.is_deletable,
                                  onConfirm: (ids) =>
                                      router.delete(
                                          AcademicPeriodController.destroyMany.url(),
                                          {
                                              data: { ids },
                                              preserveScroll: true,
                                          },
                                      ),
                              }
                            : undefined
                    }
                    actions={
                        <AddButton onClick={() => setEditing(null)}>
                            <Plus />
                            {t('common.addNew')}
                        </AddButton>
                    }
                />
            </div>

            <AcademicPeriodDialog
                academicPeriod={editing}
                onClose={() => setEditing(undefined)}
            />
        </>
    );
}

function AcademicPeriodDialog({
    academicPeriod,
    onClose,
}: {
    academicPeriod: AcademicPeriodRow | null | undefined;
    onClose: () => void;
}) {
    const { t } = useTranslation();

    return (
        <Dialog
            open={academicPeriod !== undefined}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {academicPeriod
                            ? t('admin.academicPeriods.editTitle')
                            : t('admin.academicPeriods.createTitle')}
                    </DialogTitle>
                </DialogHeader>

                <Form
                    key={academicPeriod?.id ?? 'new'}
                    {...(academicPeriod
                        ? AcademicPeriodController.update.form(
                              academicPeriod.id,
                          )
                        : AcademicPeriodController.store.form())}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onClose}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="code">
                                    {t('admin.academicPeriods.code')}
                                </Label>
                                <Input
                                    id="code"
                                    name="code"
                                    required
                                    maxLength={20}
                                    defaultValue={academicPeriod?.code}
                                    placeholder={t(
                                        'admin.academicPeriods.codePlaceholder',
                                    )}
                                />
                                <InputError message={errors.code} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">
                                    {t('admin.academicPeriods.name')}
                                </Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    defaultValue={academicPeriod?.name}
                                    placeholder={t(
                                        'admin.academicPeriods.namePlaceholder',
                                    )}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="starts_on">
                                        {t('admin.academicPeriods.startsOn')}
                                    </Label>
                                    <Input
                                        id="starts_on"
                                        name="starts_on"
                                        type="date"
                                        required
                                        defaultValue={academicPeriod?.starts_on}
                                    />
                                    <InputError message={errors.starts_on} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="ends_on">
                                        {t('admin.academicPeriods.endsOn')}
                                    </Label>
                                    <Input
                                        id="ends_on"
                                        name="ends_on"
                                        type="date"
                                        required
                                        defaultValue={academicPeriod?.ends_on}
                                    />
                                    <InputError message={errors.ends_on} />
                                </div>
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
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
            </DialogContent>
        </Dialog>
    );
}

AcademicPeriodsIndex.layout = {
    breadcrumbs: [
        {
            title: 'admin.academicPeriods.title',
            href: AcademicPeriodController.index(),
        },
    ],
};
