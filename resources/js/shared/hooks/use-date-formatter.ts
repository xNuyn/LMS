import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';

import {
    formatDate,
    formatDateRange,
    formatDateTime,
} from '@/shared/lib/date-format';

export function useDateFormatter() {
    const { auth, locale } = usePage().props;
    const timeZone =
        typeof auth.user?.timezone === 'string'
            ? auth.user.timezone
            : undefined;

    return useMemo(
        () => ({
            date: (
                value: string | Date | null | undefined,
                fallback?: string,
            ): string => formatDate(value, locale, { fallback, timeZone }),
            dateRange: (
                startsAt: string | Date | null | undefined,
                endsAt: string | Date | null | undefined,
                fallback?: string,
            ): string =>
                formatDateRange(startsAt, endsAt, locale, {
                    fallback,
                    timeZone,
                }),
            dateTime: (
                value: string | Date | null | undefined,
                fallback?: string,
            ): string => formatDateTime(value, locale, { fallback, timeZone }),
        }),
        [locale, timeZone],
    );
}
