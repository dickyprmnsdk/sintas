import { Form, Head, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import StudyProgramController from '@/actions/App/Http/Controllers/Admin/StudyProgramController';
import {
    AddButton,
    DataTable,
    DeleteButton,
    EditButton,
} from '@/components/data-table';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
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
import { useTranslation } from '@/hooks/use-translation';
import type { ListFilters, Paginated } from '@/types';

type StudyProgramRow = {
    id: number;
    code: string;
    name: string;
    level: string;
    students_count: number;
    lecturers_count: number;
    is_in_use: boolean;
};

type Props = {
    studyPrograms: Paginated<StudyProgramRow>;
    filters: ListFilters;
    levels: string[];
};

export default function StudyProgramsIndex({
    studyPrograms,
    filters,
    levels,
}: Props) {
    const { t } = useTranslation();
    /** undefined = dialog closed, null = creating, row = editing. */
    const [editing, setEditing] = useState<StudyProgramRow | null>();
    const [deleting, setDeleting] = useState<StudyProgramRow | null>(null);

    const columns: DataTableColumn<StudyProgramRow>[] = [
        {
            header: t('admin.studyPrograms.columns.code'),
            cell: (row) => <span className="font-mono">{row.code}</span>,
        },
        {
            header: t('admin.studyPrograms.columns.name'),
            cell: (row) => row.name,
        },
        {
            header: t('admin.studyPrograms.columns.level'),
            cell: (row) => <Badge variant="secondary">{row.level}</Badge>,
        },
        {
            header: t('admin.studyPrograms.columns.students'),
            cell: (row) => row.students_count,
        },
        {
            header: t('admin.studyPrograms.columns.lecturers'),
            cell: (row) => row.lecturers_count,
        },
        {
            header: t('table.actions'),
            className: 'w-48',
            cell: (row) => (
                <div className="flex justify-center gap-2">
                    <EditButton onClick={() => setEditing(row)} />
                    <DeleteButton
                        disabled={row.is_in_use}
                        title={
                            row.is_in_use
                                ? t('admin.studyPrograms.inUse')
                                : undefined
                        }
                        onClick={() => setDeleting(row)}
                    />
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('admin.studyPrograms.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('admin.studyPrograms.title')}
                    description={t('admin.studyPrograms.description')}
                />

                <DataTable
                    data={studyPrograms}
                    filters={filters}
                    columns={columns}
                    emptyMessage={t('admin.studyPrograms.empty')}
                    bulkDelete={{
                        itemLabel: t('admin.studyPrograms.itemLabel'),
                        canSelect: (row) => !row.is_in_use,
                        onConfirm: (ids) =>
                            router.delete(
                                StudyProgramController.destroyMany.url(),
                                { data: { ids }, preserveScroll: true },
                            ),
                    }}
                    actions={
                        <AddButton onClick={() => setEditing(null)}>
                            <Plus />
                            {t('common.addNew')}
                        </AddButton>
                    }
                />
            </div>

            <StudyProgramDialog
                studyProgram={editing}
                levels={levels}
                onClose={() => setEditing(undefined)}
            />

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={deleting?.name ?? ''}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(
                            StudyProgramController.destroy.url(deleting.id),
                            { preserveScroll: true },
                        );
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

function StudyProgramDialog({
    studyProgram,
    levels,
    onClose,
}: {
    studyProgram: StudyProgramRow | null | undefined;
    levels: string[];
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const isOpen = studyProgram !== undefined;

    return (
        <Dialog open={isOpen} onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {studyProgram
                            ? t('admin.studyPrograms.editTitle')
                            : t('admin.studyPrograms.createTitle')}
                    </DialogTitle>
                </DialogHeader>

                <Form
                    key={studyProgram?.id ?? 'new'}
                    {...(studyProgram
                        ? StudyProgramController.update.form(studyProgram.id)
                        : StudyProgramController.store.form())}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onClose}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="code">
                                    {t('admin.studyPrograms.code')}
                                </Label>
                                <Input
                                    id="code"
                                    name="code"
                                    required
                                    maxLength={20}
                                    defaultValue={studyProgram?.code}
                                    placeholder={t(
                                        'admin.studyPrograms.codePlaceholder',
                                    )}
                                />
                                <InputError message={errors.code} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">
                                    {t('admin.studyPrograms.name')}
                                </Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    defaultValue={studyProgram?.name}
                                    placeholder={t(
                                        'admin.studyPrograms.namePlaceholder',
                                    )}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="level">
                                    {t('admin.studyPrograms.level')}
                                </Label>
                                <Select
                                    name="level"
                                    defaultValue={studyProgram?.level}
                                    required
                                >
                                    <SelectTrigger id="level" className="w-40">
                                        <SelectValue
                                            placeholder={t(
                                                'admin.studyPrograms.levelPlaceholder',
                                            )}
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {levels.map((level) => (
                                            <SelectItem
                                                key={level}
                                                value={level}
                                            >
                                                {level}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.level} />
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

StudyProgramsIndex.layout = {
    breadcrumbs: [
        {
            title: 'admin.studyPrograms.title',
            href: StudyProgramController.index(),
        },
    ],
};
