import { Head, router } from '@inertiajs/react';
import { Copy, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import RubricController from '@/actions/App/Http/Controllers/Prodi/RubricController';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
import {
    AddButton,
    DataTable,
    DeleteButton,
    EditButton,
} from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { FormField } from '@/components/form-field';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { cn } from '@/lib/utils';
import type { ListFilters, Paginated } from '@/types';

type ActivityType = 'proposal_seminar' | 'final_defense';

type RubricRow = {
    id: number;
    type: ActivityType;
    study_program_id: number | null;
    study_program: string | null;
    version: number;
    passing_score: number;
    notes: string | null;
    is_used: boolean;
    components: { name: string; weight: number }[];
};

type Draft = {
    type: ActivityType;
    study_program_id: string;
    passing_score: string;
    notes: string;
    components: { name: string; weight: string }[];
};

const ALL_PROGRAMS = 'all';

export default function RubricsIndex({
    rubrics,
    filters,
    canWriteGeneral,
    studyPrograms,
    types,
}: {
    rubrics: Paginated<RubricRow>;
    filters: ListFilters;
    canWriteGeneral: boolean;
    studyPrograms: { id: number; name: string }[];
    types: ActivityType[];
}) {
    const { t } = useTranslation();
    const { can } = useCan();
    const [draft, setDraft] = useState<Draft | null>(null);
    const [deleting, setDeleting] = useState<RubricRow | null>(null);

    const emptyDraft = (): Draft => ({
        type: types[0],
        study_program_id: canWriteGeneral
            ? ALL_PROGRAMS
            : String(studyPrograms[0]?.id ?? ''),
        passing_score: '70',
        notes: '',
        components: [{ name: '', weight: '100' }],
    });

    const fromRubric = (rubric: RubricRow): Draft => ({
        type: rubric.type,
        study_program_id:
            rubric.study_program_id === null
                ? canWriteGeneral
                    ? ALL_PROGRAMS
                    : String(studyPrograms[0]?.id ?? '')
                : String(rubric.study_program_id),
        passing_score: String(rubric.passing_score),
        notes: rubric.notes ?? '',
        components: rubric.components.map((component) => ({
            name: component.name,
            weight: String(component.weight),
        })),
    });

    const columns: DataTableColumn<RubricRow>[] = [
        {
            header: t('activities.rubrics.columns.rubric'),
            cell: (row) => (
                <>
                    <div className="font-medium">
                        {t(`activities.types.${row.type}`)}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {t('activities.rubrics.version', {
                            version: row.version,
                        })}
                    </div>
                    {row.is_used && (
                        <Badge variant="outline">
                            {t('activities.rubrics.used')}
                        </Badge>
                    )}
                </>
            ),
        },
        {
            header: t('activities.rubrics.columns.scope'),
            cell: (row) =>
                row.study_program ?? t('activities.rubrics.allPrograms'),
        },
        {
            header: t('activities.rubrics.columns.components'),
            className: 'whitespace-normal',
            cell: (row) => (
                <ul className="grid gap-0.5 text-sm">
                    {row.components.map((component) => (
                        <li key={component.name}>
                            {component.name} ({component.weight}%)
                        </li>
                    ))}
                </ul>
            ),
        },
        {
            header: t('activities.rubrics.columns.passing'),
            cell: (row) => (
                <span className="font-semibold">{row.passing_score}</span>
            ),
        },
        {
            header: t('table.actions'),
            className: 'w-64',
            cell: (row) => (
                <div className="flex flex-wrap justify-center gap-2">
                    {can('c-rubrics') && (
                        <EditButton onClick={() => setDraft(fromRubric(row))}>
                            <Copy />
                            {t('activities.rubrics.useAsBase')}
                        </EditButton>
                    )}
                    {can('d-rubrics') && (
                        <DeleteButton
                            disabled={row.is_used}
                            onClick={() => setDeleting(row)}
                        />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('activities.rubrics.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.rubrics.title')}
                    description={t('activities.rubrics.description')}
                />

                <DataTable
                    data={rubrics}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'activities.rubrics.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.rubrics.empty')}
                    actions={
                        can('c-rubrics') && (
                            <AddButton onClick={() => setDraft(emptyDraft())} />
                        )
                    }
                />
            </div>

            <Dialog
                open={draft !== null}
                onOpenChange={(open) => !open && setDraft(null)}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    {draft && (
                        <RubricForm
                            initial={draft}
                            types={types}
                            studyPrograms={studyPrograms}
                            canWriteGeneral={canWriteGeneral}
                            onSuccess={() => setDraft(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={
                    deleting
                        ? `${t(`activities.types.${deleting.type}`)} ${t('activities.rubrics.version', { version: deleting.version })}`
                        : ''
                }
                onConfirm={() => {
                    if (deleting) {
                        router.delete(
                            RubricController.destroy.url(deleting.id),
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

function RubricForm({
    initial,
    types,
    studyPrograms,
    canWriteGeneral,
    onSuccess,
}: {
    initial: Draft;
    types: ActivityType[];
    studyPrograms: { id: number; name: string }[];
    canWriteGeneral: boolean;
    onSuccess: () => void;
}) {
    const { t } = useTranslation();
    const [draft, setDraft] = useState<Draft>(initial);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const total = draft.components.reduce(
        (sum, component) => sum + (Number(component.weight) || 0),
        0,
    );

    function updateComponent(
        index: number,
        changes: Partial<Draft['components'][number]>,
    ): void {
        setDraft((current) => ({
            ...current,
            components: current.components.map((component, position) =>
                position === index ? { ...component, ...changes } : component,
            ),
        }));
    }

    function submit(event: React.FormEvent): void {
        event.preventDefault();
        router.post(
            RubricController.store.url(),
            {
                ...draft,
                study_program_id:
                    draft.study_program_id === ALL_PROGRAMS
                        ? ''
                        : draft.study_program_id,
            },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (bag) => setErrors(bag),
                onSuccess,
            },
        );
    }

    return (
        <>
            <DialogHeader>
                <DialogTitle>{t('activities.rubrics.createTitle')}</DialogTitle>
                <DialogDescription>
                    {t('activities.rubrics.createDescription')}
                </DialogDescription>
            </DialogHeader>

            <form onSubmit={submit} className="grid gap-4">
                <div className="grid gap-4 sm:grid-cols-3">
                    <FormField
                        id="type"
                        label={t('activities.rubrics.fields.type')}
                        error={errors.type}
                    >
                        <Select
                            value={draft.type}
                            onValueChange={(value) =>
                                setDraft({
                                    ...draft,
                                    type: value as ActivityType,
                                })
                            }
                        >
                            <SelectTrigger id="type" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {types.map((type) => (
                                    <SelectItem key={type} value={type}>
                                        {t(`activities.types.${type}`)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField
                        id="study_program_id"
                        label={t('activities.rubrics.fields.program')}
                        error={errors.study_program_id}
                    >
                        <Select
                            value={draft.study_program_id}
                            onValueChange={(value) =>
                                setDraft({ ...draft, study_program_id: value })
                            }
                        >
                            <SelectTrigger
                                id="study_program_id"
                                className="w-full"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {canWriteGeneral && (
                                    <SelectItem value={ALL_PROGRAMS}>
                                        {t(
                                            'activities.rubrics.fields.allPrograms',
                                        )}
                                    </SelectItem>
                                )}
                                {studyPrograms.map((program) => (
                                    <SelectItem
                                        key={program.id}
                                        value={String(program.id)}
                                    >
                                        {program.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField
                        id="passing_score"
                        label={t('activities.rubrics.fields.passingScore')}
                        error={errors.passing_score}
                    >
                        <Input
                            id="passing_score"
                            type="number"
                            min={0}
                            max={100}
                            step="0.01"
                            required
                            value={draft.passing_score}
                            onChange={(event) =>
                                setDraft({
                                    ...draft,
                                    passing_score: event.target.value,
                                })
                            }
                        />
                    </FormField>
                </div>

                <div className="grid gap-2">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-sm font-semibold">
                            {t('activities.rubrics.fields.components')}
                        </span>
                        <span
                            className={cn(
                                'text-sm font-medium',
                                Math.abs(total - 100) < 0.001
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : 'text-red-600 dark:text-red-400',
                            )}
                        >
                            {t('activities.rubrics.fields.totalWeight', {
                                total: Math.round(total * 100) / 100,
                            })}
                        </span>
                    </div>
                    {draft.components.map((component, index) => (
                        <div
                            key={index}
                            className="grid grid-cols-[1fr_6rem_auto] items-start gap-2"
                        >
                            <div className="grid gap-1">
                                <Input
                                    aria-label={t(
                                        'activities.rubrics.fields.componentName',
                                    )}
                                    value={component.name}
                                    required
                                    maxLength={150}
                                    placeholder={t(
                                        'activities.rubrics.fields.componentNamePlaceholder',
                                    )}
                                    onChange={(event) =>
                                        updateComponent(index, {
                                            name: event.target.value,
                                        })
                                    }
                                />
                                <InputError
                                    message={errors[`components.${index}.name`]}
                                />
                            </div>
                            <Input
                                aria-label={t(
                                    'activities.rubrics.fields.weight',
                                )}
                                type="number"
                                min={0.01}
                                max={100}
                                step="0.01"
                                required
                                value={component.weight}
                                onChange={(event) =>
                                    updateComponent(index, {
                                        weight: event.target.value,
                                    })
                                }
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                disabled={draft.components.length === 1}
                                onClick={() =>
                                    setDraft({
                                        ...draft,
                                        components: draft.components.filter(
                                            (_, position) => position !== index,
                                        ),
                                    })
                                }
                            >
                                <Trash2 className="text-destructive" />
                            </Button>
                        </div>
                    ))}
                    <InputError message={errors.components} />
                    <Button
                        type="button"
                        variant="outline"
                        className="justify-self-start"
                        onClick={() =>
                            setDraft({
                                ...draft,
                                components: [
                                    ...draft.components,
                                    { name: '', weight: '' },
                                ],
                            })
                        }
                    >
                        <Plus />
                        {t('activities.rubrics.fields.addComponent')}
                    </Button>
                </div>

                <FormField
                    id="notes"
                    label={t('activities.rubrics.fields.notes')}
                    error={errors.notes}
                >
                    <Textarea
                        id="notes"
                        rows={2}
                        maxLength={2000}
                        value={draft.notes}
                        onChange={(event) =>
                            setDraft({ ...draft, notes: event.target.value })
                        }
                    />
                </FormField>

                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button type="button" variant="outline">
                            {t('common.cancel')}
                        </Button>
                    </DialogClose>
                    <Button disabled={processing}>{t('common.save')}</Button>
                </DialogFooter>
            </form>
        </>
    );
}

RubricsIndex.layout = {
    breadcrumbs: [
        { title: 'activities.rubrics.title', href: RubricController.index() },
    ],
};
