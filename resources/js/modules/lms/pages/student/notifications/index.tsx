import NotificationIndex from '@/modules/core/pages/notifications/index';
import { index as studentNotificationsIndex } from '@/routes/lms/student/notifications';
import type { BreadcrumbItem } from '@/shared/types';
import type { ComponentProps } from 'react';

type Props = ComponentProps<typeof NotificationIndex>;

export default function StudentNotificationIndex(props: Props) {
    return <NotificationIndex {...props} />;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Notifications',
        href: studentNotificationsIndex(),
    },
];

StudentNotificationIndex.layout = {
    breadcrumbs,
};
