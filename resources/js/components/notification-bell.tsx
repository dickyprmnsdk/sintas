import { Link, router, usePage, usePoll } from '@inertiajs/react';
import { Bell, BellOff } from 'lucide-react';
import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import { quietPollOptions } from '@/lib/polling';

type RecentNotification = {
    id: string;
    message: string;
    params: Record<string, string | number>;
    created_at: string | null;
};

/**
 * Bell in the top bar with the unread count and the five newest unread
 * notifications. Checks for new ones every 30 seconds by reloading only
 * these two props.
 */
export function NotificationBell() {
    const { t, translateKey, locale } = useTranslation();
    const { unreadNotifications, recentNotifications } = usePage<{
        unreadNotifications: number;
        recentNotifications: RecentNotification[];
    }>().props;

    const poll = usePoll(30000, () =>
        quietPollOptions(
            ['unreadNotifications', 'recentNotifications'],
            () => poll.stop(),
        ),
    );

    const label =
        unreadNotifications > 0
            ? `${t('notifications.title')} (${unreadNotifications})`
            : t('notifications.title');

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="relative size-9 rounded-full"
                    aria-label={label}
                >
                    <Bell className="size-5" />
                    {unreadNotifications > 0 && (
                        <span className="absolute -top-0.5 -right-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                            {unreadNotifications > 99
                                ? '99+'
                                : unreadNotifications}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent
                align="end"
                sideOffset={8}
                className="w-[min(20rem,calc(100vw-2rem))] p-0"
            >
                <div className="flex items-center justify-between gap-2 border-b px-4 py-3">
                    <span className="flex items-center gap-2 font-semibold">
                        {t('notifications.title')}
                        {unreadNotifications > 0 && (
                            <span className="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
                                {t('notifications.newCount', {
                                    count: unreadNotifications,
                                })}
                            </span>
                        )}
                    </span>
                    {unreadNotifications > 0 && (
                        <button
                            type="button"
                            className="text-xs font-medium text-primary hover:underline"
                            onClick={() =>
                                router.post(
                                    NotificationController.readAll.url(),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {t('notifications.markAllRead')}
                        </button>
                    )}
                </div>

                <div className="max-h-80 overflow-y-auto">
                    {recentNotifications.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 py-10 text-muted-foreground">
                            <BellOff className="size-8 opacity-40" />
                            <p className="text-sm">
                                {t('notifications.allRead')}
                            </p>
                        </div>
                    ) : (
                        recentNotifications.map((notification) => (
                            <DropdownMenuItem
                                key={notification.id}
                                className="cursor-pointer items-start gap-2 rounded-none border-b px-4 py-3 last:border-b-0"
                                onSelect={() =>
                                    router.post(
                                        NotificationController.read.url(
                                            notification.id,
                                        ),
                                    )
                                }
                            >
                                <span className="mt-1.5 size-2 shrink-0 rounded-full bg-primary" />
                                <span className="grid gap-1">
                                    <span className="line-clamp-2 text-sm">
                                        {translateKey(
                                            `notifications.messages.${notification.message}`,
                                            notification.params,
                                        )}
                                    </span>
                                    {notification.created_at && (
                                        <span className="text-xs text-muted-foreground">
                                            {formatDateTime(
                                                notification.created_at,
                                                locale,
                                            )}
                                        </span>
                                    )}
                                </span>
                            </DropdownMenuItem>
                        ))
                    )}
                </div>

                <div className="border-t px-4 py-2 text-center">
                    <DropdownMenuItem asChild className="justify-center">
                        <Link
                            href={NotificationController.index()}
                            className="text-xs font-medium text-primary"
                        >
                            {t('notifications.viewAll')}
                        </Link>
                    </DropdownMenuItem>
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
