import { Link, router, usePage } from '@inertiajs/react';
import { ArrowRight, Bell, CheckCheck } from 'lucide-react';
import { Button } from '@/shared/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/shared/components/ui/dropdown-menu';
import { useTranslation } from '@/shared/hooks/use-translation';
import { cn } from '@/shared/lib/utils';
import {
    index as notificationsIndex,
    read as markNotificationRead,
    readAll as markAllNotificationsRead,
} from '@/routes/notifications';
import type { NotificationItem } from '@/shared/types';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { ComponentProps } from 'react';

type NavNotificationsProps = {
    align?: ComponentProps<typeof DropdownMenuContent>['align'];
    buttonClassName?: string;
    buttonSize?: ComponentProps<typeof Button>['size'];
    indexHref?: InertiaLinkProps['href'];
};

export function NavNotifications({
    align = 'end',
    buttonClassName,
    buttonSize = 'icon-sm',
    indexHref = notificationsIndex(),
}: NavNotificationsProps) {
    const { notificationCenter } = usePage().props;
    const { t } = useTranslation();
    const unreadCount = notificationCenter.unreadCount;
    const countLabel = unreadCount > 99 ? '99+' : String(unreadCount);

    function markAllRead() {
        if (unreadCount === 0) {
            return;
        }

        router.post(
            markAllNotificationsRead().url,
            {},
            {
                only: ['notificationCenter'],
                preserveScroll: true,
            },
        );
    }

    function openNotification(notification: NotificationItem) {
        const visitNotification = () => {
            if (notification.url) {
                router.visit(notification.url);
            }
        };

        if (notification.readAt !== null) {
            visitNotification();

            return;
        }

        router.post(
            markNotificationRead({ notification: notification.id }).url,
            {},
            {
                only: ['notificationCenter'],
                preserveScroll: true,
                onSuccess: visitNotification,
            },
        );
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size={buttonSize}
                    className={cn('relative', buttonClassName)}
                    aria-label={t('common.notifications.label')}
                >
                    <Bell className="size-4" />
                    {unreadCount > 0 && (
                        <span className="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[10px] leading-none font-semibold text-destructive-foreground">
                            {countLabel}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align={align} className="w-80">
                <div className="flex items-center justify-between gap-3 px-3 py-2">
                    <div className="text-sm font-semibold">
                        {t('common.notifications.recent')}
                    </div>
                    {unreadCount > 0 && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            className="h-7 gap-1 px-2 text-xs"
                            onClick={markAllRead}
                        >
                            <CheckCheck className="size-3.5" />
                            {t('common.notifications.mark_all_read')}
                        </Button>
                    )}
                </div>
                <DropdownMenuSeparator />
                {notificationCenter.items.length === 0 ? (
                    <div className="px-3 py-8 text-center text-sm text-muted-foreground">
                        {t('common.notifications.empty')}
                    </div>
                ) : (
                    notificationCenter.items.map((notification) => (
                        <DropdownMenuItem
                            key={notification.id}
                            className="items-start gap-3 py-3"
                            onClick={() => openNotification(notification)}
                        >
                            <span
                                className={cn(
                                    'mt-1 size-2 rounded-full',
                                    notification.readAt === null
                                        ? 'bg-primary'
                                        : 'bg-muted-foreground/30',
                                )}
                            />
                            <span className="grid min-w-0 flex-1 gap-1">
                                <span className="truncate text-sm font-medium">
                                    {notification.title}
                                </span>
                                {notification.body && (
                                    <span className="truncate text-xs text-muted-foreground">
                                        {notification.body}
                                    </span>
                                )}
                                <span className="text-[11px] text-muted-foreground uppercase">
                                    {notification.category}
                                </span>
                            </span>
                        </DropdownMenuItem>
                    ))
                )}
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href={indexHref} prefetch>
                        <ArrowRight className="size-4" />
                        {t('common.notifications.view_all')}
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
