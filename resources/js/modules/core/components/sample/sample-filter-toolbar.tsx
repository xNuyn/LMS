import {
    Filter,
    Grid2X2,
    List as ListIcon,
    RotateCcw,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import {
    ToggleGroup,
    ToggleGroupItem,
} from '@/shared/components/ui/toggle-group';
import { useTranslation } from '@/shared/hooks/use-translation';
import type {
    SampleFilters,
    SampleOption,
    SampleOptions,
} from '@/modules/core/types/sample';
import type { FormEvent } from 'react';

type Props = {
    filters: SampleFilters;
    options: SampleOptions;
    resultLabel: string;
    onApply: (filters: SampleFilters) => void;
    showViewToggle?: boolean;
};

export function SampleFilterToolbar({
    filters,
    options,
    resultLabel,
    onApply,
    showViewToggle = true,
}: Props) {
    const { t } = useTranslation({ namespace: 'core.sample' });
    const [draftFilters, setDraftFilters] = useState(filters);

    function submitFilters(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        onApply(draftFilters);
    }

    function resetFilters() {
        const nextFilters: SampleFilters = {
            q: '',
            status: 'all',
            priority: 'all',
            category: 'all',
            visibility: 'all',
            view: filters.view,
            sort: 'updated',
        };

        setDraftFilters(nextFilters);
        onApply(nextFilters);
    }

    function updateFilter<Key extends keyof SampleFilters>(
        key: Key,
        value: SampleFilters[Key],
    ) {
        setDraftFilters((current) => ({
            ...current,
            [key]: value,
        }));
    }

    function changeView(view: 'cards' | 'list') {
        const nextFilters = { ...filters, view };

        setDraftFilters(nextFilters);
        onApply(nextFilters);
    }

    return (
        <div className="rounded-lg border bg-card/70 p-3">
            <form
                onSubmit={submitFilters}
                className="flex flex-col gap-3 xl:flex-row xl:items-center"
            >
                <div className="relative min-w-0 flex-1">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={draftFilters.q}
                        onChange={(event) =>
                            updateFilter('q', event.target.value)
                        }
                        className="h-9 pl-9"
                        placeholder={t('list.search_placeholder')}
                        aria-label={t('list.search_label')}
                    />
                </div>

                <div className="grid grid-cols-2 gap-2 md:grid-cols-3 xl:flex xl:items-center">
                    <ToolbarSelect
                        label={t('fields.status')}
                        value={draftFilters.status}
                        options={[
                            {
                                value: 'all',
                                label: t('list.all_statuses'),
                            },
                            ...options.statuses,
                        ]}
                        onValueChange={(value) => updateFilter('status', value)}
                    />
                    <ToolbarSelect
                        label={t('fields.priority')}
                        value={draftFilters.priority}
                        options={[
                            {
                                value: 'all',
                                label: t('list.all_priorities'),
                            },
                            ...options.priorities,
                        ]}
                        onValueChange={(value) =>
                            updateFilter('priority', value)
                        }
                    />
                    <ToolbarSelect
                        label={t('fields.category')}
                        value={draftFilters.category}
                        options={[
                            {
                                value: 'all',
                                label: t('list.all_categories'),
                            },
                            ...options.categories,
                        ]}
                        onValueChange={(value) =>
                            updateFilter('category', value)
                        }
                    />
                    <ToolbarSelect
                        label={t('fields.visibility')}
                        value={draftFilters.visibility}
                        options={[
                            {
                                value: 'all',
                                label: t('visibility.all'),
                            },
                            {
                                value: 'public',
                                label: t('visibility.public'),
                            },
                            {
                                value: 'private',
                                label: t('visibility.private'),
                            },
                        ]}
                        onValueChange={(value) =>
                            updateFilter(
                                'visibility',
                                value as SampleFilters['visibility'],
                            )
                        }
                    />
                    <ToolbarSelect
                        label={t('fields.sort')}
                        value={draftFilters.sort}
                        options={[
                            {
                                value: 'updated',
                                label: t('sort.updated'),
                            },
                            {
                                value: 'due_date',
                                label: t('sort.due_date'),
                            },
                            {
                                value: 'title',
                                label: t('sort.title'),
                            },
                        ]}
                        onValueChange={(value) =>
                            updateFilter('sort', value as SampleFilters['sort'])
                        }
                    />
                </div>

                <div className="flex flex-wrap items-center gap-2 xl:justify-end">
                    <Button type="submit" size="sm">
                        <Filter className="size-4" />
                        {t('actions.apply')}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={resetFilters}
                    >
                        <RotateCcw className="size-4" />
                        {t('actions.reset')}
                    </Button>
                    {showViewToggle && (
                        <ToggleGroup
                            multiple={false}
                            value={[filters.view]}
                            onValueChange={(value) => {
                                const nextView = value[0];

                                if (
                                    nextView === 'cards' ||
                                    nextView === 'list'
                                ) {
                                    changeView(nextView);
                                }
                            }}
                            variant="outline"
                        >
                            <ToggleGroupItem value="list">
                                <ListIcon className="size-4" />
                                <span className="sr-only">
                                    {t('list.list')}
                                </span>
                            </ToggleGroupItem>
                            <ToggleGroupItem value="cards">
                                <Grid2X2 className="size-4" />
                                <span className="sr-only">
                                    {t('list.cards')}
                                </span>
                            </ToggleGroupItem>
                        </ToggleGroup>
                    )}
                </div>
            </form>

            <div className="mt-2 text-xs text-muted-foreground">
                {resultLabel}
            </div>
        </div>
    );
}

function ToolbarSelect({
    label,
    value,
    options,
    onValueChange,
}: {
    label: string;
    value: string;
    options: SampleOption[];
    onValueChange: (value: string) => void;
}) {
    return (
        <Select
            value={value}
            onValueChange={(nextValue) => {
                if (nextValue !== null) {
                    onValueChange(nextValue);
                }
            }}
        >
            <SelectTrigger
                aria-label={label}
                className="h-9 w-full rounded-md bg-background text-xs xl:w-36"
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
