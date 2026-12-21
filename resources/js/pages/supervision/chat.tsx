import {
    Form,
    Head,
    Link,
    router,
    setLayoutProps,
    useForm,
    usePoll,
} from '@inertiajs/react';
import {
    Bold,
    CircleCheck,
    CircleX,
    Clock,
    Code,
    FileText,
    Italic,
    List,
    ListOrdered,
    Lock,
    PanelRightClose,
    PanelRightOpen,
    Paperclip,
    Presentation,
    Reply,
    Send,
    ShieldCheck,
    Strikethrough,
    Trash2,
    Upload,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import DraftController from '@/actions/App/Http/Controllers/Supervision/DraftController';
import DraftReviewController from '@/actions/App/Http/Controllers/Supervision/DraftReviewController';
import MessageController from '@/actions/App/Http/Controllers/Supervision/MessageController';
import StageApprovalController from '@/actions/App/Http/Controllers/Supervision/StageApprovalController';
import { ConfirmDeleteDialog } from '@/components/confirm-delete-dialog';
import { AddButton } from '@/components/data-table';
import {
    FORMAT_MARKERS,
    FormattedText,
    stripFormatting,
} from '@/components/formatted-text';
import type { FormatStyle } from '@/components/formatted-text';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import { quietPollOptions } from '@/lib/polling';
import { cn } from '@/lib/utils';
import dosen from '@/routes/dosen';
import mahasiswa from '@/routes/mahasiswa';

type Role = 'student' | 'lecturer';
type ReviewStatus = 'approved' | 'revision_requested';

type ConversationItem = {
    id: number;
    counterpart: string;
    subtitle: string | null;
    position: number;
    is_active: boolean;
    unread_count: number;
    last_message_at: string | null;
};

type DraftInfo = {
    id: number;
    stage: string;
    topic: string;
    version: number;
    name: string;
    url: string;
    review_status: ReviewStatus | null;
    can_delete?: boolean;
    presentation: PresentationLink | null;
};

/** Optional slides sent with a draft version. */
type PresentationLink = { name: string | null; url: string };

type ChatMessage = {
    id: number;
    type: 'text' | 'file' | 'draft' | 'draft_review' | 'approval';
    body: string | null;
    is_mine: boolean;
    can_delete: boolean;
    sender: string | null;
    created_at: string | null;
    reply_to: { id: number; sender: string | null; excerpt: string } | null;
    attachment: { name: string; size: number; url: string } | null;
    draft: DraftInfo | null;
    review_status: ReviewStatus | null;
    approval_stage: string | null;
};

type DocumentVersionItem = {
    id: number;
    stage: string;
    topic: string;
    version: number;
    name: string;
    uploaded_at: string | null;
    url: string;
    presentation: PresentationLink | null;
    reviews: { position: number; status: ReviewStatus }[];
};

type ApprovalSummary = {
    stage: string;
    complete: boolean;
    locked: boolean;
    same_version: boolean;
    positions: {
        position: number;
        lecturer: string | null;
        approved: boolean;
        document_version_id: number | null;
        approved_at: string | null;
    }[];
};

type SelectedConversation = {
    id: number;
    counterpart: string;
    position: number;
    is_active: boolean;
    thesis: { title: string | null; student: string; nim: string };
    can: { send: boolean; upload_draft: boolean; supervise: boolean };
    messages: ChatMessage[];
    document_versions: DocumentVersionItem[];
    approvals: ApprovalSummary[];
    document_stages: string[];
    approval_stages: string[];
};

type Uploads = {
    max_kilobytes: number;
    draft_extensions: string[];
    presentation_extensions: string[];
    attachment_extensions: string[];
};

type Props = {
    role: Role;
    conversations: ConversationItem[];
    selected: SelectedConversation | null;
    uploads: Uploads;
};

function useDraftLabel(): (draft: {
    stage: string;
    topic: string;
    version: number;
}) => string {
    const { t, translateKey } = useTranslation();

    return (draft) =>
        t('supervision.draft.label', {
            stage: translateKey(`supervision.stages.${draft.stage}`),
            topic: draft.topic,
            version: draft.version,
        });
}

export default function SupervisionChat({
    role,
    conversations,
    selected,
    uploads,
}: Props) {
    const { t } = useTranslation();
    const baseUrl =
        role === 'student'
            ? mahasiswa.supervision.show.url()
            : dosen.conversations.index.url();

    setLayoutProps({
        breadcrumbs: [{ title: `supervision.title.${role}`, href: baseUrl }],
    });

    /* New messages appear without reloading; the database stays the source. */
    const poll = usePoll(5000, () =>
        quietPollOptions(['conversations', 'selected'], () => poll.stop()),
    );

    const [isSideOpen, setIsSideOpen] = useState<boolean>(() => {
        try {
            return window.localStorage.getItem(SIDE_PANEL_KEY) !== 'closed';
        } catch {
            return true;
        }
    });

    function toggleSide(): void {
        setIsSideOpen((open) => {
            try {
                window.localStorage.setItem(
                    SIDE_PANEL_KEY,
                    open ? 'closed' : 'open',
                );
            } catch {
                /* Storage may be unavailable; the panel still toggles. */
            }

            return !open;
        });
    }

    const showsList = role === 'lecturer';
    const columns = cn(
        'grid gap-4',
        showsList && 'lg:grid-cols-[220px_minmax(0,1fr)]',
        showsList && isSideOpen && 'xl:grid-cols-[220px_minmax(0,1fr)_300px]',
        !showsList && isSideOpen && 'xl:grid-cols-[minmax(0,1fr)_300px]',
    );

    return (
        <>
            <Head title={t(`supervision.title.${role}`)} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t(`supervision.title.${role}`)}
                    description={t(`supervision.description.${role}`)}
                />

                {conversations.length === 0 ? (
                    <div className="rounded-xl border border-dashed bg-card px-6 py-12 text-center text-sm text-muted-foreground">
                        {role === 'student'
                            ? t('supervision.noThesis')
                            : t('supervision.noConversations')}
                    </div>
                ) : (
                    <div className="flex flex-col gap-4">
                        {!showsList && (
                            <ConversationTabs
                                conversations={conversations}
                                selectedId={selected?.id ?? null}
                                baseUrl={baseUrl}
                            />
                        )}
                        <div className={columns}>
                            {showsList && (
                                <ConversationList
                                    role={role}
                                    conversations={conversations}
                                    selectedId={selected?.id ?? null}
                                    baseUrl={baseUrl}
                                />
                            )}
                            {selected ? (
                                <>
                                    <ChatPanel
                                        key={selected.id}
                                        role={role}
                                        conversation={selected}
                                        uploads={uploads}
                                        isSideOpen={isSideOpen}
                                        onToggleSide={toggleSide}
                                    />
                                    {isSideOpen && (
                                        <SidePanel
                                            conversation={selected}
                                            className={cn(
                                                showsList &&
                                                    'lg:col-span-2 xl:col-span-1',
                                            )}
                                        />
                                    )}
                                </>
                            ) : (
                                <div className="rounded-xl border bg-card p-6 text-sm text-muted-foreground">
                                    {t('supervision.selectConversation')}
                                </div>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

/** Browser storage key remembering whether the status panel is shown. */
const SIDE_PANEL_KEY = 'sintesa.chat.side-panel';

/**
 * A student has at most a couple of supervisors, so they switch between
 * chats with tabs above the chat instead of a side list.
 */
function ConversationTabs({
    conversations,
    selectedId,
    baseUrl,
}: {
    conversations: ConversationItem[];
    selectedId: number | null;
    baseUrl: string;
}) {
    const { t } = useTranslation();

    return (
        <nav className="flex gap-2 overflow-x-auto rounded-xl border bg-card p-1.5 shadow-xs">
            {conversations.map((conversation) => (
                <Link
                    key={conversation.id}
                    href={`${baseUrl}?conversation=${conversation.id}`}
                    preserveScroll
                    className={cn(
                        'flex min-w-0 shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm transition-colors hover:bg-muted',
                        conversation.id === selectedId && 'bg-muted',
                    )}
                >
                    <span className="grid min-w-0 text-left">
                        <span className="truncate font-medium">
                            {conversation.counterpart}
                        </span>
                        <span className="truncate text-xs text-muted-foreground">
                            {t('supervision.panel.supervisor', {
                                position: conversation.position,
                            })}
                            {!conversation.is_active &&
                                ` · ${t('supervision.ended')}`}
                        </span>
                    </span>
                    {conversation.unread_count > 0 && (
                        <Badge className="h-5 min-w-5 justify-center rounded-full px-1.5">
                            {conversation.unread_count}
                        </Badge>
                    )}
                </Link>
            ))}
        </nav>
    );
}

function ConversationList({
    role,
    conversations,
    selectedId,
    baseUrl,
}: {
    role: Role;
    conversations: ConversationItem[];
    selectedId: number | null;
    baseUrl: string;
}) {
    const { t } = useTranslation();

    return (
        <nav className="flex flex-col gap-1 rounded-xl border bg-card p-2 shadow-xs">
            {conversations.map((conversation) => (
                <Link
                    key={conversation.id}
                    href={`${baseUrl}?conversation=${conversation.id}`}
                    preserveScroll
                    className={cn(
                        'flex items-start justify-between gap-2 rounded-lg px-3 py-2.5 text-sm transition-colors hover:bg-muted',
                        conversation.id === selectedId && 'bg-muted',
                    )}
                >
                    <span className="grid min-w-0 gap-0.5">
                        <span className="truncate font-medium">
                            {conversation.counterpart}
                        </span>
                        <span className="truncate text-xs text-muted-foreground">
                            {role === 'student'
                                ? t('supervision.panel.supervisor', {
                                      position: conversation.position,
                                  })
                                : `${conversation.subtitle} · ${t('supervision.panel.supervisor', { position: conversation.position })}`}
                        </span>
                        {!conversation.is_active && (
                            <span className="text-[11px] text-amber-700 dark:text-amber-300">
                                {t('supervision.ended')}
                            </span>
                        )}
                    </span>
                    {conversation.unread_count > 0 && (
                        <Badge className="h-5 min-w-5 justify-center rounded-full px-1.5">
                            {conversation.unread_count}
                        </Badge>
                    )}
                </Link>
            ))}
        </nav>
    );
}

function ChatPanel({
    role,
    conversation,
    uploads,
    isSideOpen,
    onToggleSide,
}: {
    role: Role;
    conversation: SelectedConversation;
    uploads: Uploads;
    isSideOpen: boolean;
    onToggleSide: () => void;
}) {
    const { t } = useTranslation();
    const scrollRef = useRef<HTMLDivElement>(null);
    const [replyTo, setReplyTo] = useState<ChatMessage | null>(null);
    const [reviewing, setReviewing] = useState<{
        draft: DraftInfo;
        status: ReviewStatus;
    } | null>(null);
    const [isUploadingDraft, setIsUploadingDraft] = useState(false);
    const [isApproving, setIsApproving] = useState(false);
    const lastMessageId = conversation.messages.at(-1)?.id;

    useEffect(() => {
        scrollRef.current?.scrollTo({ top: scrollRef.current.scrollHeight });
    }, [lastMessageId]);

    return (
        <section className="flex min-h-[32rem] flex-col overflow-hidden rounded-xl border bg-card shadow-xs">
            <header className="flex flex-wrap items-center justify-between gap-3 border-b bg-muted/40 px-4 py-3">
                <div className="grid min-w-0">
                    <p className="truncate font-semibold">
                        {conversation.counterpart}
                    </p>
                    <p className="truncate text-xs text-muted-foreground">
                        {t('supervision.panel.supervisor', {
                            position: conversation.position,
                        })}
                        {conversation.thesis.title &&
                            ` · ${conversation.thesis.title}`}
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    {conversation.can.upload_draft && (
                        <AddButton
                            className="h-9"
                            onClick={() => setIsUploadingDraft(true)}
                        >
                            <Upload />
                            {t('supervision.draft.upload')}
                        </AddButton>
                    )}
                    {conversation.can.supervise &&
                        conversation.approval_stages.length > 0 && (
                            <Button
                                className="h-9 bg-emerald-600 px-4 text-white hover:bg-emerald-700"
                                onClick={() => setIsApproving(true)}
                            >
                                <ShieldCheck />
                                {t('supervision.approval.button')}
                            </Button>
                        )}
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        className="size-9"
                        onClick={onToggleSide}
                        aria-pressed={isSideOpen}
                        aria-label={
                            isSideOpen
                                ? t('supervision.panel.hide')
                                : t('supervision.panel.show')
                        }
                        title={
                            isSideOpen
                                ? t('supervision.panel.hide')
                                : t('supervision.panel.show')
                        }
                    >
                        {isSideOpen ? <PanelRightClose /> : <PanelRightOpen />}
                    </Button>
                </div>
            </header>

            {!conversation.is_active && (
                <Alert className="rounded-none border-x-0 border-t-0">
                    <AlertDescription>
                        {t('supervision.readOnly')}
                    </AlertDescription>
                </Alert>
            )}

            <div
                ref={scrollRef}
                className="flex max-h-[60vh] flex-1 flex-col gap-3 overflow-y-auto px-4 py-4"
            >
                {conversation.messages.length === 0 && (
                    <p className="m-auto text-sm text-muted-foreground">
                        {t('supervision.chat.empty')}
                    </p>
                )}
                {conversation.messages.map((message) => (
                    <MessageBubble
                        key={message.id}
                        conversationId={conversation.id}
                        message={message}
                        canReply={conversation.can.send}
                        canSupervise={conversation.can.supervise}
                        onReply={() => setReplyTo(message)}
                        onReview={(draft, status) =>
                            setReviewing({ draft, status })
                        }
                    />
                ))}
            </div>

            {conversation.can.send && (
                <Composer
                    conversationId={conversation.id}
                    replyTo={replyTo}
                    onCancelReply={() => setReplyTo(null)}
                    uploads={uploads}
                    showFormalNote={role === 'lecturer'}
                />
            )}

            <DraftDialog
                open={isUploadingDraft}
                onOpenChange={setIsUploadingDraft}
                conversationId={conversation.id}
                stages={conversation.document_stages}
                uploads={uploads}
            />
            <ReviewDialog
                review={reviewing}
                conversationId={conversation.id}
                onClose={() => setReviewing(null)}
            />
            <ApprovalDialog
                open={isApproving}
                onOpenChange={setIsApproving}
                conversation={conversation}
            />
        </section>
    );
}

function MessageBubble({
    conversationId,
    message,
    canReply,
    canSupervise,
    onReply,
    onReview,
}: {
    conversationId: number;
    message: ChatMessage;
    canReply: boolean;
    canSupervise: boolean;
    onReply: () => void;
    onReview: (draft: DraftInfo, status: ReviewStatus) => void;
}) {
    const { t, translateKey, locale } = useTranslation();
    const draftLabel = useDraftLabel();
    const [isDeleting, setIsDeleting] = useState(false);
    /* A draft is withdrawn as a document version, other messages one by one. */
    const deletableDraft = message.draft?.can_delete ? message.draft : null;
    const canDelete = message.can_delete || deletableDraft !== null;

    return (
        <div
            className={cn(
                'group flex max-w-[85%] flex-col gap-1',
                message.is_mine
                    ? 'items-end self-end'
                    : 'items-start self-start',
            )}
        >
            <span className="px-1 text-[11px] text-muted-foreground">
                {message.is_mine ? t('supervision.chat.you') : message.sender}
                {message.created_at &&
                    ` · ${formatDateTime(message.created_at, locale)}`}
            </span>

            <div
                className={cn(
                    'grid gap-2 rounded-2xl px-3.5 py-2.5 text-sm',
                    message.is_mine
                        ? 'rounded-br-sm bg-primary text-primary-foreground'
                        : 'rounded-bl-sm bg-muted',
                )}
            >
                {message.reply_to && (
                    <div
                        className={cn(
                            'rounded-lg border-l-2 px-2 py-1 text-xs',
                            message.is_mine
                                ? 'border-primary-foreground/50 bg-primary-foreground/10'
                                : 'border-foreground/30 bg-background/60',
                        )}
                    >
                        <p className="font-semibold">
                            {message.reply_to.sender}
                        </p>
                        <p className="line-clamp-2 opacity-80">
                            {message.reply_to.excerpt}
                        </p>
                    </div>
                )}

                {message.type === 'approval' && message.approval_stage && (
                    <p className="flex items-center gap-1.5 font-semibold">
                        <ShieldCheck className="size-4" />
                        {t('supervision.events.approval', {
                            stage: translateKey(
                                `supervision.approvalStages.${message.approval_stage}`,
                            ),
                        })}
                    </p>
                )}

                {message.type === 'draft_review' && message.review_status && (
                    <p className="flex items-center gap-1.5 font-semibold">
                        {message.review_status === 'approved' ? (
                            <CircleCheck className="size-4" />
                        ) : (
                            <CircleX className="size-4" />
                        )}
                        {t(
                            `supervision.events.review.${message.review_status}`,
                        )}
                    </p>
                )}

                {message.type === 'draft' && (
                    <p className="font-semibold">
                        {t('supervision.events.draft')}
                    </p>
                )}

                {message.draft && (
                    <div
                        className={cn(
                            'grid gap-1 rounded-lg border p-2.5',
                            message.is_mine
                                ? 'border-primary-foreground/30'
                                : 'border-border bg-background',
                        )}
                    >
                        <a
                            href={message.draft.url}
                            className="flex items-center gap-2 font-medium underline-offset-2 hover:underline"
                        >
                            <FileText className="size-4 shrink-0" />
                            <span className="truncate">
                                {draftLabel(message.draft)}
                            </span>
                        </a>
                        <span className="truncate text-xs opacity-80">
                            {message.draft.name}
                        </span>
                        {message.draft.presentation && (
                            <a
                                href={message.draft.presentation.url}
                                className="flex items-center gap-1.5 text-xs underline-offset-2 hover:underline"
                            >
                                <Presentation className="size-3.5 shrink-0" />
                                <span className="truncate">
                                    {message.draft.presentation.name}
                                </span>
                            </a>
                        )}
                        {message.type === 'draft' && (
                            <span className="text-xs opacity-80">
                                {message.draft.review_status
                                    ? t(
                                          `supervision.draft.reviewStatus.${message.draft.review_status}`,
                                      )
                                    : t('supervision.draft.notReviewed')}
                            </span>
                        )}
                        {message.type === 'draft' &&
                            canSupervise &&
                            !message.draft.review_status && (
                                <div className="mt-1 flex flex-wrap gap-2">
                                    <Button
                                        size="sm"
                                        className="h-8 bg-emerald-600 text-white hover:bg-emerald-700"
                                        onClick={() =>
                                            message.draft &&
                                            onReview(message.draft, 'approved')
                                        }
                                    >
                                        {t('supervision.review.approve')}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        className="h-8"
                                        onClick={() =>
                                            message.draft &&
                                            onReview(
                                                message.draft,
                                                'revision_requested',
                                            )
                                        }
                                    >
                                        {t(
                                            'supervision.review.requestRevision',
                                        )}
                                    </Button>
                                </div>
                            )}
                    </div>
                )}

                {message.attachment && (
                    <a
                        href={message.attachment.url}
                        className="flex items-center gap-2 font-medium underline-offset-2 hover:underline"
                    >
                        <Paperclip className="size-4 shrink-0" />
                        <span className="truncate">
                            {message.attachment.name}
                        </span>
                    </a>
                )}

                {message.body && <FormattedText text={message.body} />}
            </div>

            {(canReply || canDelete) && (
                <div className="flex items-center gap-2 px-1 opacity-0 transition-opacity group-hover:opacity-100 focus-within:opacity-100">
                    {canReply && (
                        <button
                            type="button"
                            onClick={onReply}
                            className="flex items-center gap-1 text-[11px] text-muted-foreground hover:text-foreground"
                        >
                            <Reply className="size-3" />
                            {t('supervision.chat.reply')}
                        </button>
                    )}
                    {canDelete && (
                        <button
                            type="button"
                            onClick={() => setIsDeleting(true)}
                            aria-label={t(
                                deletableDraft
                                    ? 'supervision.draft.delete'
                                    : 'supervision.chat.deleteMessage',
                            )}
                            title={t(
                                deletableDraft
                                    ? 'supervision.draft.delete'
                                    : 'supervision.chat.deleteMessage',
                            )}
                            className="flex items-center text-muted-foreground hover:text-destructive"
                        >
                            <Trash2 className="size-3" />
                        </button>
                    )}
                </div>
            )}

            {canDelete && (
                <ConfirmDeleteDialog
                    open={isDeleting}
                    onOpenChange={setIsDeleting}
                    itemName={
                        deletableDraft
                            ? draftLabel(deletableDraft)
                            : t('supervision.chat.thisMessage')
                    }
                    details={
                        deletableDraft
                            ? t('supervision.draft.deleteDetails')
                            : message.attachment
                              ? t('supervision.chat.deleteWithAttachment')
                              : undefined
                    }
                    onConfirm={() =>
                        router.delete(
                            deletableDraft
                                ? DraftController.destroy(deletableDraft.id)
                                : MessageController.destroy({
                                      conversation: conversationId,
                                      message: message.id,
                                  }),
                            {
                                preserveScroll: true,
                                onSuccess: () => setIsDeleting(false),
                            },
                        )
                    }
                />
            )}
        </div>
    );
}

function Composer({
    conversationId,
    replyTo,
    onCancelReply,
    uploads,
    showFormalNote,
}: {
    conversationId: number;
    replyTo: ChatMessage | null;
    onCancelReply: () => void;
    uploads: Uploads;
    showFormalNote: boolean;
}) {
    const { t } = useTranslation();
    const fileInput = useRef<HTMLInputElement>(null);
    const bodyInput = useRef<HTMLTextAreaElement>(null);
    const form = useForm<{
        body: string;
        attachment: File | null;
        reply_to_id: number | null;
    }>({ body: '', attachment: null, reply_to_id: null });

    /**
     * Replace the selected text of the message box and keep the cursor or
     * selection on the edited text.
     */
    function editSelection(
        edit: (selected: string) => string,
        selectInner: (edited: string) => [number, number],
    ): void {
        const input = bodyInput.current;

        if (!input) {
            return;
        }

        const { selectionStart, selectionEnd, value } = input;
        const edited = edit(value.slice(selectionStart, selectionEnd));
        const [from, to] = selectInner(edited);

        form.setData(
            'body',
            value.slice(0, selectionStart) + edited + value.slice(selectionEnd),
        );

        requestAnimationFrame(() => {
            input.focus();
            input.setSelectionRange(selectionStart + from, selectionStart + to);
        });
    }

    function wrapSelection(style: FormatStyle): void {
        const marker = FORMAT_MARKERS[style];

        editSelection(
            (selected) => `${marker}${selected}${marker}`,
            (edited) => [marker.length, edited.length - marker.length],
        );
    }

    function listSelection(numbered: boolean): void {
        editSelection(
            (selected) =>
                (selected === '' ? [''] : selected.split('\n'))
                    .map(
                        (line, index) =>
                            `${numbered ? `${index + 1}.` : '-'} ${line}`,
                    )
                    .join('\n'),
            (edited) =>
                edited.includes('\n')
                    ? [0, edited.length]
                    : [edited.length, edited.length],
        );
    }

    const formatActions: {
        label: string;
        icon: typeof Bold;
        shortcut?: string;
        run: () => void;
    }[] = [
        {
            label: t('supervision.format.bold'),
            icon: Bold,
            shortcut: 'b',
            run: () => wrapSelection('bold'),
        },
        {
            label: t('supervision.format.italic'),
            icon: Italic,
            shortcut: 'i',
            run: () => wrapSelection('italic'),
        },
        {
            label: t('supervision.format.strike'),
            icon: Strikethrough,
            run: () => wrapSelection('strike'),
        },
        {
            label: t('supervision.format.code'),
            icon: Code,
            run: () => wrapSelection('code'),
        },
        {
            label: t('supervision.format.bullet'),
            icon: List,
            run: () => listSelection(false),
        },
        {
            label: t('supervision.format.numbered'),
            icon: ListOrdered,
            run: () => listSelection(true),
        },
    ];

    function submit(event: React.FormEvent): void {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            reply_to_id: replyTo?.id ?? null,
        }));
        form.post(MessageController.store.url(conversationId), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onCancelReply();

                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    }

    return (
        <form onSubmit={submit} className="grid gap-2 border-t px-4 py-3">
            {replyTo && (
                <div className="flex items-center justify-between gap-2 rounded-lg bg-muted px-3 py-2 text-xs">
                    <span className="truncate">
                        {t('supervision.chat.replyingTo', {
                            name: replyTo.is_mine
                                ? t('supervision.chat.you')
                                : (replyTo.sender ?? ''),
                        })}
                        {replyTo.body && ` — ${stripFormatting(replyTo.body)}`}
                    </span>
                    <button
                        type="button"
                        onClick={onCancelReply}
                        aria-label={t('supervision.chat.cancelReply')}
                    >
                        <X className="size-4" />
                    </button>
                </div>
            )}

            {form.data.attachment && (
                <div className="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs">
                    <span className="flex min-w-0 items-center gap-2">
                        <Paperclip className="size-3.5 shrink-0" />
                        <span className="truncate">
                            {form.data.attachment.name}
                        </span>
                    </span>
                    <button
                        type="button"
                        onClick={() => {
                            form.setData('attachment', null);

                            if (fileInput.current) {
                                fileInput.current.value = '';
                            }
                        }}
                        aria-label={t('common.delete')}
                    >
                        <X className="size-4" />
                    </button>
                </div>
            )}

            <div className="flex flex-wrap items-center gap-0.5">
                {formatActions.map((action) => (
                    <Button
                        key={action.label}
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-8 text-muted-foreground"
                        onClick={action.run}
                        aria-label={action.label}
                        title={
                            action.shortcut
                                ? `${action.label} (Ctrl+${action.shortcut.toUpperCase()})`
                                : action.label
                        }
                    >
                        <action.icon />
                    </Button>
                ))}
                <span className="ml-auto hidden text-[11px] text-muted-foreground sm:inline">
                    {t('supervision.format.hint')}
                </span>
            </div>

            <div className="flex items-end gap-2">
                <input
                    ref={fileInput}
                    type="file"
                    className="hidden"
                    accept={uploads.attachment_extensions
                        .map((extension) => `.${extension}`)
                        .join(',')}
                    onChange={(event) =>
                        form.setData(
                            'attachment',
                            event.target.files?.[0] ?? null,
                        )
                    }
                />
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    className="size-10 shrink-0"
                    onClick={() => fileInput.current?.click()}
                    aria-label={t('supervision.chat.attach')}
                    title={t('supervision.chat.attachmentHint', {
                        types: uploads.attachment_extensions
                            .join(', ')
                            .toUpperCase(),
                        size: Math.round(uploads.max_kilobytes / 1024),
                    })}
                >
                    <Paperclip />
                </Button>
                <Textarea
                    ref={bodyInput}
                    value={form.data.body}
                    onChange={(event) =>
                        form.setData('body', event.target.value)
                    }
                    onKeyDown={(event) => {
                        const shortcut =
                            event.ctrlKey || event.metaKey
                                ? formatActions.find(
                                      (action) =>
                                          action.shortcut ===
                                          event.key.toLowerCase(),
                                  )
                                : undefined;

                        if (shortcut) {
                            event.preventDefault();
                            shortcut.run();

                            return;
                        }

                        if (event.key === 'Enter' && !event.shiftKey) {
                            event.preventDefault();
                            event.currentTarget.form?.requestSubmit();
                        }
                    }}
                    rows={1}
                    maxLength={5000}
                    placeholder={t('supervision.chat.placeholder')}
                    className="max-h-40 min-h-10"
                />
                <Button
                    type="submit"
                    className="h-10 shrink-0 px-4"
                    disabled={
                        form.processing ||
                        (!form.data.body.trim() && !form.data.attachment)
                    }
                >
                    <Send />
                    <span className="hidden sm:inline">
                        {t('supervision.chat.send')}
                    </span>
                </Button>
            </div>
            <InputError
                message={
                    form.errors.body ??
                    form.errors.attachment ??
                    form.errors.reply_to_id
                }
            />
            {showFormalNote && (
                <p className="text-[11px] text-muted-foreground">
                    {t('supervision.chat.formalNote')}
                </p>
            )}
        </form>
    );
}

function DraftDialog({
    open,
    onOpenChange,
    conversationId,
    stages,
    uploads,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    conversationId: number;
    stages: string[];
    uploads: Uploads;
}) {
    const { t, translateKey } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {t('supervision.draft.dialogTitle')}
                    </DialogTitle>
                    <DialogDescription>
                        {t('supervision.draft.dialogDescription')}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...DraftController.store.form(conversationId)}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="draft-stage">
                                    {t('supervision.draft.stage')}
                                </Label>
                                <Select name="stage" defaultValue={stages[0]}>
                                    <SelectTrigger id="draft-stage">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {stages.map((stage) => (
                                            <SelectItem
                                                key={stage}
                                                value={stage}
                                            >
                                                {translateKey(
                                                    `supervision.stages.${stage}`,
                                                )}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.stage} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="draft-topic">
                                    {t('supervision.draft.topic')}
                                </Label>
                                <Input
                                    id="draft-topic"
                                    name="topic"
                                    required
                                    maxLength={150}
                                    placeholder={t(
                                        'supervision.draft.topicPlaceholder',
                                    )}
                                />
                                <InputError message={errors.topic} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="draft-file">
                                    {t('supervision.draft.file')}
                                </Label>
                                <Input
                                    id="draft-file"
                                    name="file"
                                    type="file"
                                    required
                                    accept={uploads.draft_extensions
                                        .map((extension) => `.${extension}`)
                                        .join(',')}
                                />
                                <p className="text-xs text-muted-foreground">
                                    {t('supervision.chat.attachmentHint', {
                                        types: uploads.draft_extensions
                                            .join(', ')
                                            .toUpperCase(),
                                        size: Math.round(
                                            uploads.max_kilobytes / 1024,
                                        ),
                                    })}
                                </p>
                                <InputError message={errors.file} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="draft-presentation">
                                    {t('supervision.draft.presentation')}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        ({t('common.optional')})
                                    </span>
                                </Label>
                                <Input
                                    id="draft-presentation"
                                    name="presentation"
                                    type="file"
                                    accept={uploads.presentation_extensions
                                        .map((extension) => `.${extension}`)
                                        .join(',')}
                                />
                                <p className="text-xs text-muted-foreground">
                                    {t('supervision.chat.attachmentHint', {
                                        types: uploads.presentation_extensions
                                            .join(', ')
                                            .toUpperCase(),
                                        size: Math.round(
                                            uploads.max_kilobytes / 1024,
                                        ),
                                    })}
                                </p>
                                <InputError message={errors.presentation} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="draft-notes">
                                    {t('supervision.draft.notes')}
                                </Label>
                                <Textarea
                                    id="draft-notes"
                                    name="notes"
                                    rows={3}
                                    maxLength={2000}
                                />
                                <InputError message={errors.notes} />
                            </div>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        {t('common.cancel')}
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>
                                    {t('supervision.draft.submit')}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function ReviewDialog({
    review,
    conversationId,
    onClose,
}: {
    review: { draft: DraftInfo; status: ReviewStatus } | null;
    conversationId: number;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const draftLabel = useDraftLabel();

    return (
        <Dialog
            open={review !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent>
                {review && (
                    <>
                        <DialogHeader>
                            <DialogTitle>
                                {t('supervision.review.dialogTitle', {
                                    draft: draftLabel(review.draft),
                                })}
                            </DialogTitle>
                            <DialogDescription>
                                {review.status === 'approved'
                                    ? t('supervision.review.approve')
                                    : t('supervision.review.requestRevision')}
                            </DialogDescription>
                        </DialogHeader>
                        <Form
                            {...DraftReviewController.store.form({
                                conversation: conversationId,
                                document_version: review.draft.id,
                            })}
                            transform={(data) => ({
                                ...data,
                                status: review.status,
                            })}
                            options={{
                                preserveScroll: true,
                                preserveState: true,
                            }}
                            onSuccess={onClose}
                            className="grid gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="review-notes">
                                            {t('supervision.review.notes')}
                                        </Label>
                                        <Textarea
                                            id="review-notes"
                                            name="notes"
                                            rows={4}
                                            maxLength={5000}
                                            placeholder={t(
                                                'supervision.review.notesPlaceholder',
                                            )}
                                        />
                                        <InputError message={errors.notes} />
                                    </div>
                                    <DialogFooter className="gap-2">
                                        <DialogClose asChild>
                                            <Button
                                                type="button"
                                                variant="secondary"
                                            >
                                                {t('common.cancel')}
                                            </Button>
                                        </DialogClose>
                                        <Button disabled={processing}>
                                            {t('supervision.review.submit')}
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

function ApprovalDialog({
    open,
    onOpenChange,
    conversation,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    conversation: SelectedConversation;
}) {
    const { t, translateKey } = useTranslation();
    const draftLabel = useDraftLabel();
    const versions = conversation.document_versions;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {t('supervision.approval.dialogTitle')}
                    </DialogTitle>
                    <DialogDescription>
                        {t('supervision.approval.dialogDescription')}
                    </DialogDescription>
                </DialogHeader>
                {versions.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('supervision.approval.noDrafts')}
                    </p>
                ) : (
                    <Form
                        {...StageApprovalController.store.form(conversation.id)}
                        options={{ preserveScroll: true, preserveState: true }}
                        onSuccess={() => onOpenChange(false)}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="approval-stage">
                                        {t('supervision.approval.stage')}
                                    </Label>
                                    <Select
                                        name="stage"
                                        defaultValue={
                                            conversation.approval_stages[0]
                                        }
                                    >
                                        <SelectTrigger id="approval-stage">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {conversation.approval_stages.map(
                                                (stage) => (
                                                    <SelectItem
                                                        key={stage}
                                                        value={stage}
                                                    >
                                                        {translateKey(
                                                            `supervision.approvalStages.${stage}`,
                                                        )}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.stage} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="approval-draft">
                                        {t('supervision.approval.draft')}
                                    </Label>
                                    <Select
                                        name="document_version_id"
                                        defaultValue={String(versions[0].id)}
                                    >
                                        <SelectTrigger id="approval-draft">
                                            <SelectValue
                                                placeholder={t(
                                                    'supervision.approval.selectDraft',
                                                )}
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {versions.map((version) => (
                                                <SelectItem
                                                    key={version.id}
                                                    value={String(version.id)}
                                                >
                                                    {draftLabel(version)}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={errors.document_version_id}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="approval-notes">
                                        {t('supervision.approval.notes')}
                                    </Label>
                                    <Textarea
                                        id="approval-notes"
                                        name="notes"
                                        rows={3}
                                        maxLength={2000}
                                    />
                                    <InputError message={errors.notes} />
                                </div>
                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="secondary"
                                        >
                                            {t('common.cancel')}
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        className="bg-emerald-600 text-white hover:bg-emerald-700"
                                        disabled={processing}
                                    >
                                        {t('supervision.approval.submit')}
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}

function SidePanel({
    conversation,
    className,
}: {
    conversation: SelectedConversation;
    className?: string;
}) {
    const { t, translateKey, locale } = useTranslation();
    const draftLabel = useDraftLabel();

    return (
        <aside className={cn('flex flex-col gap-4', className)}>
            <section className="overflow-hidden rounded-xl border bg-card shadow-xs">
                <header className="border-b bg-muted/40 px-4 py-3">
                    <h2 className="text-sm font-semibold">
                        {t('supervision.panel.approvalsTitle')}
                    </h2>
                </header>
                <div className="grid gap-4 px-4 py-3">
                    {conversation.approvals.map((approval) => (
                        <div key={approval.stage} className="grid gap-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="min-w-0 text-sm font-medium">
                                    {translateKey(
                                        `supervision.approvalStages.${approval.stage}`,
                                    )}
                                </span>
                                <Badge
                                    className={cn(
                                        'shrink-0',
                                        approval.locked
                                            ? 'border-transparent bg-muted text-muted-foreground'
                                            : approval.complete
                                              ? 'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200'
                                              : 'border-transparent bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
                                    )}
                                >
                                    {approval.locked && <Lock />}
                                    {approval.locked
                                        ? t('supervision.panel.locked')
                                        : approval.complete
                                          ? t('supervision.panel.complete')
                                          : t('supervision.panel.incomplete')}
                                </Badge>
                            </div>
                            {approval.locked && (
                                <p className="rounded-lg border border-dashed px-3 py-2 text-xs text-muted-foreground">
                                    {translateKey(
                                        `supervision.panel.lockedReason.${approval.stage}`,
                                    )}
                                </p>
                            )}
                            {!approval.locked &&
                                approval.positions.map((position) => (
                                    <div
                                        key={position.position}
                                        className={cn(
                                            'grid gap-0.5 rounded-lg border px-3 py-2 text-xs',
                                            position.approved &&
                                                'border-emerald-200 bg-emerald-50/60 dark:border-emerald-900 dark:bg-emerald-950/30',
                                        )}
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-semibold">
                                                {t(
                                                    'supervision.panel.supervisor',
                                                    {
                                                        position:
                                                            position.position,
                                                    },
                                                )}
                                            </span>
                                            <span
                                                className={cn(
                                                    'flex shrink-0 items-center gap-1 font-medium',
                                                    position.approved
                                                        ? 'text-emerald-600 dark:text-emerald-400'
                                                        : 'text-muted-foreground',
                                                )}
                                            >
                                                {position.approved ? (
                                                    <CircleCheck className="size-3.5" />
                                                ) : (
                                                    <Clock className="size-3.5" />
                                                )}
                                                {position.approved
                                                    ? t(
                                                          'supervision.panel.approved',
                                                      )
                                                    : t(
                                                          'supervision.panel.pending',
                                                      )}
                                            </span>
                                        </div>
                                        {position.lecturer && (
                                            <span className="break-words text-muted-foreground">
                                                {position.lecturer}
                                            </span>
                                        )}
                                    </div>
                                ))}
                            {!approval.complete &&
                                approval.positions.every(
                                    (position) => position.approved,
                                ) &&
                                !approval.same_version && (
                                    <p className="text-xs text-amber-700 dark:text-amber-300">
                                        {t(
                                            'supervision.panel.differentVersions',
                                        )}
                                    </p>
                                )}
                        </div>
                    ))}
                </div>
            </section>

            <section className="overflow-hidden rounded-xl border bg-card shadow-xs">
                <header className="border-b bg-muted/40 px-4 py-3">
                    <h2 className="text-sm font-semibold">
                        {t('supervision.panel.draftsTitle')}
                    </h2>
                </header>
                {conversation.document_versions.length === 0 ? (
                    <p className="px-4 py-3 text-xs text-muted-foreground">
                        {t('supervision.panel.noDrafts')}
                    </p>
                ) : (
                    <ul className="max-h-80 divide-y overflow-y-auto">
                        {conversation.document_versions.map((version) => (
                            <li
                                key={version.id}
                                className="grid gap-1 px-4 py-3 text-xs"
                            >
                                <a
                                    href={version.url}
                                    className="flex items-center gap-1.5 text-sm font-medium hover:underline"
                                >
                                    <FileText className="size-3.5 shrink-0" />
                                    <span className="truncate">
                                        {draftLabel(version)}
                                    </span>
                                </a>
                                {version.presentation && (
                                    <a
                                        href={version.presentation.url}
                                        className="flex items-center gap-1.5 hover:underline"
                                    >
                                        <Presentation className="size-3.5 shrink-0" />
                                        <span className="truncate">
                                            {version.presentation.name}
                                        </span>
                                    </a>
                                )}
                                {version.uploaded_at && (
                                    <span className="text-muted-foreground">
                                        {formatDateTime(
                                            version.uploaded_at,
                                            locale,
                                        )}
                                    </span>
                                )}
                                <div className="flex flex-wrap gap-1">
                                    {version.reviews.map((review) => (
                                        <Badge
                                            key={review.position}
                                            variant="outline"
                                            className="text-[11px]"
                                        >
                                            {t('supervision.panel.supervisor', {
                                                position: review.position,
                                            })}
                                            :{' '}
                                            {t(
                                                `supervision.draft.reviewStatus.${review.status}`,
                                            )}
                                        </Badge>
                                    ))}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </aside>
    );
}
