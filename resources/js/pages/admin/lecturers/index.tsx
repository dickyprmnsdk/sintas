import { Form, Head, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import LecturerController from '@/actions/App/Http/Controllers/Admin/LecturerController';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useCan } from '@/hooks/use-can';
import { useTranslation } from '@/hooks/use-translation';
import type { ListFilters, Paginated } from '@/types';

type LecturerRow = {
    id: number;
    name: string;
    nip: string | null;
    nidn: string | null;
    study_program_id: number | null;
    study_program: string | null;
    has_account: boolean;
    is_deletable: boolean;
    is_synced: boolean;
};

type StudyProgramOption = { id: number; name: string };

/** Radix Select cannot hold an empty value, so "no program" uses a sentinel. */
const NO_STUDY_PROGRAM = 'none';

export default function LecturersIndex({
    lecturers,
    filters,
    studyPrograms,
}: {
    lecturers: Paginated<LecturerRow>;
    filters: ListFilters;
    studyPrograms: StudyProgramOption[];
}) {
    const { t } = useTranslation();
    /** undefined = dialog closed, null = creating, row = editing. */
    const [editing, setEditing] = useState<LecturerRow | null>();
    const { can } = useCan();

    const columns: DataTableColumn<LecturerRow>[] = [
        {
            header: t('admin.lecturers.columns.name'),

            cell: (row) => <span className="font-medium">{row.name}</span>,
        },
        {
            header: t('admin.lecturers.columns.nip'),
            cell: (row) => <span className="font-mono">{row.nip ?? '–'}</span>,
        },
        {
            header: t('admin.lecturers.columns.nidn'),
            cell: (row) => <span className="font-mono">{row.nidn ?? '–'}</span>,
        },
        {
            header: t('admin.lecturers.columns.studyProgram'),
            cell: (row) => row.study_program ?? '–',
        },
        {
            header: t('admin.lecturers.columns.source'),
            cell: (row) =>
                row.is_synced ? (
                    <Badge variant="secondary">
                        {t('admin.lecturers.sourceSevima')}
                    </Badge>
                ) : (
                    <Badge variant="outline">
                        {t('admin.lecturers.sourceManual')}
                    </Badge>
                ),
        },
        {
            header: t('admin.lecturers.columns.account'),
            cell: (row) =>
                row.has_account
                    ? t('admin.lecturers.hasAccount')
                    : t('admin.lecturers.noAccount'),
        },
        {
            header: t('table.actions'),
            className: 'w-32',
            cell: (row) => (
                <EditButton
                    disabled={row.is_synced}
                    title={
                        row.is_synced
                            ? t('admin.lecturers.syncedReadOnly')
                            : undefined
                    }
                    onClick={() => setEditing(row)}
                />
            ),
        },
    ];

    return (
        <>
            <Head title={t('admin.lecturers.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('admin.lecturers.title')}
                    description={t('admin.lecturers.description')}
                />

                <DataTable
                    data={lecturers}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('admin.lecturers.searchPlaceholder')}
                    emptyMessage={t('admin.lecturers.empty')}
                    bulkDelete={
                        can('d-lecturers')
                            ? {
                                  itemLabel: t('admin.lecturers.itemLabel'),
                                  canSelect: (row) => row.is_deletable,
                                  onConfirm: (ids) =>
                                      router.delete(
                                          LecturerController.destroyMany.url(),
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

            <LecturerDialog
                lecturer={editing}
                studyPrograms={studyPrograms}
                onClose={() => setEditing(undefined)}
            />
        </>
    );
}

function LecturerDialog({
    lecturer,
    studyPrograms,
    onClose,
}: {
    lecturer: LecturerRow | null | undefined;
    studyPrograms: StudyProgramOption[];
    onClose: () => void;
}) {
    const { t } = useTranslation();

    return (
        <Dialog
            open={lecturer !== undefined}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {lecturer
                            ? t('admin.lecturers.editTitle')
                            : t('admin.lecturers.createTitle')}
                    </DialogTitle>
                </DialogHeader>

                <Form
                    key={lecturer?.id ?? 'new'}
                    {...(lecturer
                        ? LecturerController.update.form(lecturer.id)
                        : LecturerController.store.form())}
                    transform={(data) => ({
                        ...data,
                        study_program_id:
                            data.study_program_id === NO_STUDY_PROGRAM
                                ? null
                                : data.study_program_id,
                    })}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onClose}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">
                                    {t('admin.lecturers.name')}
                                </Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    defaultValue={lecturer?.name}
                                    placeholder={t(
                                        'admin.lecturers.namePlaceholder',
                                    )}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="nip">
                                        {t('admin.lecturers.nip')}
                                    </Label>
                                    <Input
                                        id="nip"
                                        name="nip"
                                        inputMode="numeric"
                                        defaultValue={lecturer?.nip ?? ''}
                                    />
                                    <InputError message={errors.nip} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="nidn">
                                        {t('admin.lecturers.nidn')}
                                    </Label>
                                    <Input
                                        id="nidn"
                                        name="nidn"
                                        inputMode="numeric"
                                        defaultValue={lecturer?.nidn ?? ''}
                                    />
                                    <InputError message={errors.nidn} />
                                </div>
                            </div>
                            <p className="-mt-3 text-xs text-muted-foreground">
                                {t('admin.lecturers.identifierHint')}
                            </p>

                            <div className="grid gap-2">
                                <Label htmlFor="study_program_id">
                                    {t('admin.lecturers.studyProgram')}
                                </Label>
                                <Select
                                    name="study_program_id"
                                    defaultValue={
                                        lecturer?.study_program_id
                                            ? String(lecturer.study_program_id)
                                            : NO_STUDY_PROGRAM
                                    }
                                >
                                    <SelectTrigger id="study_program_id">
                                        <SelectValue
                                            placeholder={t(
                                                'admin.lecturers.studyProgramPlaceholder',
                                            )}
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={NO_STUDY_PROGRAM}>
                                            –
                                        </SelectItem>
                                        {studyPrograms.map((studyProgram) => (
                                            <SelectItem
                                                key={studyProgram.id}
                                                value={String(studyProgram.id)}
                                            >
                                                {studyProgram.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.study_program_id} />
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

LecturersIndex.layout = {
    breadcrumbs: [
        { title: 'admin.lecturers.title', href: LecturerController.index() },
    ],
};
