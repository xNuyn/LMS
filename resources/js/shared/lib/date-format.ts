type DateFormatOptions = {
    fallback?: string;
    timeZone?: string;
};

const defaultFallback = '-';

function formatDateValue(
    value: string | Date | null | undefined,
    locale: string,
    intlOptions: Intl.DateTimeFormatOptions,
    options: DateFormatOptions = {},
): string {
    const fallback = options.fallback ?? defaultFallback;

    if (!value) {
        return fallback;
    }

    const date = value instanceof Date ? value : new Date(value);

    if (Number.isNaN(date.getTime())) {
        return fallback;
    }

    try {
        return new Intl.DateTimeFormat(locale || undefined, {
            ...intlOptions,
            timeZone: options.timeZone,
        }).format(date);
    } catch {
        return new Intl.DateTimeFormat(locale || undefined, intlOptions).format(
            date,
        );
    }
}

export function formatDate(
    value: string | Date | null | undefined,
    locale: string,
    options: DateFormatOptions = {},
): string {
    return formatDateValue(value, locale, { dateStyle: 'medium' }, options);
}

export function formatDateTime(
    value: string | Date | null | undefined,
    locale: string,
    options: DateFormatOptions = {},
): string {
    return formatDateValue(
        value,
        locale,
        {
            dateStyle: 'medium',
            timeStyle: 'short',
        },
        options,
    );
}

export function formatDateRange(
    startsAt: string | Date | null | undefined,
    endsAt: string | Date | null | undefined,
    locale: string,
    options: DateFormatOptions = {},
): string {
    const fallback = options.fallback ?? defaultFallback;

    if (!startsAt && !endsAt) {
        return fallback;
    }

    return `${formatDate(startsAt, locale, options)} - ${formatDate(
        endsAt,
        locale,
        options,
    )}`;
}
