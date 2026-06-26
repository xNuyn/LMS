import { Head, Link, router } from '@inertiajs/react';
import {
    BookOpenCheck,
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Filter,
    MoreHorizontal,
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
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import { cn } from '@/shared/lib/utils';
import { dashboard as lmsDashboard } from '@/routes/lms';
import {
    create as coursesCreate,
    edit as coursesEdit,
    index as coursesIndex,
    show as coursesShow,
} from '@/routes/lms/courses';
import type {
    CourseFilters,
    CourseOptions,
    CoursePageCan,
    CoursePaginator,
    CourseStats,
    CourseSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { FormEvent } from 'react';

type Props = {
    courses: CoursePaginator;
    filters: CourseFilters;
    options: CourseOptions;
    stats: CourseStats;
    can: CoursePageCan;
};

const PAGE_SIZE_OPTIONS = [10, 20, 30, 40, 50, 100] as const;
const DEFAULT_PAGE_SIZE = 10;

export default function CourseIndex({
    can,
    courses,
    filters,
    options,
    stats,
}: Props) {
    const { t } = useTranslation();
    const [draftFilters, setDraftFilters] = useState(filters);
    const resultLabel =
        courses.meta.total > 0
            ? t('filters.result_count', {
                  from: courses.meta.from ?? 0,
                  to: courses.meta.to ?? 0,
                  total: courses.meta.total,
              })
            : t('filters.no_results');
    const statusSummaries = [
        { key: 'total', value: 'all', count: stats.total },
        { key: 'draft', value: 'draft', count: stats.draft },
        { key: 'published', value: 'published', count: stats.published },
        { key: 'archived', value: 'archived', count: stats.archived },
    ] as const;

    function applyFilters(nextFilters: CourseFilters) {
        router.get(
            coursesIndex.url({ query: toCourseQuery(nextFilters) }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    }

    function submitFilters(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        applyFilters(draftFilters);
    }

    function resetFilters() {
        const nextFilters: CourseFilters = {
            q: '',
            status: 'all',
            language: 'all',
            difficulty: 'all',
            perPage: DEFAULT_PAGE_SIZE,
        };

        setDraftFilters(nextFilters);
        router.get(
            coursesIndex.url(),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    }

    function selectStatus(status: string) {
        const nextFilters = { ...draftFilters, status };

        setDraftFilters(nextFilters);
        applyFilters(nextFilters);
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
                    {can.createCourse ? (
                        <Button asChild>
                            <Link href={coursesCreate()}>
                                <Plus className="size-4" />
                                {t('actions.new')}
                            </Link>
                        </Button>
                    ) : null}
                </div>

                <div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                    {statusSummaries.map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => selectStatus(item.value)}
                            className={cn(
                                'flex items-center justify-between gap-3 rounded-lg border bg-background px-3 py-2 text-left transition-colors hover:bg-muted/60',
                                draftFilters.status === item.value &&
                                    'border-primary/50 bg-primary/5 text-primary',
                            )}
                        >
                            <span className="truncate text-xs text-muted-foreground capitalize">
                                {t(`stats.${item.key}`)}
                            </span>
                            <span className="text-base font-semibold">
                                {item.count}
                            </span>
                        </button>
                    ))}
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
                                value={draftFilters.language}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_languages'),
                                    },
                                    ...options.languages,
                                ]}
                                onChange={(language) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        language,
                                    }))
                                }
                            />
                            <FilterSelect
                                value={draftFilters.difficulty}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('filters.all_difficulties'),
                                    },
                                    ...options.difficulties,
                                ]}
                                onChange={(difficulty) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        difficulty,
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

                {courses.data.length === 0 ? (
                    <LmsEmptyState
                        title={t('empty.title')}
                        description={t('empty.description')}
                        action={
                            can.createCourse ? (
                                <Button asChild>
                                    <Link href={coursesCreate()}>
                                        <Plus className="size-4" />
                                        {t('actions.new')}
                                    </Link>
                                </Button>
                            ) : null
                        }
                    />
                ) : (
                    <CourseTable courses={courses.data} />
                )}

                <CourseTableFooter
                    currentPage={courses.meta.currentPage}
                    filters={filters}
                    lastPage={courses.meta.lastPage}
                    next={courses.links.next}
                    previous={courses.links.previous}
                    resultLabel={resultLabel}
                    total={courses.meta.total}
                />
            </div>
        </>
    );
}

