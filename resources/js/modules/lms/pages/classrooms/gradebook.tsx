import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    ChevronLeft,
    ChevronRight,
    FileQuestion,
    Filter,
    Search,
} from 'lucide-react';
import { useMemo, useState } from 'react';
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
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { dashboard as lmsDashboard } from '@/routes/lms';
import { show as classroomsShow } from '@/routes/lms/classrooms';
import { index as classroomAssignmentsIndex } from '@/routes/lms/classrooms/assignments';
import { index as gradebookIndex } from '@/routes/lms/classrooms/gradebook';
import type {
    ClassroomGradebookFilters,
    ClassroomGradebookFilter,
    ClassroomGradebookPagination,
    ClassroomGradebookRow,
    ClassroomGradebookSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { FormEvent } from 'react';

type Props = {
    classroom: {
        id: string;
        name: string;
        code: string;
        status: string;
        startsAt: string | null;
        endsAt: string | null;
        availability: {
            status: 'ended' | 'open' | 'upcoming';
            startsAt: string | null;
            endsAt: string | null;
        };
    };
    filters: ClassroomGradebookFilters;
    grades: ClassroomGradebookRow[];
    pagination: ClassroomGradebookPagination;
    summary: ClassroomGradebookSummary;
};

const filters: ClassroomGradebookFilter[] = [
    'needs_review',
    'resubmitted',
    'needs_revision',
    'graded',
    'missing',
    'all',
];

const perPageOptions = [15, 25, 50, 100] as const;

const statusTones: Record<
    string,
    Parameters<typeof LmsStatusBadge>[0]['tone']
> = {
    closed: 'neutral',
    graded: 'success',
    late: 'danger',
    missing: 'danger',
    needs_revision: 'warning',
    not_started: 'neutral',
    quiz_result_available: 'success',
    resubmitted: 'warning',
    returned: 'info',
    submitted: 'info',
};

export default function ClassroomGradebook({
    classroom,
    filters: currentFilters,
    grades,
    pagination,
    summary,
}: Props) {
    const { locale, t } = useTranslation();
    const [search, setSearch] = useState(currentFilters.search ?? '');
    const hasAssignments = currentFilters.assignments.length > 0;
    const hasLearners = currentFilters.learners.length > 0;
    const activeFilter = currentFilters.tab;
    const hasFilter =
        Boolean(currentFilters.assignment_id) ||
        Boolean(currentFilters.learner_id) ||
        Boolean(currentFilters.search);
    const pageSummary = useMemo(
        () =>
            pagination.from === null || pagination.to === null
                ? t('pagination.empty')
                : t('pagination.summary', {
                      from: pagination.from,
                      to: pagination.to,
                      total: pagination.total,
                  }),
        [pagination.from, pagination.to, pagination.total, t],
    );

    const visit = (updates: Partial<GradebookQuery>) => {
        router.get(
            gradebookIndex.url(classroom.id, {
                query: cleanGradebookQuery({
                    assignment_id: currentFilters.assignment_id,
                    learner_id: currentFilters.learner_id,
                    page: currentFilters.page,
                    per_page: currentFilters.per_page,
                    search: currentFilters.search,
                    tab: currentFilters.tab,
                    ...updates,
                }),
            }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    };

    const applySearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        visit({ page: 1, search });
    };

    const resetFilters = () => {
        setSearch('');
        visit({
            assignment_id: null,
            learner_id: null,
            page: 1,
            search: null,
            tab: null,
        });
    };

    return (
        <>
            <Head title={t('head', { name: classroom.name })} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {t('badge')}
                            </Badge>
                            <LmsStatusBadge status={classroom.status} />
                        </div>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {t('title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('description')}
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={classroomsShow(classroom.id)}>
                            <ArrowLeft className="size-4" />
                            {t('actions.back')}
                        </Link>
                    </Button>
                </div>

                {classroom.availability.status !== 'open' ||
                !hasAssignments ||
                !hasLearners ? (
                    <div className="rounded-lg border bg-muted/30 p-4">
                        <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div className="space-y-1">
                                <div className="text-sm font-medium">
                                    {gradebookContextTitle(
                                        classroom,
                                        hasAssignments,
                                        hasLearners,
                                        t,
                                    )}
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {gradebookContextMessage(
                                        classroom,
                                        hasAssignments,
                                        hasLearners,
                                        locale,
                                        t,
                                    )}
                                </p>
                            </div>
                            {!hasAssignments ? (
                                <Button asChild size="sm" variant="outline">
                                    <Link
                                        href={classroomAssignmentsIndex(
                                            classroom.id,
                                        )}
                                    >
                                        {t('actions.manage_assignments')}
                                    </Link>
                                </Button>
                            ) : null}
                        </div>
                    </div>
                ) : null}

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    <SummaryCard
                        label={t('summary.pending_review')}
                        value={summary.pendingReview}
                    />
                    <SummaryCard
                        label={t('summary.resubmitted')}
                        value={summary.resubmitted}
                    />
                    <SummaryCard
                        label={t('summary.needs_revision')}
                        value={summary.needsRevision}
                    />
                    <SummaryCard
                        label={t('summary.missing')}
                        value={summary.missing}
                    />
                    <SummaryCard
                        label={t('summary.graded')}
                        value={summary.graded}
                    />
                </div>

                <div className="rounded-lg border bg-card p-3">
                    <form
                        className="grid gap-3 lg:grid-cols-[minmax(16rem,1fr)_minmax(12rem,16rem)_minmax(12rem,16rem)_auto]"
                        onSubmit={applySearch}
                    >
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder={t('filters.search_placeholder')}
                                className="pl-9"
                            />
                        </div>
                        <Select
                            value={currentFilters.assignment_id ?? 'all'}
                            onValueChange={(value) =>
                                visit({
                                    assignment_id:
                                        value === 'all' ? null : value,
                                    page: 1,
                                })
                            }
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    {t('filters.all_assignments')}
                                </SelectItem>
                                {currentFilters.assignments.map(
                                    (assignment) => (
                                        <SelectItem
                                            key={assignment.id}
                                            value={assignment.id}
                                        >
                                            {assignment.title}
                                        </SelectItem>
                                    ),
                                )}
                            </SelectContent>
                        </Select>
                        <Select
                            value={currentFilters.learner_id ?? 'all'}
                            onValueChange={(value) =>
                                visit({
                                    learner_id: value === 'all' ? null : value,
                                    page: 1,
                                })
                            }
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    {t('filters.all_learners')}
                                </SelectItem>
                                {currentFilters.learners.map((learner) => (
                                    <SelectItem
                                        key={learner.id}
                                        value={learner.id}
                                    >
                                        {learner.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <div className="flex gap-2">
                            <Button type="submit" variant="outline">
                                <Filter className="size-4" />
                                {t('filters.apply')}
                            </Button>
                            {hasFilter ? (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={resetFilters}
                                >
                                    {t('filters.reset')}
                                </Button>
                            ) : null}
                        </div>
                    </form>
                </div>

                <div className="flex flex-wrap gap-2">
                    {filters.map((filter) => (
                        <Button
                            key={filter}
                            type="button"
                            size="sm"
                            variant={
                                activeFilter === filter ? 'default' : 'outline'
                            }
                            onClick={() => visit({ page: 1, tab: filter })}
                        >
                            {t(`filters.${filter}`)}
                            <Badge
                                variant="secondary"
                                className="ml-1 rounded-md"
                            >
                                {filterCount(summary, filter)}
                            </Badge>
                        </Button>
                    ))}
                </div>

                {summary.all === 0 ? (
                    <LmsEmptyState
                        title={emptyTitle(
                            hasAssignments,
                            hasLearners,
                            hasFilter,
                            t,
                        )}
                        description={emptyDescription(
                            hasAssignments,
                            hasLearners,
                            hasFilter,
                            t,
                        )}
                    />
                ) : pagination.total === 0 ? (
                    <LmsEmptyState
                        title={t(`empty.filters.${activeFilter}`)}
                        description={t(`empty.filters.${activeFilter}`)}
                    />
                ) : (
                    <div className="space-y-3">
                        <LmsTableShell>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>
                                        {t('table.assignment')}
                                    </TableHead>
                                    <TableHead>{t('table.learner')}</TableHead>
                                    <TableHead>
                                        {t('table.submission')}
                                    </TableHead>
                                    <TableHead>{t('table.status')}</TableHead>
                                    <TableHead>{t('table.score')}</TableHead>
                                    <TableHead>
                                        {t('table.feedback')}
                                    </TableHead>
                                    <TableHead className="text-right">
                                        {t('table.actions')}
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {grades.map((grade) => (
                                    <GradeRow
                                        key={grade.id}
                                        grade={grade}
                                        locale={locale}
                                        t={t}
                                    />
                                ))}
                            </TableBody>
                        </LmsTableShell>
                        <div className="flex flex-col gap-3 rounded-lg border bg-card px-3 py-2 text-sm text-muted-foreground md:flex-row md:items-center md:justify-between">
                            <span>{pageSummary}</span>
                            <div className="flex flex-wrap items-center gap-2">
                                <span>{t('pagination.rows_per_page')}</span>
                                <Select
                                    value={String(currentFilters.per_page)}
                                    onValueChange={(value) =>
                                        visit({
                                            page: 1,
                                            per_page: Number(value),
                                        })
                                    }
                                >
                                    <SelectTrigger size="sm">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {perPageOptions.map((value) => (
                                            <SelectItem
                                                key={value}
                                                value={String(value)}
                                            >
                                                {value}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    disabled={pagination.previousPage === null}
                                    onClick={() =>
                                        pagination.previousPage
                                            ? visit({
                                                  page: pagination.previousPage,
                                              })
                                            : undefined
                                    }
                                >
                                    <ChevronLeft className="size-4" />
                                    {t('pagination.previous')}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    disabled={pagination.nextPage === null}
                                    onClick={() =>
                                        pagination.nextPage
                                            ? visit({
                                                  page: pagination.nextPage,
                                              })
                                            : undefined
                                    }
                                >
                                    {t('pagination.next')}
                                    <ChevronRight className="size-4" />
                                </Button>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

function SummaryCard({ label, value }: { label: string; value: number }) {
    return (
        <div className="rounded-lg border bg-card px-4 py-3">
            <div className="text-sm text-muted-foreground">{label}</div>
            <div className="mt-1 text-2xl font-semibold tracking-normal">
                {value}
            </div>
        </div>
    );
}

type GradebookQuery = {
    assignment_id: string | null;
    learner_id: string | null;
    page: number;
    per_page: number;
    search: string | null;
    tab: ClassroomGradebookFilter | null;
};

function cleanGradebookQuery(
    query: Partial<GradebookQuery>,
): Record<string, number | string> {
    return Object.entries(query).reduce<Record<string, number | string>>(
        (clean, [key, value]) => {
            if (value === null || value === undefined || value === '') {
                return clean;
            }

            clean[key] = value;

            return clean;
        },
        {},
    );
}

function gradebookContextMessage(
    classroom: Props['classroom'],
    hasAssignments: boolean,
    hasLearners: boolean,
    locale: string,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    if (
        classroom.availability.status === 'upcoming' &&
        classroom.availability.startsAt
    ) {
        return t('availability.upcoming.message', {
            date: formatDateTime(classroom.availability.startsAt, locale),
        });
    }

    if (
        classroom.availability.status === 'ended' &&
        classroom.availability.endsAt
    ) {
        return t('availability.ended.message', {
            date: formatDateTime(classroom.availability.endsAt, locale),
        });
    }

    if (!hasLearners) {
        return t('context.no_learners');
    }

    if (!hasAssignments) {
        return t('context.no_assignments');
    }

    return t('availability.open.message');
}

function gradebookContextTitle(
    classroom: Props['classroom'],
    hasAssignments: boolean,
    hasLearners: boolean,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    if (classroom.availability.status !== 'open') {
        return t(`availability.${classroom.availability.status}.title`);
    }

    if (!hasLearners) {
        return t('empty.no_learners.title');
    }

    if (!hasAssignments) {
        return t('empty.no_assignments.title');
    }

    return t('availability.open.title');
}

function emptyTitle(
    hasAssignments: boolean,
    hasLearners: boolean,
    hasFilter: boolean,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    if (!hasLearners) {
        return t('empty.no_learners.title');
    }

    if (!hasAssignments) {
        return t('empty.no_assignments.title');
    }

    if (hasFilter) {
        return t('empty.no_results.title');
    }

    return t('empty.grades');
}

function emptyDescription(
    hasAssignments: boolean,
    hasLearners: boolean,
    hasFilter: boolean,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    if (!hasLearners) {
        return t('empty.no_learners.description');
    }

    if (!hasAssignments) {
        return t('empty.no_assignments.description');
    }

    if (hasFilter) {
        return t('empty.no_results.description');
    }

    return t('empty.filters.all');
}

function GradeRow({
    grade,
    locale,
    t,
}: {
    grade: ClassroomGradebookRow;
    locale: string;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    return (
        <TableRow>
            <TableCell>
                <div className="font-medium">
                    {grade.assignmentTitle ?? t('values.empty')}
                </div>
                <div className="mt-1 flex flex-wrap gap-2 text-xs text-muted-foreground">
                    <span>{t(`item_types.${grade.itemType}`)}</span>
                    {grade.dueAt ? (
                        <span>
                            {t('table.due')}{' '}
                            {formatDateTime(grade.dueAt, locale)}
                        </span>
                    ) : null}
                </div>
            </TableCell>
            <TableCell>
                <div>{grade.learnerName ?? t('values.empty')}</div>
                <div className="text-xs text-muted-foreground">
                    {grade.learnerEmail ?? t('values.empty')}
                </div>
            </TableCell>
            <TableCell>
                <div>{submissionLabel(grade, t, locale)}</div>
                <div className="text-xs text-muted-foreground">
                    {grade.attemptNo
                        ? t('table.attempt', { attempt: grade.attemptNo })
                        : t('values.empty')}
                </div>
            </TableCell>
            <TableCell>
                <div className="space-y-1">
                    <LmsStatusBadge
                        status={grade.workflowStatus}
                        label={t(`statuses.${grade.workflowStatus}.label`)}
                        tone={statusTones[grade.workflowStatus]}
                    />
                    <div className="text-xs text-muted-foreground">
                        {t(`statuses.${grade.workflowStatus}.helper`)}
                    </div>
                </div>
            </TableCell>
            <TableCell>{scoreLabel(grade, t)}</TableCell>
            <TableCell>
                <div className="line-clamp-2 max-w-64 text-sm">
                    {grade.feedbackMd ?? t('values.empty')}
                </div>
            </TableCell>
            <TableCell className="text-right">
                {grade.targetUrl ? (
                    <Button asChild size="sm" variant="outline">
                        <Link href={grade.targetUrl}>
                            <FileQuestion className="size-4" />
                            {t(`actions.${grade.cta}`)}
                        </Link>
                    </Button>
                ) : (
                    <span className="text-sm text-muted-foreground">
                        {t('actions.no_action')}
                    </span>
                )}
            </TableCell>
        </TableRow>
    );
}

function filterCount(
    summary: ClassroomGradebookSummary,
    filter: ClassroomGradebookFilter,
): number {
    return (
        {
            all: summary.all,
            graded: summary.graded,
            missing: summary.missing,
            needs_review: summary.pendingReview,
            needs_revision: summary.needsRevision,
            resubmitted: summary.resubmitted,
        } satisfies Record<ClassroomGradebookFilter, number>
    )[filter];
}

function scoreLabel(
    grade: ClassroomGradebookRow,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    if (grade.score === null && grade.maxScore === null) {
        return t('values.empty');
    }

    return `${grade.score ?? t('values.empty')} / ${grade.maxScore ?? t('values.empty')}`;
}

function submissionLabel(
    grade: ClassroomGradebookRow,
    t: ReturnType<typeof useTranslation>['t'],
    locale: string,
): string {
    if (grade.submittedAt) {
        return formatDateTime(grade.submittedAt, locale);
    }

    if (grade.submissionStatus) {
        return grade.submissionStatus;
    }

    return t('values.empty');
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
];

ClassroomGradebook.layout = {
    breadcrumbs,
};
