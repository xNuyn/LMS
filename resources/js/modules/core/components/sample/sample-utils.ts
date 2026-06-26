import {
    formatDate as formatLocalizedDate,
    formatDateTime as formatLocalizedDateTime,
} from '@/shared/lib/date-format';
import type { SampleOptions } from '@/modules/core/types/sample';

type OptionGroup = keyof SampleOptions;

export function optionLabel(
    options: SampleOptions,
    group: OptionGroup,
    value: string,
): string {
    return (
        options[group].find((option) => option.value === value)?.label ?? value
    );
}

export function formatDate(value: string | null, locale: string): string {
    return formatLocalizedDate(value, locale);
}

export function formatDateTime(value: string | null, locale: string): string {
    return formatLocalizedDateTime(value, locale);
}
