import { router, usePage } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Trash2,
} from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import { useState } from 'react';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { ListFilters, Paginated } from '@/types';

const PER_PAGE_OPTIONS = [10, 25, 50, 100];

export type DataTableColumn<T> = {
    header: string;
    cell: (row: T) => ReactNode;
    className?: string;
};

/**
 * A dropdown filter shown right of the search box, e.g. a status. Its value
 * travels in the query string as `name`.
 */
export type DataTableFilter = {
    name: string;
    value: string;
    /** Already-translated label for screen readers. */
    label: string;
    options: { value: string; label: string }[];
};

export type DataTableBulkDelete<T> = {
    /** Rows that cannot be deleted get a disabled checkbox. */
    canSelect?: (row: T) => boolean;
    /** Translated noun shown in the confirmation, e.g. "program studi". */
    itemLabel: string;
    onConfirm: (ids: number[]) => void;
};

type DataTableProps<T extends { id: number }> = {
    data: Paginated<T>;
    filters: ListFilters;
    columns: DataTableColumn<T>[];
    actions?: ReactNode;
    bulkDelete?: DataTableBulkDelete<T>;
    /** Already-translated placeholder; defaults to the generic search hint. */
    searchPlaceholder?: string;
    /** Already-translated empty-state text. */
    emptyMessage?: string;
    /** Extra query values kept when searching or paging. */
    extraQuery?: Record<string, string>;
    /** Dropdown between the search box and the actions (e.g. "Tambah Baru"). */
    filter?: DataTableFilter;
};

/**
 * Server-paginated table: page-size selector, Enter-to-search box,
 * optional row selection with bulk delete, numbered rows, and pagination.
 */
