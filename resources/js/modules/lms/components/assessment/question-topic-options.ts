import { questionTopics as questionTopicOptions } from '@/routes/lms/options';
import type { AsyncOption } from '@/shared/components/forms/async-option-combobox';

export async function loadTopicOptions(query: string): Promise<AsyncOption[]> {
    const response = await fetch(
        questionTopicOptions.url({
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
