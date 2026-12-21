import { Form, Head, router } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { useState } from 'react';
import RoomController from '@/actions/App/Http/Controllers/Prodi/RoomController';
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
import { useCan } from '@/hooks/use-can';
import { useTranslation } from '@/hooks/use-translation';
import type { ListFilters, Paginated } from '@/types';

type RoomRow = {
    id: number;
    name: string;
    location: string | null;
    capacity: number | null;
    meeting_url: string | null;
    is_active: boolean;
};

export default function RoomsIndex({
    rooms,
    filters,
}: {
    rooms: Paginated<RoomRow>;
    filters: ListFilters;
}) {
    const { t } = useTranslation();
    const { can } = useCan();
    /** undefined = closed, null = creating, row = editing */
    const [editing, setEditing] = useState<RoomRow | null | undefined>(
        undefined,
    );
    const [deleting, setDeleting] = useState<RoomRow | null>(null);

    const columns: DataTableColumn<RoomRow>[] = [
        {
            header: t('activities.rooms.columns.name'),
            cell: (row) => <span className="font-medium">{row.name}</span>,
        },
        {
            header: t('activities.rooms.columns.location'),
            cell: (row) => row.location ?? '–',
        },
        {
            header: t('activities.rooms.columns.capacity'),
            cell: (row) =>
                row.capacity === null
                    ? '–'
                    : t('activities.rooms.people', { count: row.capacity }),
        },
        {
            header: t('activities.rooms.columns.meeting'),
            cell: (row) =>
                row.meeting_url ? (
                    <a
                        href={row.meeting_url}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1 text-primary hover:underline"
                    >
                        <ExternalLink className="size-4" />
                        {new URL(row.meeting_url).hostname}
                    </a>
                ) : (
                    '–'
                ),
        },
        {
            header: t('activities.rooms.columns.status'),
            cell: (row) => (
                <Badge variant={row.is_active ? 'secondary' : 'outline'}>
                    {row.is_active
                        ? t('master.status.active')
                        : t('master.status.inactive')}
                </Badge>
            ),
        },
        {
            header: t('table.actions'),
            className: 'w-48',
            cell: (row) => (
                <div className="flex justify-center gap-2">
                    {can('u-rooms') && (
                        <EditButton onClick={() => setEditing(row)} />
                    )}
                    {can('d-rooms') && (
                        <DeleteButton onClick={() => setDeleting(row)} />
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('activities.rooms.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.rooms.title')}
                    description={t('activities.rooms.description')}
                />

                <DataTable
                    data={rooms}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t('activities.rooms.searchPlaceholder')}
                    emptyMessage={t('activities.rooms.empty')}
                    actions={
                        can('c-rooms') && (
                            <AddButton onClick={() => setEditing(null)} />
                        )
                    }
                    bulkDelete={
                        can('d-rooms')
                            ? {
                                  itemLabel: t('activities.rooms.itemLabel'),
                                  onConfirm: (ids) =>
                                      router.delete(
                                          RoomController.destroyMany.url(),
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
                <DialogContent>
                    {editing !== undefined && (
                        <RoomForm
                            key={editing?.id ?? 'new'}
                            room={editing}
                            onSuccess={() => setEditing(undefined)}
                        />
                    )}
                </DialogContent>
            </Dialog>

            <ConfirmDeleteDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                itemName={deleting?.name ?? ''}
                onConfirm={() => {
                    if (deleting) {
                        router.delete(RoomController.destroy.url(deleting.id), {
                            preserveScroll: true,
                        });
                    }

                    setDeleting(null);
                }}
            />
        </>
    );
}

function RoomForm({
    room,
    onSuccess,
}: {
    room: RoomRow | null;
    onSuccess: () => void;
}) {
    const { t } = useTranslation();

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {room
                        ? t('activities.rooms.editTitle')
                        : t('activities.rooms.createTitle')}
                </DialogTitle>
                <DialogDescription>
                    {t('activities.rooms.formDescription')}
                </DialogDescription>
            </DialogHeader>

            <Form
                {...(room
                    ? RoomController.update.form(room.id)
                    : RoomController.store.form())}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <FormField
                            id="name"
                            label={t('activities.rooms.fields.name')}
                            error={errors.name}
                        >
                            <Input
                                id="name"
                                name="name"
                                required
                                maxLength={100}
                                defaultValue={room?.name ?? ''}
                                placeholder={t(
                                    'activities.rooms.fields.namePlaceholder',
                                )}
                            />
                        </FormField>
                        <div className="grid gap-4 sm:grid-cols-[1fr_8rem]">
                            <FormField
                                id="location"
                                label={t('activities.rooms.fields.location')}
                                error={errors.location}
                            >
                                <Input
                                    id="location"
                                    name="location"
                                    maxLength={150}
                                    defaultValue={room?.location ?? ''}
                                    placeholder={t(
                                        'activities.rooms.fields.locationPlaceholder',
                                    )}
                                />
                            </FormField>
                            <FormField
                                id="capacity"
                                label={t('activities.rooms.fields.capacity')}
                                error={errors.capacity}
                            >
                                <Input
                                    id="capacity"
                                    name="capacity"
                                    type="number"
                                    min={1}
                                    defaultValue={room?.capacity ?? ''}
                                />
                            </FormField>
                        </div>
                        <FormField
                            id="meeting_url"
                            label={t('activities.rooms.fields.meetingUrl')}
                            error={errors.meeting_url}
                        >
                            <Input
                                id="meeting_url"
                                name="meeting_url"
                                type="url"
                                maxLength={255}
                                defaultValue={room?.meeting_url ?? ''}
                                placeholder="https://"
                            />
                        </FormField>
                        <FormField
                            id="is_active"
                            label={t('activities.rooms.fields.status')}
                            error={errors.is_active}
                        >
                            <Select
                                name="is_active"
                                defaultValue={
                                    room === null || room.is_active ? '1' : '0'
                                }
                            >
                                <SelectTrigger
                                    id="is_active"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="1">
                                        {t('master.status.active')}
                                    </SelectItem>
                                    <SelectItem value="0">
                                        {t('master.status.inactive')}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </FormField>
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

RoomsIndex.layout = {
    breadcrumbs: [
        { title: 'activities.rooms.title', href: RoomController.index() },
    ],
};