function toCourseQuery(filters: CourseFilters) {
    return {
        q: filters.q,
        status: filters.status,
        language: filters.language,
        difficulty: filters.difficulty,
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

function CourseTable({ courses }: { courses: CourseSummary[] }) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <LmsTableShell className="overflow-x-auto">
            <TableHeader className="sticky top-0 z-10 bg-muted">
                <TableRow>
                    <TableHead>{t('table.course')}</TableHead>
                    <TableHead>{t('table.status')}</TableHead>
                    <TableHead>{t('table.level')}</TableHead>
                    <TableHead>{t('table.structure')}</TableHead>
                    <TableHead>{t('table.updated')}</TableHead>
                    <TableHead className="text-right">
                        {t('table.actions')}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {courses.map((course) => (
                    <TableRow key={course.id}>
                        <TableCell className="min-w-96">
                            <div className="flex min-w-0 items-start gap-3">
                                <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                                    <BookOpenCheck className="size-4" />
                                </span>
                                <div className="min-w-0">
                                    <Link
                                        href={coursesShow(course.id)}
                                        className="block truncate font-medium text-foreground hover:underline"
                                    >
                                        {course.title}
                                    </Link>
                                    {course.subtitle ? (
                                        <div className="line-clamp-1 text-xs text-muted-foreground">
                                            {course.subtitle}
                                        </div>
                                    ) : (
                                        <div className="truncate text-xs text-muted-foreground">
                                            {course.slug}
                                        </div>
                                    )}
                                </div>
                            </div>
                        </TableCell>
                        <TableCell>
                            <LmsStatusBadge status={course.status} />
                        </TableCell>
                        <TableCell className="min-w-40">
                            <div className="flex flex-wrap gap-1">
                                {course.language ? (
                                    <Badge
                                        variant="outline"
                                        className="rounded-md"
                                    >
                                        {course.language.toUpperCase()}
                                    </Badge>
                                ) : null}
                                {course.difficulty ? (
                                    <Badge
                                        variant="secondary"
                                        className="rounded-md"
                                    >
                                        {humanizeKey(course.difficulty)}
                                    </Badge>
                                ) : null}
                            </div>
                        </TableCell>
                        <TableCell className="min-w-48 text-sm">
                            <div>
                                {t('table.modules', {
                                    count: course.modulesCount,
                                })}{' '}
                                /{' '}
                                {t('table.lessons', {
                                    count: course.lessonsCount,
                                })}
                            </div>
                            <div className="text-xs text-muted-foreground">
                                {t('table.revisions', {
                                    count: course.revisionsCount,
                                })}
                            </div>
                        </TableCell>
                        <TableCell className="min-w-40 text-sm text-muted-foreground">
                            {dates.dateTime(course.updatedAt)}
                        </TableCell>
                        <TableCell>
                            <div className="flex justify-end">
                                <CourseActionsMenu course={course} />
                            </div>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </LmsTableShell>
    );
}

function CourseActionsMenu({ course }: { course: CourseSummary }) {
    const { t } = useTranslation();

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
                    <Link href={coursesShow(course.id)}>{t('table.view')}</Link>
                </DropdownMenuItem>
                {course.can.update ? (
                    <DropdownMenuItem asChild>
                        <Link href={coursesEdit(course.id)}>
                            {t('table.edit')}
                        </Link>
                    </DropdownMenuItem>
                ) : null}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function CourseTableFooter({
    currentPage,
    filters,
    lastPage,
    next,
    previous,
    resultLabel,
    total,
}: {
    currentPage: number;
    filters: CourseFilters;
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
            coursesIndex.url({
                query: {
                    ...toCourseQuery(filters),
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
                        htmlFor="course-rows-per-page"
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
                            id="course-rows-per-page"
                        >
                            <SelectValue />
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
                                href={coursesIndex.url({
                                    query: {
                                        ...toCourseQuery(filters),
                                        page: 1,
                                    },
                                })}
                            >
                                <span className="sr-only">
                                    {t('pagination.first')}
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
                                href={coursesIndex.url({
                                    query: {
                                        ...toCourseQuery(filters),
                                        page: lastPage,
                                    },
                                })}
                            >
                                <span className="sr-only">
                                    {t('pagination.last')}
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

function humanizeKey(value: string) {
    return value
        .split('_')
        .filter(Boolean)
        .map((part, index) =>
            index === 0 ? part.charAt(0).toUpperCase() + part.slice(1) : part,
        )
        .join(' ');
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
    {
        title: 'Courses',
        href: coursesIndex(),
    },
];

CourseIndex.layout = {
    breadcrumbs,
};
