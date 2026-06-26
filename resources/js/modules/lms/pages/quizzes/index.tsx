import { Head, Link, router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Eye,
    FileQuestion,
    Filter,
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
    create as quizzesCreate,
    edit as quizzesEdit,
    index as quizzesIndex,
    show as quizzesShow,
} from '@/routes/lms/quizzes';
import type {
    QuizFilters,
    QuizOptions,
    QuizPageCan,
    QuizPaginator,
    QuizSummary,
} from '@/modules/lms/types';
import type { FormEvent } from 'react';

type Props = {
    quizzes: QuizPaginator;
    filters: QuizFilters;
    options: QuizOptions;
    can: QuizPageCan;
};

const PAGE_SIZE_OPTIONS = [10, 20, 30, 40, 50, 100] as const;
const DEFAULT_PAGE_SIZE = 10;
const visibilityOptions = ['private', 'company', 'organization', 'public'];
const structureOptions = [
    'has_items',
    'missing_items',
    'has_sections',
    'missing_sections',
    'has_versions',
    'missing_versions',
];

export default function QuizIndex({ can, filters, options, quizzes }: Props) {
    const { t } = useTranslation();
    const [draftFilters, setDraftFilters] = useState(filters);
    const quizTypeOptions = options.quizTypes.map((type) => ({
        ...type,
        label: t(`quiz_types.${type.value}`, { fallback: type.label }),
    }));
    const quizTypeLabels = Object.fromEntries(
        quizTypeOptions.map((type) => [type.value, type.label]),
    );
    const resultLabel =
        quizzes.meta.total > 0
            ? t('filters.result_count', {
                  from: quizzes.meta.from ?? 0,
                  to: quizzes.meta.to ?? 0,
                  total: quizzes.meta.total,
              })
            : t('filters.no_results');

    function applyFilters(nextFilters: QuizFilters) {
        router.get(
            quizzesIndex.url({ query: toQuizQuery(nextFilters) }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    }

    function submitFilters(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        applyFilters(draftFilters);
    }

    function resetFilters() {
        const nextFilters: QuizFilters = {
            q: '',
            status: 'all',
            quizType: 'all',
            seriesId: 'all',
            visibility: 'all',
            structure: 'all',
            perPage: DEFAULT_PAGE_SIZE,
        };

        setDraftFilters(nextFilters);
        router.get(
            quizzesIndex.url(),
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
                    {can.createQuiz ? (
                        <Button asChild>
                            <Link href={quizzesCreate()}>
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
                                value={draftFilters.quizType}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_types'),
                                    },
                                    ...quizTypeOptions,
                                ]}
                                onChange={(quizType) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        quizType,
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
                                    ...visibilityOptions.map((visibility) => ({
                                        value: visibility,
                                        label: t(
                                            `visibility_options.${visibility}`,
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
                            <FilterSelect
                                value={draftFilters.seriesId}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_series'),
                                    },
                                    ...options.series,
                                ]}
                                onChange={(seriesId) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        seriesId,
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

                {quizzes.data.length === 0 ? (
                    <LmsEmptyState
                        title={t('empty.title')}
                        description={t('empty.description')}
                        action={
                            can.createQuiz ? (
                                <Button asChild>
                                    <Link href={quizzesCreate()}>
                                        <Plus className="size-4" />
                                        {t('actions.new')}
                                    </Link>
                                </Button>
                            ) : null
                        }
                    />
                ) : (
                    <QuizTable
                        quizTypeLabels={quizTypeLabels}
                        quizzes={quizzes.data}
                    />
                )}

                <QuizTableFooter
                    currentPage={quizzes.meta.currentPage}
                    filters={filters}
                    lastPage={quizzes.meta.lastPage}
                    next={quizzes.links.next}
                    previous={quizzes.links.previous}
                    resultLabel={resultLabel}
                    total={quizzes.meta.total}
                />
            </div>
        </>
    );
}

function toQuizQuery(filters: QuizFilters) {
    return {
        q: filters.q,
        status: filters.status,
        quiz_type: filters.quizType,
        series_id: filters.seriesId,
        visibility: filters.visibility,
        structure: filters.structure,
        per_page: filters.perPage,
    };
}

function FilterSelect({
    onChange,
    options,
    value,
}: {
    onChange: (value: string) => void;
    options: Array<{ value: string; label: string }>;
    value: string;
}) {
    return (
        <Select value={value} onValueChange={(next) => onChange(next ?? 'all')}>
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

function QuizTable({
    quizTypeLabels,
    quizzes,
}: {
    quizTypeLabels: Record<string, string>;
    quizzes: QuizSummary[];
}) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <LmsTableShell className="overflow-x-auto">
            <TableHeader>
                <TableRow>
                    <TableHead>{t('table.quiz')}</TableHead>
                    <TableHead>{t('table.status')}</TableHead>
                    <TableHead>{t('table.type')}</TableHead>
                    <TableHead>{t('table.visibility')}</TableHead>
                    <TableHead>{t('table.structure')}</TableHead>
                    <TableHead>{t('table.updated')}</TableHead>
                    <TableHead className="w-28 text-right">
                        {t('table.actions')}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {quizzes.map((quiz) => (
                    <TableRow key={quiz.id}>
                        <TableCell className="min-w-96">
                            <div className="flex min-w-0 items-start gap-3">
                                <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                                    <FileQuestion className="size-4" />
                                </span>
                                <div className="min-w-0">
                                    <Link
                                        href={quizzesShow(quiz.id)}
                                        className="block truncate font-medium text-foreground hover:underline"
                                    >
                                        {quiz.title}
                                    </Link>
                                    {quiz.description ? (
                                        <div className="line-clamp-1 text-xs text-muted-foreground">
                                            {quiz.description}
                                        </div>
                                    ) : null}
                                    {quiz.series.length > 0 ? (
                                        <div className="mt-2 flex max-w-md flex-wrap gap-1">
                                            {quiz.series.map((series) => (
                                                <Badge
                                                    key={series.value}
                                                    variant="secondary"
                                                    className="rounded-md"
                                                >
                                                    {series.label}
                                                </Badge>
                                            ))}
                                        </div>
                                    ) : null}
                                </div>
                            </div>
                        </TableCell>
                        <TableCell>
                            <LmsStatusBadge status={quiz.status} />
                        </TableCell>
                        <TableCell className="text-sm">
                            {quizTypeLabels[quiz.quizType] ??
                                humanizeKey(quiz.quizType)}
                        </TableCell>
                        <TableCell className="text-sm">
                            <Badge variant="outline" className="rounded-md">
                                {t(`visibility_options.${quiz.visibility}`, {
                                    fallback: humanizeKey(quiz.visibility),
                                })}
                            </Badge>
                        </TableCell>
                        <TableCell className="text-sm">
                            <div>
                                {t('table.sections', {
                                    count: quiz.sectionsCount,
                                })}{' '}
                                / {t('table.items', { count: quiz.itemsCount })}
                            </div>
                            <div className="text-xs text-muted-foreground">
                                {t('table.versions', {
                                    count: quiz.versionsCount,
                                })}
                            </div>
                        </TableCell>
                        <TableCell className="text-sm text-muted-foreground">
                            {dates.dateTime(quiz.updatedAt)}
                        </TableCell>
                        <TableCell>
                            <div className="flex justify-end gap-1">
                                <Button asChild size="icon" variant="ghost">
                                    <Link href={quizzesShow(quiz.id)}>
                                        <Eye className="size-4" />
                                        <span className="sr-only">
                                            {t('table.view')}
                                        </span>
                                    </Link>
                                </Button>
                                {quiz.can.update ? (
                                    <Button asChild size="icon" variant="ghost">
                                        <Link href={quizzesEdit(quiz.id)}>
                                            <Pencil className="size-4" />
                                            <span className="sr-only">
                                                {t('table.edit')}
                                            </span>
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

function QuizTableFooter({
    currentPage,
    filters,
    lastPage,
    next,
    previous,
    resultLabel,
    total,
}: {
    currentPage: number;
    filters: QuizFilters;
    lastPage: number;
    next: string | null;
    previous: string | null;
    resultLabel: string;
    total: number;
}) {
    const { t } = useTranslation();

    if (total === 0) {
        return null;
    }

    function changePageSize(value: string | null) {
        if (value === null) {
            return;
        }

        router.get(
            quizzesIndex.url({
                query: {
                    ...toQuizQuery(filters),
                    page: 1,
                    per_page: Number(value),
                },
            }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    }

    return (
        <div className="flex items-center justify-between px-4">
            <div className="hidden flex-1 text-sm text-muted-foreground lg:flex">
                {resultLabel}
            </div>
            <div className="flex w-full flex-wrap items-center gap-3 lg:w-fit lg:flex-nowrap lg:gap-8">
                <div className="flex items-center gap-2">
                    <label
                        htmlFor="quiz-rows-per-page"
                        className="hidden text-sm font-medium sm:inline"
                    >
                        {t('pagination.rows_per_page')}
                    </label>
                    <Select
                        value={`${filters.perPage}`}
                        onValueChange={changePageSize}
                    >
                        <SelectTrigger
                            size="sm"
                            className="w-20"
                            id="quiz-rows-per-page"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {PAGE_SIZE_OPTIONS.map((size) => (
                                <SelectItem key={size} value={`${size}`}>
                                    {size}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <div className="flex w-fit items-center justify-center text-sm font-medium">
                    {t('pagination.page', {
                        current: currentPage,
                        last: lastPage,
                    })}
                </div>
                <div className="ml-auto flex items-center gap-2 lg:ml-0">
                    <Button
                        asChild
                        variant="outline"
                        size="icon-sm"
                        className={
                            currentPage === 1
                                ? 'pointer-events-none opacity-50'
                                : ''
                        }
                    >
                        <Link
                            href={quizzesIndex.url({
                                query: { ...toQuizQuery(filters), page: 1 },
                            })}
                        >
                            <ChevronsLeft className="size-4" />
                            <span className="sr-only">
                                {t('pagination.first')}
                            </span>
                        </Link>
                    </Button>
                    <Button
                        asChild={Boolean(previous)}
                        variant="outline"
                        size="icon-sm"
                        disabled={!previous}
                    >
                        {previous ? (
                            <Link href={previous}>
                                <ChevronLeft className="size-4" />
                                <span className="sr-only">
                                    {t('actions.previous')}
                                </span>
                            </Link>
                        ) : (
                            <span>
                                <ChevronLeft className="size-4" />
                            </span>
                        )}
                    </Button>
                    <Button
                        asChild={Boolean(next)}
                        variant="outline"
                        size="icon-sm"
                        disabled={!next}
                    >
                        {next ? (
                            <Link href={next}>
                                <ChevronRight className="size-4" />
                                <span className="sr-only">
                                    {t('actions.next')}
                                </span>
                            </Link>
                        ) : (
                            <span>
                                <ChevronRight className="size-4" />
                            </span>
                        )}
                    </Button>
                    <Button
                        asChild
                        variant="outline"
                        size="icon-sm"
                        className={
                            currentPage === lastPage
                                ? 'pointer-events-none opacity-50'
                                : ''
                        }
                    >
                        <Link
                            href={quizzesIndex.url({
                                query: {
                                    ...toQuizQuery(filters),
                                    page: lastPage,
                                },
                            })}
                        >
                            <ChevronsRight className="size-4" />
                            <span className="sr-only">
                                {t('pagination.last')}
                            </span>
                        </Link>
                    </Button>
                </div>
            </div>
        </div>
    );
}

function humanizeKey(value: string) {
    return value
        .split('_')
        .filter(Boolean)
        .map((part, index) =>
            index === 0 ? part.charAt(0).toUpperCase() + part.slice(1) : part,
        )
        .join(' ');
}
