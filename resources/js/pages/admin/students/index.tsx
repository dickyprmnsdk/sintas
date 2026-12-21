import { Head } from '@inertiajs/react';
import StudentController from '@/actions/App/Http/Controllers/Admin/StudentController';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ListFilters, Paginated } from '@/types';

type StudentRow = {
    id: number;
    nim: string;
    name: string;
    study_program: string;
    entry_year: number | null;
    has_account: boolean;
    is_synced: boolean;
    snapshot: {
        gpa: string | null;
        credits_earned: number | null;
        academic_status: string | null;
        financial_status: 'cleared' | 'outstanding' | null;
        synced_at: string;
    } | null;
};

const financialStyles = {
    cleared:
        'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200',
    outstanding:
        'border-transparent bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-200',
    unknown: '',
};

export default function StudentsIndex({
    students,
    filters,
}: {
    students: Paginated<StudentRow>;
    filters: ListFilters;
}) {
    const { t, locale } = useTranslation();

    const columns: DataTableColumn<StudentRow>[] = [
        {
            header: t('admin.students.columns.nim'),
            cell: (row) => <span className="font-mono">{row.nim}</span>,
        },
        {
            header: t('admin.students.columns.name'),

            cell: (row) => (
                <div className="flex flex-wrap items-center justify-center gap-2">
                    <span className="font-medium">{row.name}</span>
                    {row.snapshot?.academic_status === 'cuti' && (
                        <Badge variant="outline">
                            {t('admin.students.onLeave')}
                        </Badge>
                    )}
                </div>
            ),
        },
        {
            header: t('admin.students.columns.studyProgram'),
            cell: (row) => row.study_program,
        },
        {
            header: t('admin.students.columns.entryYear'),
            cell: (row) => row.entry_year ?? '–',
        },
        {
            header: t('admin.students.columns.gpa'),
            cell: (row) =>
                row.snapshot?.gpa ?? (
                    <span className="text-xs text-muted-foreground">
                        {t('admin.students.noAcademicData')}
                    </span>
                ),
        },
        {
            header: t('admin.students.columns.credits'),
            cell: (row) => row.snapshot?.credits_earned ?? '–',
        },
        {
            header: t('admin.students.columns.financial'),
            cell: (row) => {
                if (row.snapshot === null) {
                    return '–';
                }

                const status = row.snapshot.financial_status ?? 'unknown';

                return (
                    <div className="flex flex-col items-center gap-1">
                        <Badge
                            variant={
                                status === 'unknown' ? 'outline' : 'default'
                            }
                            className={cn(financialStyles[status])}
                        >
                            {t(`admin.students.financial.${status}`)}
                        </Badge>
                        <span className="text-[11px] text-muted-foreground">
                            {t('admin.students.syncedAt', {
                                date: formatDate(
                                    row.snapshot.synced_at,
                                    locale,
                                ),
                            })}
                        </span>
                    </div>
                );
            },
        },
        {
            header: t('admin.students.columns.account'),
            cell: (row) =>
                row.has_account ? (
                    <Badge variant="secondary">
                        {t('admin.students.hasAccount')}
                    </Badge>
                ) : (
                    <Badge variant="outline">
                        {t('admin.students.noAccount')}
                    </Badge>
                ),
        },
    ];

    return (
        <>
            <Head title={t('admin.students.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('admin.students.title')}
                    description={t('admin.students.description')}
                />

                <DataTable
                    data={students}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('admin.students.searchPlaceholder')}
                    emptyMessage={t('admin.students.empty')}
                />
            </div>
        </>
    );
}

StudentsIndex.layout = {
    breadcrumbs: [
        { title: 'admin.students.title', href: StudentController.index() },
    ],
};
