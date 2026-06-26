import { Head, Link, router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    FileUp,
    Filter,
    GitCompare,
    MoreHorizontal,
    Plus,
    RotateCcw,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import { LmsEmptyState, LmsStatusBadge } from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/shared/components/ui/dropdown-menu';
import { Input } from '@/shared/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    create as questionsCreate,
    edit as questionsEdit,
    importMethod as questionsImport,
    index as questionsIndex,
    show as questionsShow,
    taxonomy as questionsTaxonomy,
} from '@/routes/lms/question-bank';
import type {
    QuestionFilters,
    QuestionOptions,
    QuestionPageCan,
    QuestionPaginator,
    QuestionSummary,
} from '@/modules/lms/types';
import type { FormEvent } from 'react';

type Props = {
    questions: QuestionPaginator;
    filters: QuestionFilters;
    options: QuestionOptions;
    can: QuestionPageCan;
};

const PAGE_SIZE_OPTIONS = [10, 20, 30, 40, 50, 100] as const;
const DEFAULT_PAGE_SIZE = 10;

export default function QuestionBankIndex({
    can,
    filters,
    options,
    questions,
}: Props) {
    const { t } = useTranslation();
    const [draftFilters, setDraftFilters] = useState(filters);
    const questionTypeOptions = options.questionTypes.map((type) => ({
        ...type,
        label: t(`question_types.${type.value}`, { fallback: type.label }),
    }));
    const questionTypeLabels = Object.fromEntries(
        questionTypeOptions.map((type) => [type.value, type.label]),
    );
    const resultLabel =
        questions.meta.total > 0
            ? t('filters.result_count', {
                  from: questions.meta.from ?? 0,
                  to: questions.meta.to ?? 0,
                  total: questions.meta.total,
              })
            : t('filters.no_results');

    function applyFilters(nextFilters: QuestionFilters) {
        router.get(
            questionsIndex.url({ query: toQuestionQuery(nextFilters) }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    }

    function submitFilters(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        applyFilters(draftFilters);
    }

    function resetFilters() {
        const nextFilters: QuestionFilters = {
            q: '',
            status: 'all',
            questionType: 'all',
            subjectId: 'all',
            levelId: 'all',
            topicId: 'all',
            seriesId: 'all',
            perPage: DEFAULT_PAGE_SIZE,
        };

        setDraftFilters(nextFilters);
        router.get(
            questionsIndex.url(),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title={t('head')} />
            <div className="@container/main flex flex-1 flex-col gap-5 p-4 md:p-6">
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
                    {can.createQuestion ? (
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline">
                                <Link href={questionsImport()}>
                                    <FileUp className="size-4" />
                                    {t('actions.import')}
                                </Link>
                            </Button>
                            <Button asChild variant="outline">
                                <Link href={questionsTaxonomy()}>
                                    <GitCompare className="size-4" />
                                    {t('actions.taxonomy')}
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href={questionsCreate()}>
                                    <Plus className="size-4" />
                                    {t('actions.new')}
                                </Link>
                            </Button>
                        </div>
                    ) : null}
                </div>

                <form
                    onSubmit={submitFilters}
                    className="rounded-lg border bg-card/70 p-3"
                >
                    <div className="flex flex-col gap-3 xl:flex-row xl:items-center">
                        <div className="relative min-w-0 flex-1">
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
                                value={draftFilters.questionType}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_types'),
                                    },
                                    ...questionTypeOptions,
                                ]}
                                onChange={(questionType) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        questionType,
                                    }))
                                }
                            />
                            <FilterSelect
                                value={draftFilters.subjectId}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_subjects'),
                                    },
                                    ...options.subjects,
                                ]}
                                onChange={(subjectId) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        subjectId,
                                    }))
                                }
                            />
                            <FilterSelect
                                value={draftFilters.levelId}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_levels'),
                                    },
                                    ...options.levels,
                                ]}
                                onChange={(levelId) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        levelId,
                                    }))
                                }
                            />
                            <FilterSelect
                                value={draftFilters.topicId}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_topics'),
                                    },
                                    ...options.topics,
                                ]}
                                onChange={(topicId) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        topicId,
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

                {questions.data.length === 0 ? (
                    <LmsEmptyState
                        title={t('empty.title')}
                        description={t('empty.description')}
                    />
                ) : (
                    <QuestionTable
                        questionTypeLabels={questionTypeLabels}
                        questions={questions.data}
                    />
                )}

                <QuestionTableFooter
                    currentPage={questions.meta.currentPage}
                    filters={filters}
                    lastPage={questions.meta.lastPage}
                    next={questions.links.next}
                    previous={questions.links.previous}
                    resultLabel={resultLabel}
                    total={questions.meta.total}
                />
            </div>
        </>
    );
}

