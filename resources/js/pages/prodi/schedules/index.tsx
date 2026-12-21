import { Form, Head, router } from '@inertiajs/react';
import { CalendarCheck, Presentation, Send } from 'lucide-react';
import { useState } from 'react';
import ScheduleController from '@/actions/App/Http/Controllers/Prodi/ScheduleController';
import { AddButton, DataTable, EditButton } from '@/components/data-table';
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
import { useBoardRole } from '@/hooks/use-board-role';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import type { ListFilters, Paginated } from '@/types';

type State = 'unscheduled' | 'draft' | 'published';

type RegistrationRow = {
    id: number;
    type: 'proposal_seminar' | 'final_defense';
    period: string;
    student: { name: string; nim: string };
    thesis_title: string | null;
    participants: {
        role: 'supervisor' | 'examiner';
        position: number;
        name: string;
    }[];
    needs_examiners: boolean;
    presentation_url: string | null;
    schedule: {
        id: number;
        starts_at: string;
        ends_at: string;
        room_id: number | null;
        room: string | null;
        meeting_url: string | null;
        notes: string | null;
        published_at: string | null;
    } | null;
};

type RoomOption = { id: number; name: string; meeting_url: string | null };

const NO_ROOM = 'none';
const STATES: State[] = ['unscheduled', 'draft', 'published'];

