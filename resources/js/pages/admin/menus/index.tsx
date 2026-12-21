import { Form, Head, router } from '@inertiajs/react';
import { CornerDownRight } from 'lucide-react';
import { useState } from 'react';
import MenuController from '@/actions/App/Http/Controllers/Admin/MenuController';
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
    DialogDescription,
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
import { menuIcon } from '@/lib/menu-icons';
import type { ListFilters, Paginated } from '@/types';

type MenuRow = {
    id: number;
    title: string;
    title_en: string;
    url: string | null;
    tag: string;
    icon: string | null;
    permission: string;
    parent_id: number | null;
    parent: string | null;
    is_enabled: boolean;
    sort_order: number;
};

type ParentOption = { id: number; title: string };

const NO_PARENT = 'none';

export default function MenusIndex({
    menus,
    filters,
    parents,
    icons,
}: {
    menus: Paginated<MenuRow>;
    filters: ListFilters;
    parents: ParentOption[];
    icons: string[];
}) {
    const { t, locale } = useTranslation();
    const { can } = useCan();
    const [editing, setEditing] = useState<MenuRow | null | undefined>(
        undefined,
    );
    const [deleting, setDeleting] = useState<MenuRow | null>(null);
    const titleOf = (menu: MenuRow): string =>
        locale === 'en' ? menu.title_en : menu.title;

    const columns: DataTableColumn<MenuRow>[] = [
        {
            header: t('access.menus.columns.name'),

            cell: (menu) => (
                <div className="flex items-center justify-center gap-2">
                    {menu.parent_id !== null && (
                        <CornerDownRight className="size-4 shrink-0 text-muted-foreground" />
                    )}
                    <div>
                        <div className="font-medium">{titleOf(menu)}</div>
                        {menu.parent && (
                            <div className="text-xs text-muted-foreground">
                                {menu.parent}
                            </div>
                        )}
                    </div>
                </div>
            ),
        },
        {
            header: t('access.menus.columns.tag'),
            cell: (menu) => (
                <span className="font-mono text-sm">{menu.tag}</span>
            ),
        },
        {
            header: t('access.menus.columns.permission'),
            cell: (menu) => (
                <span className="font-mono text-sm">{menu.permission}</span>
            ),
        },
        {
            header: t('access.menus.columns.icon'),
            cell: (menu) => {
                const Icon = menuIcon(menu.icon);

                return (
                    <span className="inline-flex items-center gap-2">
                        <Icon className="size-4" />
                        {menu.icon ?? '–'}
                    </span>
                );
            },
        },
        {
            header: t('access.menus.columns.status'),
            cell: (menu) => (
                <Badge variant={menu.is_enabled ? 'secondary' : 'outline'}>
                    {menu.is_enabled
                        ? t('access.menus.enabled')
                        : t('access.menus.disabled')}
                </Badge>
            ),
        },
        {
            header: t('table.actions'),
            className: 'w-48',
            cell: (menu) => (
                <div className="flex justify-center gap-2">
                    {can('u-menus') && (
                        <EditButton onClick={() => setEditing(menu)} />
                    )}
                    {can('d-menus') && (
                        <DeleteButton onClick={() => setDeleting(menu)} />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('access.menus.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('access.menus.title')}
                    description={t('access.menus.description')}
                />

                <DataTable
                    data={menus}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('access.menus.searchPlaceholder')}
                    emptyMessage={t('access.menus.empty')}
                    actions={
                        can('c-menus') && (
                            <AddButton onClick={() => setEditing(null)} />
                        )
                    }
                    bulkDelete={
                        can('d-menus')
                            ? {
                                  itemLabel: t('access.menus.itemLabel'),
                                  onConfirm: (ids) =>
                                      router.delete(
                                          MenuController.destroyMany.url(),
                                          {
                                              data: { ids },
                                              preserveScroll: true,
                                          },
                                      ),
                              }
                            : undefined
                    }
                />
            </div>

            <Dialog
                open={editing !== undefined}
                onOpenChange={(open) => !open && setEditing(undefined)}
            >
                <DialogContent className="sm:max-w-2xl">
                    {editing !== undefined && (
                        <MenuForm
                            key={editing?.id ?? 'new'}
                            menu={editing}
                            parents={parents.filter(
                                (parent) => parent.id !== editing?.id,
                            )}
                            icons={icons}
                            onSuccess={() => setEditing(undefined)}
                        />
                    )}
                </DialogContent>
            </Dialog>

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={deleting ? titleOf(deleting) : ''}
                details={t('access.menus.deleteDescription')}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(MenuController.destroy.url(deleting.id), {
                            preserveScroll: true,
                        });
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

function MenuForm({
    menu,
    parents,
    icons,
    onSuccess,
}: {
    menu: MenuRow | null;
    parents: ParentOption[];
    icons: string[];
    onSuccess: () => void;
}) {
    const { t } = useTranslation();
    const [parentId, setParentId] = useState<string>(
        menu?.parent_id ? String(menu.parent_id) : NO_PARENT,
    );

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {menu
                        ? t('access.menus.editTitle')
                        : t('access.menus.createTitle')}
                </DialogTitle>
                <DialogDescription>
                    {t('access.menus.formDescription')}
                </DialogDescription>
            </DialogHeader>

            <Form
                {...(menu
                    ? MenuController.update.form(menu.id)
                    : MenuController.store.form())}
                transform={(data) => ({
                    ...data,
                    parent_id: parentId === NO_PARENT ? null : parentId,
                })}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                id="title"
                                label={t('access.menus.fields.title')}
                                error={errors.title}
                            >
                                <Input
                                    id="title"
                                    name="title"
                                    required
                                    maxLength={100}
                                    defaultValue={menu?.title ?? ''}
                                />
                            </Field>
                            <Field
                                id="title_en"
                                label={t('access.menus.fields.titleEn')}
                                error={errors.title_en}
                            >
                                <Input
                                    id="title_en"
                                    name="title_en"
                                    required
                                    maxLength={100}
                                    defaultValue={menu?.title_en ?? ''}
                                />
                            </Field>
                        </div>
                        <Field
                            id="url"
                            label={t('access.menus.fields.url')}
                            error={errors.url}
                        >
                            <Input
                                id="url"
                                name="url"
                                maxLength={150}
                                defaultValue={menu?.url ?? ''}
                                placeholder={t(
                                    'access.menus.fields.urlPlaceholder',
                                )}
                                className="font-mono"
                            />
                        </Field>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                id="tag"
                                label={t('access.menus.fields.tag')}
                                error={errors.tag}
                            >
                                <Input
                                    id="tag"
                                    name="tag"
                                    required
                                    maxLength={100}
                                    defaultValue={menu?.tag ?? ''}
                                    className="font-mono"
                                />
                            </Field>
                            <Field
                                id="permission"
                                label={t('access.menus.fields.permission')}
                                error={errors.permission}
                            >
                                <Input
                                    id="permission"
                                    name="permission"
                                    required
                                    maxLength={100}
                                    defaultValue={menu?.permission ?? ''}
                                    placeholder={t(
                                        'access.menus.fields.permissionPlaceholder',
                                    )}
                                    className="font-mono"
                                />
                            </Field>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                id="parent_id"
                                label={t('access.menus.fields.parent')}
                                error={errors.parent_id}
                            >
                                <Select
                                    value={parentId}
                                    onValueChange={setParentId}
                                >
                                    <SelectTrigger
                                        id="parent_id"
                                        className="w-full"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={NO_PARENT}>
                                            {t('access.menus.fields.noParent')}
                                        </SelectItem>
                                        {parents.map((parent) => (
                                            <SelectItem
                                                key={parent.id}
                                                value={String(parent.id)}
                                            >
                                                {parent.title}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </Field>
                            <Field
                                id="sort_order"
                                label={t('access.menus.fields.sortOrder')}
                                error={errors.sort_order}
                            >
                                <Input
                                    id="sort_order"
                                    name="sort_order"
                                    type="number"
                                    min={0}
                                    max={999}
                                    required
                                    defaultValue={menu?.sort_order ?? 0}
                                />
                            </Field>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                id="icon"
                                label={t('access.menus.fields.icon')}
                                error={errors.icon}
                            >
                                <Select
                                    name="icon"
                                    defaultValue={menu?.icon ?? undefined}
                                >
                                    <SelectTrigger id="icon" className="w-full">
                                        <SelectValue
                                            placeholder={t(
                                                'access.menus.fields.iconPlaceholder',
                                            )}
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {icons.map((name) => {
                                            const Icon = menuIcon(name);

                                            return (
                                                <SelectItem
                                                    key={name}
                                                    value={name}
                                                >
                                                    <Icon />
                                                    {name}
                                                </SelectItem>
                                            );
                                        })}
                                    </SelectContent>
                                </Select>
                            </Field>
                            <Field
                                id="is_enabled"
                                label={t('access.menus.fields.status')}
                                error={errors.is_enabled}
                            >
                                <Select
                                    name="is_enabled"
                                    defaultValue={
                                        menu === null || menu.is_enabled
                                            ? '1'
                                            : '0'
                                    }
                                >
                                    <SelectTrigger
                                        id="is_enabled"
                                        className="w-full"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="1">
                                            {t('access.menus.enabled')}
                                        </SelectItem>
                                        <SelectItem value="0">
                                            {t('access.menus.disabled')}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </Field>
                        </div>
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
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
        </>
    );
}

function Field({
    id,
    label,
    error,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

MenusIndex.layout = {
    breadcrumbs: [
        { title: 'access.menus.title', href: MenuController.index() },
    ],
};
