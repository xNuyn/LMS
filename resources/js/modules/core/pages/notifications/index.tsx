import { Head, router } from '@inertiajs/react';
import { Bell, CheckCheck, ExternalLink } from 'lucide-react';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { cn } from '@/shared/lib/utils';
import {
    index as notificationsIndex,
    read as markNotificationRead,
    readAll as markAllNotificationsRead,
} from '@/routes/notifications';
import type { BreadcrumbItem, NotificationItem } from '@/shared/types';

type Props = {
    notifications: NotificationItem[];
    unreadCount: number;
};

export default function NotificationIndex({
    notifications,
    unreadCount,
}: Props) {
    const { t } = useTranslation();

    function markAllRead() {
        if (unreadCount === 0) {
            return;
        }

        router.post(
            markAllNotificationsRead().url,
            {},
            { preserveScroll: true },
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
                preserveScroll: true,
                onSuccess: visitNotification,
            },
        );
    }

    return (
        <>
            <Head title={t('title', { fallback: 'Notifications' })} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-6 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-2xl space-y-2">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <Bell className="size-4" />
                            <span>
                                {t('common.notifications.unread_count', {
                                    replacements: { count: unreadCount },
                                })}
                            </span>
                        </div>
                        <h1 className="text-2xl font-semibold tracking-normal text-foreground">
                            {t('title', { fallback: 'Notifications' })}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('subtitle', {
                                fallback:
                                    'Review recent system and learning updates across your account.',
                            })}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        className="w-fit"
                        disabled={unreadCount === 0}
                        onClick={markAllRead}
                    >
                        <CheckCheck className="size-4" />
                        {t('common.notifications.mark_all_read')}
                    </Button>
                </div>

                {notifications.length === 0 ? (
                    <div className="flex min-h-72 flex-col items-center justify-center gap-3 rounded-lg border bg-muted/20 p-8 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                            <Bell className="size-5 text-muted-foreground" />
                        </div>
                        <div className="space-y-1">
                            <h2 className="text-base font-semibold">
                                {t('empty_title', {
                                    fallback: 'No notifications yet',
                                })}
                            </h2>
                            <p className="max-w-md text-sm text-muted-foreground">
                                {t('empty_description', {
                                    fallback:
                                        'Important updates will appear here when they are created.',
                                })}
                            </p>
                        </div>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-lg border">
                        {notifications.map((notification) => {
                            const isUnread = notification.readAt === null;

                            return (
                                <div
                                    key={notification.id}
                                    className="flex flex-col gap-4 border-b p-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="flex min-w-0 gap-3">
                                        <span
                                            className={cn(
                                                'mt-2 size-2 rounded-full',
                                                isUnread
                                                    ? 'bg-primary'
                                                    : 'bg-muted-foreground/30',
                                            )}
                                        />
                                        <div className="min-w-0 space-y-2">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h2 className="text-sm font-semibold">
                                                    {notification.title}
                                                </h2>
                                                <Badge
                                                    variant={
                                                        isUnread
                                                            ? 'default'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {isUnread
                                                        ? t(
                                                              'common.notifications.unread_badge',
                                                          )
                                                        : t(
                                                              'common.notifications.read_badge',
                                                          )}
                                                </Badge>
                                                <Badge variant="outline">
                                                    {notification.category}
                                                </Badge>
                                            </div>
                                            {notification.body && (
                                                <p className="text-sm leading-6 text-muted-foreground">
                                                    {notification.body}
                                                </p>
                                            )}
                                            <p className="text-xs text-muted-foreground">
                                                {notification.createdAt ?? ''}
                                            </p>
                                        </div>
                                    </div>
                                    <Button
                                        type="button"
                                        variant={
                                            isUnread ? 'default' : 'outline'
                                        }
                                        size="sm"
                                        className="w-full sm:w-fit"
                                        onClick={() =>
                                            openNotification(notification)
                                        }
                                    >
                                        {notification.url ? (
                                            <ExternalLink className="size-4" />
                                        ) : (
                                            <CheckCheck className="size-4" />
                                        )}
                                        {notification.url
                                            ? t('common.actions.open')
                                            : t(
                                                  'common.notifications.mark_read',
                                              )}
                                    </Button>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Notifications',
        href: notificationsIndex(),
    },
];

NotificationIndex.layout = {
    breadcrumbs,
};