export function DataTable<T extends { id: number }>({
    data,
    filters,
    columns,
    actions,
    bulkDelete,
    searchPlaceholder,
    emptyMessage,
    extraQuery = {},
    filter,
}: DataTableProps<T>) {
    const { url } = usePage();
    const { t } = useTranslation();
    const path = url.split('?')[0];
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [isConfirmingBulkDelete, setIsConfirmingBulkDelete] = useState(false);

    const selectableIds = bulkDelete
        ? data.data
              .filter((row) => bulkDelete.canSelect?.(row) ?? true)
              .map((row) => row.id)
        : [];
    /** Only rows still visible on this page count as selected. */
    const visibleSelectedIds = selectedIds.filter((id) =>
        selectableIds.includes(id),
    );
    const allSelected =
        selectableIds.length > 0 &&
        visibleSelectedIds.length === selectableIds.length;
    /** Header checkbox: ✓ when every row is ticked, – when only some are. */
    const headerState: boolean | 'indeterminate' = allSelected
        ? true
        : visibleSelectedIds.length > 0
          ? 'indeterminate'
          : false;
    /** Checkbox, number, then the page's columns. */
    const columnCount = columns.length + 2;

    function visit(
        query: Partial<ListFilters & { page: number }> & {
            extra?: Record<string, string>;
        },
    ): void {
        const next = {
            search: filters.search,
            per_page: filters.per_page,
            page: data.current_page,
            ...query,
        };

        setSelectedIds([]);
        router.get(
            path,
            {
                ...extraQuery,
                ...(filter ? { [filter.name]: filter.value } : {}),
                ...query.extra,
                ...(next.search ? { search: next.search } : {}),
                ...(next.per_page !== PER_PAGE_OPTIONS[0]
                    ? { per_page: next.per_page }
                    : {}),
                ...(next.page > 1 ? { page: next.page } : {}),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function toggleRow(id: number, checked: boolean): void {
        setSelectedIds((current) =>
            checked
                ? [...current, id]
                : current.filter((selectedId) => selectedId !== id),
        );
    }

    return (
        <div className="rounded-xl border bg-card p-4 shadow-xs sm:p-6">
            <div className="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                    <span>{t('table.show')}</span>
                    <Select
                        value={String(filters.per_page)}
                        onValueChange={(value) =>
                            visit({ per_page: Number(value), page: 1 })
                        }
                    >
                        <SelectTrigger
                            className="w-20"
                            aria-label={t('table.rowsPerPage')}
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {PER_PAGE_OPTIONS.map((option) => (
                                <SelectItem key={option} value={String(option)}>
                                    {option}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <span>{t('table.rows')}</span>
                </div>

                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
                    {bulkDelete && visibleSelectedIds.length > 0 && (
                        <Button
                            variant="destructive"
                            className="h-10 px-5"
                            onClick={() => setIsConfirmingBulkDelete(true)}
                        >
                            <Trash2 />
                            {t('table.deleteSelectedCount', {
                                count: visibleSelectedIds.length,
                            })}
                        </Button>
                    )}
                    <form
                        role="search"
                        onSubmit={(event) => {
                            event.preventDefault();
                            visit({ search: search.trim(), page: 1 });
                        }}
                    >
                        <Input
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={
                                searchPlaceholder ??
                                t('table.searchPlaceholder')
                            }
                            aria-label={t('table.search')}
                            className="h-10 sm:w-72"
                        />
                    </form>
                    {actions}
                    {filter && (
                        <Select
                            value={filter.value}
                            onValueChange={(value) =>
                                visit({
                                    page: 1,
                                    extra: { [filter.name]: value },
                                })
                            }
                        >
                            <SelectTrigger
                                aria-label={filter.label}
                                className="h-10 w-full sm:w-52"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {filter.options.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                </div>
            </div>

            <div className="overflow-hidden rounded-lg border">
                <Table>
                    <TableHeader className="bg-muted">
                        <TableRow className="hover:bg-transparent">
                            <TableHead className="w-12 pl-4">
                                <Checkbox
                                    aria-label={t('table.selectAll')}
                                    checked={headerState}
                                    disabled={selectableIds.length === 0}
                                    onCheckedChange={(checked) =>
                                        setSelectedIds(
                                            checked === true
                                                ? selectableIds
                                                : [],
                                        )
                                    }
                                />
                            </TableHead>
                            <TableHead className="h-12 w-16 text-center text-sm font-semibold tracking-wide uppercase">
                                {t('table.number')}
                            </TableHead>
                            {columns.map((column) => (
                                <TableHead
                                    key={column.header}
                                    className={cn(
                                        'h-12 text-center text-sm font-semibold tracking-wide uppercase',
                                        column.className,
                                    )}
                                >
                                    {column.header}
                                </TableHead>
                            ))}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {data.data.length === 0 && (
                            <TableRow className="hover:bg-transparent">
                                <TableCell
                                    colSpan={columnCount}
                                    className="py-10 text-center text-muted-foreground"
                                >
                                    {filters.search
                                        ? t('table.noMatch', {
                                              search: filters.search,
                                          })
                                        : (emptyMessage ?? t('table.empty'))}
                                </TableCell>
                            </TableRow>
                        )}
                        {data.data.map((row, index) => (
                            <TableRow
                                key={row.id}
                                data-state={
                                    visibleSelectedIds.includes(row.id)
                                        ? 'selected'
                                        : undefined
                                }
                            >
                                <TableCell className="pl-4">
                                    <Checkbox
                                        aria-label={t('table.selectRow', {
                                            number: (data.from ?? 1) + index,
                                        })}
                                        checked={visibleSelectedIds.includes(
                                            row.id,
                                        )}
                                        disabled={
                                            !selectableIds.includes(row.id)
                                        }
                                        onCheckedChange={(checked) =>
                                            toggleRow(row.id, checked === true)
                                        }
                                    />
                                </TableCell>
                                <TableCell className="py-3.5 text-center font-medium">
                                    {(data.from ?? 1) + index}
                                </TableCell>
                                {columns.map((column) => (
                                    <TableCell
                                        key={column.header}
                                        className={cn(
                                            'py-3.5 text-center',
                                            column.className,
                                        )}
                                    >
                                        {column.cell(row)}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                <div className="flex flex-col gap-3 border-t px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-muted-foreground">
                        {data.total === 0
                            ? t('table.zero')
                            : t('table.summary', {
                                  from: data.from ?? 0,
                                  to: data.to ?? 0,
                                  total: data.total,
                              })}
                    </p>

                    <Pagination
                        currentPage={data.current_page}
                        lastPage={Math.max(data.last_page, 1)}
                        onPageChange={(page) => visit({ page })}
                    />
                </div>
            </div>

            {bulkDelete && (
                <ConfirmDeleteDialog
                    open={isConfirmingBulkDelete}
                    onOpenChange={setIsConfirmingBulkDelete}
                    count={visibleSelectedIds.length}
                    itemLabel={bulkDelete.itemLabel}
                    onConfirm={() => {
                        bulkDelete.onConfirm(visibleSelectedIds);
                        setSelectedIds([]);
                        setIsConfirmingBulkDelete(false);
                    }}
                />
            )}
        </div>
    );
}

/**
 * Page numbers to show: the first, last, and neighbours of the current page,
 * with null marking a gap.
 */
function pageWindow(currentPage: number, lastPage: number): (number | null)[] {
    const pages = new Set([
        1,
        lastPage,
        currentPage - 1,
        currentPage,
        currentPage + 1,
    ]);
    const sorted = [...pages]
        .filter((page) => page >= 1 && page <= lastPage)
        .sort((a, b) => a - b);

    return sorted.flatMap((page, index) =>
        index > 0 && page - sorted[index - 1] > 1 ? [null, page] : [page],
    );
}

function Pagination({
    currentPage,
    lastPage,
    onPageChange,
}: {
    currentPage: number;
    lastPage: number;
    onPageChange: (page: number) => void;
}) {
    const { t } = useTranslation();
    const isFirst = currentPage <= 1;
    const isLast = currentPage >= lastPage;

    return (
        <nav
            aria-label={t('table.pagination')}
            className="flex flex-wrap items-center gap-1 font-medium"
        >
            <Button
                variant="ghost"
                size="sm"
                disabled={isFirst}
                onClick={() => onPageChange(1)}
            >
                <ChevronsLeft />
                <span className="hidden sm:inline">{t('table.first')}</span>
            </Button>
            <Button
                variant="ghost"
                size="sm"
                disabled={isFirst}
                onClick={() => onPageChange(currentPage - 1)}
            >
                <ChevronLeft />
                <span className="hidden sm:inline">{t('table.previous')}</span>
            </Button>

            {pageWindow(currentPage, lastPage).map((page, index) =>
                page === null ? (
                    <span
                        key={`gap-${index}`}
                        className="px-2 text-muted-foreground"
                    >
                        …
                    </span>
                ) : (
                    <Button
                        key={page}
                        variant={page === currentPage ? 'outline' : 'ghost'}
                        size="sm"
                        className="min-w-9"
                        aria-current={page === currentPage ? 'page' : undefined}
                        onClick={() => onPageChange(page)}
                    >
                        {page}
                    </Button>
                ),
            )}

            <Button
                variant="ghost"
                size="sm"
                disabled={isLast}
                onClick={() => onPageChange(currentPage + 1)}
            >
                <span className="hidden sm:inline">{t('table.next')}</span>
                <ChevronRight />
            </Button>
            <Button
                variant="ghost"
                size="sm"
                disabled={isLast}
                onClick={() => onPageChange(lastPage)}
            >
                <span className="hidden sm:inline">{t('table.last')}</span>
                <ChevronsRight />
            </Button>
        </nav>
    );
}

/**
 * White, outlined "Tambah Baru" style button used in table toolbars.
 */
export function AddButton({
    className,
    ...props
}: ComponentProps<typeof Button>) {
    const { t } = useTranslation();

    return (
        <Button
            variant="outline"
            className={cn('h-10 px-5 font-semibold', className)}
            {...props}
        >
            {props.children ?? t('common.addNew')}
        </Button>
    );
}

/**
 * Yellow "Ubah" row action.
 */
export function EditButton({
    className,
    ...props
}: ComponentProps<typeof Button>) {
    const { t } = useTranslation();

    return (
        <Button
            className={cn(
                'h-9 bg-amber-500 px-5 text-xs font-semibold text-white uppercase hover:bg-amber-600',
                className,
            )}
            {...props}
        >
            {props.children ?? t('common.edit')}
        </Button>
    );
}

/**
 * Red "Hapus" row action.
 */
export function DeleteButton({
    className,
    ...props
}: ComponentProps<typeof Button>) {
    const { t } = useTranslation();

    return (
        <Button
            variant="destructive"
            className={cn(
                'h-9 px-5 text-xs font-semibold uppercase',
                className,
            )}
            {...props}
        >
            {props.children ?? t('common.delete')}
        </Button>
    );
}
