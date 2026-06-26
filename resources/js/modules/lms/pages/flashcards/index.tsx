import { Head, Link, router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Eye,
    Filter,
    Layers3,
    Pencil,
    Plus,
    RotateCcw,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import {
    LmsEmptyState,
    LmsStatusBadge,
    LmsTableShell,
} from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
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
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    create as flashcardsCreate,
    edit as flashcardsEdit,
    index as flashcardsIndex,
    show as flashcardsShow,
} from '@/routes/lms/flashcards';
import type {
    FlashcardDeckFilters,
    FlashcardDeckOptions,
    FlashcardDeckPageCan,
    FlashcardDeckPaginator,
    FlashcardDeckSummary,
} from '@/modules/lms/types';
import type { FormEvent } from 'react';

type Props = {
    decks: FlashcardDeckPaginator;
    filters: FlashcardDeckFilters;
    options: FlashcardDeckOptions;
    can: FlashcardDeckPageCan;
};

const PAGE_SIZE_OPTIONS = [10, 20, 30, 40, 50, 100] as const;
const DEFAULT_PAGE_SIZE = 10;
const structureOptions = [
    'has_cards',
    'missing_cards',
    'has_versions',
    'missing_versions',
];

export default function FlashcardIndex({
    can,
    decks,
    filters,
    options,
}: Props) {
    const { t } = useTranslation();
    const [draftFilters, setDraftFilters] = useState(filters);
    const resultLabel =
        decks.meta.total > 0
            ? t('filters.result_count', {
                  from: decks.meta.from ?? 0,
                  to: decks.meta.to ?? 0,
                  total: decks.meta.total,
              })
            : t('filters.no_results');

    function applyFilters(nextFilters: FlashcardDeckFilters) {
        router.get(
            flashcardsIndex.url({ query: toFlashcardQuery(nextFilters) }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    }

    function submitFilters(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        applyFilters(draftFilters);
    }

    function resetFilters() {
        const nextFilters: FlashcardDeckFilters = {
            q: '',
            status: 'all',
            visibility: 'all',
            structure: 'all',
            perPage: DEFAULT_PAGE_SIZE,
        };

        setDraftFilters(nextFilters);
        router.get(
            flashcardsIndex.url(),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <Badge variant="outline" className="rounded-md">
                            {t('badge')}
                        </Badge>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {t('title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('description')}
                        </p>
                    </div>
                    {can.createFlashcardDeck ? (
                        <Button asChild>
                            <Link href={flashcardsCreate()}>
                                <Plus className="size-4" />
                                {t('actions.new')}
                            </Link>
                        </Button>
                    ) : null}
                </div>

                <form
                    onSubmit={submitFilters}
                    className="rounded-lg border bg-card/70 p-3"
                >
                    <div className="flex flex-col gap-3 xl:flex-row xl:items-center">
                        <div className="relative min-w-64 flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={draftFilters.q}
                                onChange={(event) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        q: event.target.value,
                                    }))
                                }
                                className="h-9 pl-9"
                                placeholder={t('filters.search')}
                                aria-label={t('filters.search')}
                            />
                        </div>

                        <div className="grid grid-cols-2 gap-2 lg:grid-cols-3 xl:flex xl:items-center">
                            <FilterSelect
                                value={draftFilters.status}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_statuses'),
                                    },
                                    ...options.statuses,
                                ]}
                                onChange={(status) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        status,
                                    }))
                                }
                            />
                            <FilterSelect
                                value={draftFilters.visibility}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_visibility'),
                                    },
                                    ...options.visibility.map((visibility) => ({
                                        value: visibility.value,
                                        label: t(
                                            `visibility_options.${visibility.value}`,
                                            { fallback: visibility.label },
                                        ),
                                    })),
                                ]}
                                onChange={(visibility) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        visibility,
                                    }))
                                }
                            />
                            <FilterSelect
                                value={draftFilters.structure}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_structure'),
                                    },
                                    ...structureOptions.map((structure) => ({
                                        value: structure,
                                        label: t(
                                            `structure_options.${structure}`,
                                        ),
                                    })),
                                ]}
                                onChange={(structure) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        structure,
                                    }))
                                }
                            />
                        </div>

                        <div className="flex flex-wrap items-center gap-2 xl:justify-end">
                            <Button type="submit" size="sm">
                                <Filter className="size-4" />
                                {t('actions.filter')}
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
                        </div>
                    </div>
                    <div className="mt-2 text-xs text-muted-foreground">
                        {resultLabel}
                    </div>
                </form>

                {decks.data.length === 0 ? (
                    <LmsEmptyState
                        title={t('empty.title')}
                        description={t('empty.description')}
                    />
                ) : (
                    <FlashcardTable decks={decks.data} />
                )}

                <FlashcardTableFooter
                    decks={decks}
                    filters={draftFilters}
                    onPageSizeChange={(perPage) => {
                        const nextFilters = { ...draftFilters, perPage };
                        setDraftFilters(nextFilters);
                        applyFilters(nextFilters);
                    }}
                />
            </div>
        </>
    );
}