function toLocalInput(iso: string | undefined): string {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function toIsoString(value: unknown): string {
    if (typeof value !== 'string' || value === '') {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? value : date.toISOString();
}

export default function SchedulesIndex({
    registrations,
    filters,
    rooms,
    noticeDays,
    awaiting,
}: {
    registrations: Paginated<RegistrationRow>;
    filters: ListFilters & { state: State };
    rooms: RoomOption[];
    noticeDays: number;
    awaiting: RegistrationRow[];
}) {
    const { t, locale } = useTranslation();
    const boardRole = useBoardRole();
    const { can } = useCan();
    const [editing, setEditing] = useState<RegistrationRow | null>(null);
    const [isPicking, setIsPicking] = useState(false);

    const columns: DataTableColumn<RegistrationRow>[] = [
        {
            header: t('activities.schedules.columns.student'),
            className: 'whitespace-normal',
            cell: (row) => (
                <>
                    <div className="font-medium">{row.student.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.student.nim} · {t(`activities.types.${row.type}`)}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {row.period}
                    </div>
                </>
            ),
        },
        {
            header: t('activities.schedules.columns.participants'),
            className: 'whitespace-normal',
            cell: (row) => (
                <div className="grid gap-0.5 text-sm">
                    {row.participants.map((participant) => (
                        <span
                            key={`${participant.role}-${participant.position}`}
                        >
                            <span className="text-muted-foreground">
                                {boardRole(
                                    row.type,
                                    participant.role,
                                    participant.position,
                                )}
                                :
                            </span>{' '}
                            {participant.name}
                        </span>
                    ))}
                    {row.needs_examiners && (
                        <Badge variant="outline">
                            {t('activities.schedules.needsExaminers')}
                        </Badge>
                    )}
                    {row.presentation_url && (
                        <a
                            href={row.presentation_url}
                            className="inline-flex items-center gap-1 text-xs text-primary hover:underline"
                        >
                            <Presentation className="size-3" />
                            {t('activities.registration.presentation.download')}
                        </a>
                    )}
                </div>
            ),
        },
        {
            header: t('activities.schedules.columns.schedule'),
            cell: (row) =>
                row.schedule ? (
                    <div className="text-sm">
                        <div>
                            {formatDateTime(row.schedule.starts_at, locale)}
                        </div>
                        <div className="text-muted-foreground">
                            – {formatDateTime(row.schedule.ends_at, locale)}
                        </div>
                    </div>
                ) : (
                    <span className="text-muted-foreground">
                        {t('activities.schedules.notScheduled')}
                    </span>
                ),
        },
        {
            header: t('activities.schedules.columns.place'),
            cell: (row) =>
                row.schedule
                    ? (row.schedule.room ?? t('activities.schedules.online'))
                    : '–',
        },
        {
            header: t('table.actions'),
            className: 'w-64',
            cell: (row) => (
                <div className="flex flex-wrap justify-center gap-2">
                    {can('c-schedules') && (
                        <EditButton
                            disabled={row.needs_examiners}
                            onClick={() => setEditing(row)}
                        >
                            {row.schedule
                                ? t('activities.schedules.reschedule')
                                : t('activities.schedules.schedule')}
                        </EditButton>
                    )}
                    {row.schedule &&
                        (row.schedule.published_at ? (
                            <Badge variant="secondary">
                                <CalendarCheck />
                                {t('activities.schedules.published')}
                            </Badge>
                        ) : (
                            can('u-schedules') && (
                                <AddButton
                                    className="h-9"
                                    onClick={() =>
                                        router.post(
                                            ScheduleController.publish.url(
                                                row.schedule!.id,
                                            ),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Send />
                                    {t('activities.schedules.publish')}
                                </AddButton>
                            )
                        ))}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('activities.schedules.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.schedules.title')}
                    description={t('activities.schedules.description')}
                />

                <DataTable
                    data={registrations}
                    filters={filters}
                    columns={columns}
                    searchPlaceholder={t(
                        'activities.schedules.searchPlaceholder',
                    )}
                    emptyMessage={t('activities.schedules.empty')}
                    actions={
                        can('c-schedules') && (
                            <AddButton onClick={() => setIsPicking(true)}>
                                {t('activities.schedules.add')}
                            </AddButton>
                        )
                    }
                    filter={{
                        name: 'state',
                        value: filters.state,
                        label: t('table.filterStatus'),
                        options: STATES.map((state) => ({
                            value: state,
                            label: t(`activities.schedules.states.${state}`),
                        })),
                    }}
                />
            </div>

            <Dialog open={isPicking} onOpenChange={setIsPicking}>
                <DialogContent className="sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>
                            {t('activities.schedules.pickTitle')}
                        </DialogTitle>
                        <DialogDescription>
                            {t('activities.schedules.pickDescription')}
                        </DialogDescription>
                    </DialogHeader>
                    {awaiting.length === 0 ? (
                        <p className="rounded-lg border border-dashed px-4 py-6 text-center text-sm text-muted-foreground">
                            {t('activities.schedules.pickEmpty')}
                        </p>
                    ) : (
                        <ul className="grid max-h-96 gap-2 overflow-y-auto">
                            {awaiting.map((row) => (
                                <li key={row.id}>
                                    <button
                                        type="button"
                                        disabled={row.needs_examiners}
                                        onClick={() => {
                                            setIsPicking(false);
                                            setEditing(row);
                                        }}
                                        className="flex w-full items-center justify-between gap-3 rounded-lg border px-4 py-3 text-left transition hover:bg-muted/60 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <span className="grid gap-0.5">
                                            <span className="font-medium">
                                                {row.student.name}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {row.student.nim} ·{' '}
                                                {t(
                                                    `activities.types.${row.type}`,
                                                )}{' '}
                                                · {row.period}
                                            </span>
                                        </span>
                                        {row.needs_examiners && (
                                            <Badge variant="outline">
                                                {t(
                                                    'activities.schedules.needsExaminers',
                                                )}
                                            </Badge>
                                        )}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </DialogContent>
            </Dialog>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
            >
                <DialogContent className="sm:max-w-xl">
                    {editing && (
                        <ScheduleForm
                            key={editing.id}
                            registration={editing}
                            rooms={rooms}
                            noticeDays={noticeDays}
                            onSuccess={() => setEditing(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

function ScheduleForm({
    registration,
    rooms,
    noticeDays,
    onSuccess,
}: {
    registration: RegistrationRow;
    rooms: RoomOption[];
    noticeDays: number;
    onSuccess: () => void;
}) {
    const { t } = useTranslation();
    const schedule = registration.schedule;
    const [roomId, setRoomId] = useState(
        schedule?.room_id ? String(schedule.room_id) : NO_ROOM,
    );

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {t('activities.schedules.dialogTitle', {
                        name: registration.student.name,
                    })}
                </DialogTitle>
                <DialogDescription>
                    {t(`activities.types.${registration.type}`)} ·{' '}
                    {registration.period}
                </DialogDescription>
            </DialogHeader>

            {schedule?.published_at && (
                <Alert>
                    <AlertDescription>
                        {t('activities.schedules.publishedHint')}
                    </AlertDescription>
                </Alert>
            )}

            <Form
                {...ScheduleController.store.form(registration.id)}
                transform={(data) => ({
                    ...data,
                    starts_at: toIsoString(data.starts_at),
                    ends_at: toIsoString(data.ends_at),
                    room_id: roomId === NO_ROOM ? '' : roomId,
                })}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <FormField
                                id="starts_at"
                                label={t(
                                    'activities.schedules.fields.startsAt',
                                )}
                                error={undefined}
                            >
                                <Input
                                    id="starts_at"
                                    name="starts_at"
                                    type="datetime-local"
                                    required
                                    defaultValue={toLocalInput(
                                        schedule?.starts_at,
                                    )}
                                />
                            </FormField>
                            <FormField
                                id="ends_at"
                                label={t('activities.schedules.fields.endsAt')}
                                error={errors.ends_at}
                            >
                                <Input
                                    id="ends_at"
                                    name="ends_at"
                                    type="datetime-local"
                                    required
                                    defaultValue={toLocalInput(
                                        schedule?.ends_at,
                                    )}
                                />
                            </FormField>
                        </div>
                        <p className="-mt-2 text-xs text-muted-foreground">
                            {t('activities.schedules.noticeHint', {
                                days: noticeDays,
                            })}
                        </p>
                        {errors.starts_at && (
                            <p className="text-sm whitespace-pre-line text-red-600 dark:text-red-400">
                                {errors.starts_at}
                            </p>
                        )}
                        <FormField
                            id="room_id"
                            label={t('activities.schedules.fields.room')}
                            error={errors.room_id}
                        >
                            <Select value={roomId} onValueChange={setRoomId}>
                                <SelectTrigger id="room_id" className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NO_ROOM}>
                                        {t(
                                            'activities.schedules.fields.noRoom',
                                        )}
                                    </SelectItem>
                                    {rooms.map((room) => (
                                        <SelectItem
                                            key={room.id}
                                            value={String(room.id)}
                                        >
                                            {room.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </FormField>
                        <FormField
                            id="meeting_url"
                            label={t('activities.schedules.fields.meetingUrl')}
                            error={errors.meeting_url}
                        >
                            <Input
                                id="meeting_url"
                                name="meeting_url"
                                type="url"
                                maxLength={255}
                                defaultValue={schedule?.meeting_url ?? ''}
                                placeholder="https://"
                            />
                        </FormField>
                        <FormField
                            id="notes"
                            label={t('activities.schedules.fields.notes')}
                            error={errors.notes}
                        >
                            <Textarea
                                id="notes"
                                name="notes"
                                rows={2}
                                maxLength={2000}
                                defaultValue={schedule?.notes ?? ''}
                            />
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

SchedulesIndex.layout = {
    breadcrumbs: [
        {
            title: 'activities.schedules.title',
            href: ScheduleController.index(),
        },
    ],
};
