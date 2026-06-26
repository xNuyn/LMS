import { contentSeries as contentSeriesOptions } from '@/routes/lms/options';
import type { AsyncOption } from '@/shared/components/forms/async-option-combobox';

export async function loadSeriesOptions(query: string): Promise<AsyncOption[]> {
    const response = await fetch(
        contentSeriesOptions.url({
            query: {
                q: query,
                limit: 20,
            },
        }),
        {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        },
    );

    if (!response.ok) {
        return [];
    }

    const payload = (await response.json()) as { data?: AsyncOption[] };

    return payload.data ?? [];
}