function FlashcardTable({ decks }: { decks: FlashcardDeckSummary[] }) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <LmsTableShell>
            <TableHeader>
                <TableRow>
                    <TableHead>{t('table.deck')}</TableHead>
                    <TableHead>{t('table.status')}</TableHead>
                    <TableHead>{t('table.visibility')}</TableHead>
                    <TableHead>{t('table.structure')}</TableHead>
                    <TableHead>{t('table.updated')}</TableHead>
                    <TableHead className="text-right">
                        {t('table.actions')}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {decks.map((deck) => (
                    <TableRow key={deck.id}>
                        <TableCell>
                            <div className="max-w-xl space-y-1">
                                <div className="font-medium">{deck.title}</div>
                                <div className="line-clamp-2 text-xs text-muted-foreground">
                                    {deck.description ?? deck.slug}
                                </div>
                            </div>
                        </TableCell>
                        <TableCell>
                            <LmsStatusBadge status={deck.status} />
                        </TableCell>
                        <TableCell>
                            {t(`visibility_options.${deck.visibility}`)}
                        </TableCell>
                        <TableCell>
                            <div className="flex flex-wrap gap-1">
                                <Badge
                                    variant="secondary"
                                    className="rounded-md"
                                >
                                    {t('table.cards', {
                                        count: deck.cardsCount,
                                    })}
                                </Badge>
                                <Badge variant="outline" className="rounded-md">
                                    {t('table.versions', {
                                        count: deck.versionsCount,
                                    })}
                                </Badge>
                            </div>
                        </TableCell>
                        <TableCell className="text-muted-foreground">
                            {dates.dateTime(deck.updatedAt, '-')}
                        </TableCell>
                        <TableCell>
                            <div className="flex justify-end gap-2">
                                {deck.can.view ? (
                                    <Button asChild variant="outline" size="sm">
                                        <Link href={flashcardsShow(deck.id)}>
                                            <Eye className="size-4" />
                                            {t('table.view')}
                                        </Link>
                                    </Button>
                                ) : null}
                                {deck.can.update ? (
                                    <Button asChild variant="outline" size="sm">
                                        <Link href={flashcardsEdit(deck.id)}>
                                            <Pencil className="size-4" />
                                            {t('table.edit')}
                                        </Link>
                                    </Button>
                                ) : null}
                            </div>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </LmsTableShell>
    );
}

function FlashcardTableFooter({
    decks,
    filters,
    onPageSizeChange,
}: {
    decks: FlashcardDeckPaginator;
    filters: FlashcardDeckFilters;
    onPageSizeChange: (perPage: number) => void;
}) {
    const { t } = useTranslation();
    const hasPrevious = Boolean(decks.links.previous);
    const hasNext = Boolean(decks.links.next);

    function visit(url: string | null) {
        if (!url) {
            return;
        }

        router.get(url, {}, { preserveScroll: true, preserveState: true });
    }

    return (
        <div className="flex flex-col gap-3 rounded-lg border bg-background p-3 text-sm text-muted-foreground lg:flex-row lg:items-center lg:justify-between">
            <div className="flex items-center gap-2">
                <Layers3 className="size-4" />
                {t('pagination.page', {
                    current: decks.meta.currentPage,
                    last: decks.meta.lastPage,
                })}
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <span>{t('pagination.rows_per_page')}</span>
                <Select
                    value={String(filters.perPage)}
                    onValueChange={(value) => onPageSizeChange(Number(value))}
                >
                    <SelectTrigger className="h-8 w-24">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {PAGE_SIZE_OPTIONS.map((size) => (
                            <SelectItem key={size} value={String(size)}>
                                {size}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Button
                    type="button"
                    size="icon"
                    variant="outline"
                    disabled={decks.meta.currentPage <= 1}
                    onClick={() =>
                        visit(
                            flashcardsIndex.url({
                                query: toFlashcardQuery({
                                    ...filters,
                                    page: 1,
                                }),
                            }),
                        )
                    }
                    aria-label={t('pagination.first')}
                >
                    <ChevronsLeft className="size-4" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="outline"
                    disabled={!hasPrevious}
                    onClick={() => visit(decks.links.previous)}
                    aria-label={t('actions.previous')}
                >
                    <ChevronLeft className="size-4" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="outline"
                    disabled={!hasNext}
                    onClick={() => visit(decks.links.next)}
                    aria-label={t('actions.next')}
                >
                    <ChevronRight className="size-4" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="outline"
                    disabled={decks.meta.currentPage >= decks.meta.lastPage}
                    onClick={() =>
                        visit(
                            flashcardsIndex.url({
                                query: toFlashcardQuery({
                                    ...filters,
                                    page: decks.meta.lastPage,
                                }),
                            }),
                        )
                    }
                    aria-label={t('pagination.last')}
                >
                    <ChevronsRight className="size-4" />
                </Button>
            </div>
        </div>
    );
}

function FilterSelect({
    onChange,
    options,
    value,
}: {
    value: string;
    options: Array<{ value: string; label: string }>;
    onChange: (value: string) => void;
}) {
    return (
        <Select
            value={value}
            onValueChange={(nextValue) => onChange(nextValue ?? '')}
        >
            <SelectTrigger className="h-9 w-full xl:w-44">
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

function toFlashcardQuery(
    filters: FlashcardDeckFilters & { page?: number },
): Record<string, string | number> {
    return {
        q: filters.q,
        status: filters.status,
        visibility: filters.visibility,
        structure: filters.structure,
        per_page: filters.perPage,
        ...(filters.page ? { page: filters.page } : {}),
    };
}