function toQuestionQuery(filters: QuestionFilters) {
    return {
        q: filters.q,
        status: filters.status,
        question_type: filters.questionType,
        subject_id: filters.subjectId,
        level_id: filters.levelId,
        topic_id: filters.topicId,
        series_id: filters.seriesId,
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

function QuestionTable({
    questionTypeLabels,
    questions,
}: {
    questionTypeLabels: Record<string, string>;
    questions: QuestionSummary[];
}) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <div className="relative flex flex-col gap-4 overflow-auto">
            <div className="overflow-hidden rounded-lg border bg-card">
                <div className="overflow-x-auto">
                    <Table>
                        <TableHeader className="sticky top-0 z-10 bg-muted">
                            <TableRow>
                                <TableHead>{t('table.question')}</TableHead>
                                <TableHead>{t('table.status')}</TableHead>
                                <TableHead>{t('table.taxonomy')}</TableHead>
                                <TableHead>{t('table.points')}</TableHead>
                                <TableHead>{t('table.updated')}</TableHead>
                                <TableHead className="text-right">
                                    {t('table.actions')}
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {questions.map((question) => (
                                <TableRow key={question.id}>
                                    <TableCell className="min-w-96">
                                        <div className="space-y-1">
                                            <Link
                                                href={questionsShow(
                                                    question.id,
                                                )}
                                                className="line-clamp-2 font-medium text-foreground hover:underline"
                                            >
                                                {question.promptMd}
                                            </Link>
                                            <div className="line-clamp-1 text-xs text-muted-foreground">
                                                {questionTypeLabels[
                                                    question.questionType
                                                ] ??
                                                    humanizeKey(
                                                        question.questionType,
                                                    )}{' '}
                                                ·{' '}
                                                {versionCountLabel(
                                                    question.versionsCount,
                                                    t,
                                                )}
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <LmsStatusBadge
                                            status={question.status}
                                        />
                                    </TableCell>
                                    <TableCell className="min-w-56 text-sm text-muted-foreground">
                                        {[
                                            question.subject,
                                            question.level,
                                            question.topic,
                                        ]
                                            .filter(Boolean)
                                            .join(' / ') || '-'}
                                    </TableCell>
                                    <TableCell>{question.points}</TableCell>
                                    <TableCell className="min-w-40 text-sm text-muted-foreground">
                                        {dates.dateTime(question.updatedAt)}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex justify-end">
                                            <QuestionActionsMenu
                                                question={question}
                                                t={t}
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </div>
    );
}

function versionCountLabel(
    count: number,
    t: (key: string, replacements?: Record<string, string | number>) => string,
) {
    return t(count === 1 ? 'table.version' : 'table.versions', { count });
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

function QuestionActionsMenu({
    question,
    t,
}: {
    question: QuestionSummary;
    t: (key: string, replacements?: Record<string, string | number>) => string;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button type="button" variant="outline" size="icon-sm">
                    <MoreHorizontal className="size-4" />
                    <span className="sr-only">{t('table.actions')}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem asChild>
                    <Link href={questionsShow(question.id)}>
                        {t('table.view')}
                    </Link>
                </DropdownMenuItem>
                {question.can.update ? (
                    <DropdownMenuItem asChild>
                        <Link href={questionsEdit(question.id)}>
                            {t('table.edit')}
                        </Link>
                    </DropdownMenuItem>
                ) : null}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function QuestionTableFooter({
    currentPage,
    filters,
    lastPage,
    next,
    previous,
    resultLabel,
    total,
}: {
    currentPage: number;
    filters: QuestionFilters;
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
            questionsIndex.url({
                query: {
                    ...toQuestionQuery(filters),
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
                        htmlFor="question-bank-rows-per-page"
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
                            id="question-bank-rows-per-page"
                        >
                            <SelectValue placeholder={filters.perPage} />
                        </SelectTrigger>
                        <SelectContent side="top">
                            {PAGE_SIZE_OPTIONS.map((pageSize) => (
                                <SelectItem
                                    key={pageSize}
                                    value={`${pageSize}`}
                                >
                                    {pageSize}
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
                        asChild={currentPage > 1}
                        variant="outline"
                        className="hidden h-8 w-8 p-0 lg:flex"
                        disabled={currentPage <= 1}
                    >
                        {currentPage > 1 ? (
                            <Link
                                href={questionsIndex.url({
                                    query: {
                                        ...toQuestionQuery(filters),
                                        page: 1,
                                    },
                                })}
                            >
                                <span className="sr-only">
                                    {t('actions.previous')}
                                </span>
                                <ChevronsLeft className="size-4" />
                            </Link>
                        ) : (
                            <span>
                                <ChevronsLeft className="size-4" />
                            </span>
                        )}
                    </Button>
                    <Button
                        asChild={Boolean(previous)}
                        variant="outline"
                        className="size-8"
                        size="icon"
                        disabled={!previous}
                    >
                        {previous ? (
                            <Link href={previous}>
                                <span className="sr-only">
                                    {t('actions.previous')}
                                </span>
                                <ChevronLeft className="size-4" />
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
                        className="size-8"
                        size="icon"
                        disabled={!next}
                    >
                        {next ? (
                            <Link href={next}>
                                <span className="sr-only">
                                    {t('actions.next')}
                                </span>
                                <ChevronRight className="size-4" />
                            </Link>
                        ) : (
                            <span>
                                <ChevronRight className="size-4" />
                            </span>
                        )}
                    </Button>
                    <Button
                        asChild={currentPage < lastPage}
                        variant="outline"
                        className="hidden size-8 lg:flex"
                        size="icon"
                        disabled={currentPage >= lastPage}
                    >
                        {currentPage < lastPage ? (
                            <Link
                                href={questionsIndex.url({
                                    query: {
                                        ...toQuestionQuery(filters),
                                        page: lastPage,
                                    },
                                })}
                            >
                                <span className="sr-only">
                                    {t('actions.next')}
                                </span>
                                <ChevronsRight className="size-4" />
                            </Link>
                        ) : (
                            <span>
                                <ChevronsRight className="size-4" />
                            </span>
                        )}
                    </Button>
                </div>
            </div>
        </div>
    );
}
