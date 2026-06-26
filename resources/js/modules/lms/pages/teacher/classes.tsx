import { Head, Link, router } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    CalendarDays,
    ChevronRight,
    ClipboardCheck,
    Filter,
    GraduationCap,
    RotateCcw,
    Search,
    UsersRound,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    LmsEmptyState,
    LmsStatusBadge,
    LmsTableShell,
} from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/shared/components/ui/card';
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
import {
    analytics as teacherClassAnalytics,
    index as teacherClassesIndex,
} from '@/routes/lms/teacher/classes';
import type { FormEvent, ReactNode } from 'react';

type TeacherClassFilters = {
    q: string;
    status: string;
    period: string;
    year: string;
};

type TeacherClassSummary = {
    classroomCount: number;
    currentCount: number;
    upcomingCount: number;
    endedCount: number;
    learnerCount: number;
    activeLearnerCount: number;
    assignmentCount: number;
    ungradedSubmissionCount: number;
    overdueAssignmentCount: number;
    completionRate: number;
};

type TeacherClassRow = {
    id: string;
    name: string;
    code: string;
    status: string;
    position: string;
    period: string;
    startsAt?: string | null;
    endsAt?: string | null;
    learnerCount: number;
    activeLearnerCount: number;
    assignmentCount: number;
    completionRate: number;
    lastActivityAt?: string | null;
    ungradedSubmissionCount: number;
    overdueAssignmentCount: number;
};

type TeacherClassesProps = {
    classes: TeacherClassRow[];
    filters: TeacherClassFilters;
    options: {
        periods: string[];
        statuses: string[];
        years: string[];
    };
    summary: TeacherClassSummary;
    allSummary: TeacherClassSummary;
};

const periodTone: Record<string, Parameters<typeof LmsStatusBadge>[0]['tone']> =
    {
        current: 'success',
        ended: 'neutral',
        undated: 'warning',
        upcoming: 'info',
    };

export default function TeacherClasses({
    allSummary,
    classes,
    filters,
    options,
    summary,
}: TeacherClassesProps) {
    const { t } = useTranslation();
    const dates = useDateFormatter();
    const [draftFilters, setDraftFilters] =
        useState<TeacherClassFilters>(filters);

    const hasActiveFilters = useMemo(
        () =>
            filters.q !== '' ||
            filters.status !== 'all' ||
            filters.period !== 'all' ||
            filters.year !== 'all',
        [filters],
    );

    const metrics = [
        {
            icon: GraduationCap,
            key: 'classrooms',
            value: summary.classroomCount,
            helper: t('summary.total_hint', { total: allSummary.classroomCount }),
        },
        {
            icon: UsersRound,
            key: 'learners',
            value: summary.learnerCount,
            helper: t('summary.active_learners', {
                count: summary.activeLearnerCount,
            }),
        },
        {
            icon: Activity,
            key: 'completion',
            value: `${summary.completionRate}%`,
            helper: t('summary.current_classes', {
                count: summary.currentCount,
            }),
        },
        {
            icon: ClipboardCheck,
            key: 'grading',
            value: summary.ungradedSubmissionCount,
            helper: t('summary.overdue', {
                count: summary.overdueAssignmentCount,
            }),
        },
    ] as const;

    const updateFilter = (key: keyof TeacherClassFilters, value: string) => {
        setDraftFilters((current) => ({ ...current, [key]: value }));
    };

    const applyFilters = (event?: FormEvent<HTMLFormElement>) => {
        event?.preventDefault();
        visitWithFilters(draftFilters);
    };

    const resetFilters = () => {
        const reset = { q: '', status: 'all', period: 'all', year: 'all' };
        setDraftFilters(reset);
        visitWithFilters(reset);
    };

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-6 lg:flex-row lg:items-end lg:justify-between">
                    <div className="space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="gap-1">
                                <GraduationCap className="size-3" />
                                {t('eyebrow')}
                            </Badge>
                            <Badge variant="secondary">
                                {t('periods.current')}:{' '}
                                {allSummary.currentCount}
                            </Badge>
                        </div>
                        <div>
                            <h1 className="text-2xl font-semibold tracking-normal">
                                {t('title')}
                            </h1>
                            <p className="mt-2 max-w-3xl text-sm text-muted-foreground">
                                {t('description')}
                            </p>
                        </div>
                    </div>
                    <div className="grid grid-cols-3 gap-2 rounded-lg border bg-muted/30 p-2 text-center text-xs md:min-w-80">
                        <QuickStat
                            label={t('summary.upcoming')}
                            value={allSummary.upcomingCount}
                        />
                        <QuickStat
                            label={t('summary.current')}
                            value={allSummary.currentCount}
                        />
                        <QuickStat
                            label={t('summary.ended')}
                            value={allSummary.endedCount}
                        />
                    </div>
                </div>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {metrics.map(({ helper, icon: Icon, key, value }) => (
                        <Card key={key} className="rounded-lg">
                            <CardHeader className="flex flex-row items-center justify-between gap-3 space-y-0">
                                <CardTitle className="text-sm">
                                    {t(`metrics.${key}`)}
                                </CardTitle>
                                <Icon className="size-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent className="space-y-1">
                                <div className="text-2xl font-semibold">
                                    {value}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {helper}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </section>

                <Card className="rounded-lg">
                    <CardHeader className="space-y-4">
                        <div className="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Filter className="size-4" />
                                {t('filters.title')}
                            </CardTitle>
                            {hasActiveFilters ? (
                                <Badge variant="outline">
                                    {t('filters.active')}
                                </Badge>
                            ) : null}
                        </div>
                        <form
                            className="grid gap-3 lg:grid-cols-[minmax(220px,1fr)_160px_160px_140px_auto]"
                            onSubmit={applyFilters}
                        >
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    value={draftFilters.q}
                                    onChange={(event) =>
                                        updateFilter('q', event.target.value)
                                    }
                                    placeholder={t('filters.search_placeholder')}
                                    className="pl-9"
                                />
                            </div>
                            <TeacherSelect
                                value={draftFilters.period}
                                onValueChange={(value) =>
                                    updateFilter('period', value ?? 'all')
                                }
                                options={options.periods}
                                label={(value) => t(`periods.${value}`)}
                            />
                            <TeacherSelect
                                value={draftFilters.status}
                                onValueChange={(value) =>
                                    updateFilter('status', value ?? 'all')
                                }
                                options={options.statuses}
                                label={(value) => t(`statuses.${value}`)}
                            />
                            <TeacherSelect
                                value={draftFilters.year}
                                onValueChange={(value) =>
                                    updateFilter('year', value ?? 'all')
                                }
                                options={['all', ...options.years]}
                                label={(value) =>
                                    value === 'all'
                                        ? t('filters.all_years')
                                        : value
                                }
                            />
                            <div className="flex gap-2">
                                <Button type="submit" className="flex-1 lg:flex-none">
                                    {t('filters.apply')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    onClick={resetFilters}
                                    aria-label={t('filters.reset')}
                                >
                                    <RotateCcw className="size-4" />
                                </Button>
                            </div>
                        </form>
                    </CardHeader>
                    <CardContent>
                        {classes.length === 0 ? (
                            <LmsEmptyState
                                icon={<GraduationCap />}
                                title={
                                    hasActiveFilters
                                        ? t('list.empty_filtered_title')
                                        : t('list.empty_title')
                                }
                                description={
                                    hasActiveFilters
                                        ? t('list.empty_filtered')
                                        : t('list.empty')
                                }
                            />
                        ) : (
                            <LmsTableShell>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="min-w-72">
                                            {t('table.classroom')}
                                        </TableHead>
                                        <TableHead>
                                            {t('table.schedule')}
                                        </TableHead>
                                        <TableHead className="text-right">
                                            {t('table.learners')}
                                        </TableHead>
                                        <TableHead className="text-right">
                                            {t('table.completion')}
                                        </TableHead>
                                        <TableHead className="text-right">
                                            {t('table.workload')}
                                        </TableHead>
                                        <TableHead className="w-12" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {classes.map((classroom) => (
                                        <TableRow key={classroom.id}>
                                            <TableCell>
                                                <div className="flex min-w-0 gap-3">
                                                    <span
                                                        className={cn(
                                                            'mt-1 h-12 w-1 rounded-full',
                                                            periodAccent(
                                                                classroom.period,
                                                            ),
                                                        )}
                                                    />
                                                    <div className="min-w-0 space-y-2">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <Link
                                                                href={teacherClassAnalytics(
                                                                    classroom.id,
                                                                )}
                                                                className="font-medium hover:underline"
                                                            >
                                                                {classroom.name}
                                                            </Link>
                                                            <LmsStatusBadge
                                                                status={
                                                                    classroom.status
                                                                }
                                                                label={t(
                                                                    `statuses.${classroom.status}`,
                                                                )}
                                                            />
                                                            <LmsStatusBadge
                                                                status={
                                                                    classroom.period
                                                                }
                                                                label={t(
                                                                    `periods.${classroom.period}`,
                                                                )}
                                                                tone={
                                                                    periodTone[
                                                                        classroom
                                                                            .period
                                                                    ]
                                                                }
                                                            />
                                                        </div>
                                                        <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                                            <span>
                                                                {classroom.code}
                                                            </span>
                                                            <span>·</span>
                                                            <span>
                                                                {t(
                                                                    `positions.${classroom.position}`,
                                                                    {
                                                                        fallback:
                                                                            classroom.position,
                                                                    },
                                                                )}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex items-start gap-2 text-sm">
                                                    <CalendarDays className="mt-0.5 size-4 text-muted-foreground" />
                                                    <div>
                                                        <div>
                                                            {dateRange(
                                                                classroom.startsAt,
                                                                classroom.endsAt,
                                                                dates.date,
                                                                t,
                                                            )}
                                                        </div>
                                                        <div className="text-xs text-muted-foreground">
                                                            {classroom.lastActivityAt
                                                                ? t(
                                                                      'table.last_activity',
                                                                      {
                                                                          value: dates.dateTime(
                                                                              classroom.lastActivityAt,
                                                                          ),
                                                                      },
                                                                  )
                                                                : t(
                                                                      'table.no_activity',
                                                                  )}
                                                        </div>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <div className="font-medium">
                                                    {classroom.learnerCount}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {t('table.active_count', {
                                                        count: classroom.activeLearnerCount,
                                                    })}
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <div className="font-medium">
                                                    {classroom.completionRate}%
                                                </div>
                                                <ProgressBar
                                                    value={
                                                        classroom.completionRate
                                                    }
                                                />
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <div className="flex justify-end gap-2">
                                                    <WorkloadBadge
                                                        icon={<ClipboardCheck />}
                                                        value={
                                                            classroom.ungradedSubmissionCount
                                                        }
                                                        label={t(
                                                            'table.ungraded',
                                                        )}
                                                    />
                                                    <WorkloadBadge
                                                        icon={<AlertTriangle />}
                                                        value={
                                                            classroom.overdueAssignmentCount
                                                        }
                                                        label={t(
                                                            'table.overdue',
                                                        )}
                                                        urgent
                                                    />
                                                </div>
                                                <div className="mt-1 text-xs text-muted-foreground">
                                                    {t('table.assignments', {
                                                        count: classroom.assignmentCount,
                                                    })}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <Button
                                                    asChild
                                                    size="icon-sm"
                                                    variant="ghost"
                                                >
                                                    <Link
                                                        href={teacherClassAnalytics(
                                                            classroom.id,
                                                        )}
                                                        aria-label={t(
                                                            'table.open',
                                                        )}
                                                    >
                                                        <ChevronRight className="size-4" />
                                                    </Link>
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </LmsTableShell>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function TeacherSelect({
    label,
    onValueChange,
    options,
    value,
}: {
    label: (value: string) => string;
    onValueChange: (value: string | null) => void;
    options: string[];
    value: string;
}) {
    return (
        <Select value={value} onValueChange={onValueChange}>
            <SelectTrigger className="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem key={option} value={option}>
                        {label(option)}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

function QuickStat({ label, value }: { label: string; value: number }) {
    return (
        <div className="rounded-md bg-background px-3 py-2">
            <div className="text-lg font-semibold">{value}</div>
            <div className="text-muted-foreground">{label}</div>
        </div>
    );
}

function ProgressBar({ value }: { value: number }) {
    return (
        <div className="ml-auto mt-2 h-1.5 w-24 rounded-full bg-muted">
            <div
                className="h-full rounded-full bg-emerald-500"
                style={{ width: `${Math.min(100, Math.max(0, value))}%` }}
            />
        </div>
    );
}

function WorkloadBadge({
    icon,
    label,
    urgent = false,
    value,
}: {
    icon: ReactNode;
    label: string;
    urgent?: boolean;
    value: number;
}) {
    return (
        <Badge
            variant="outline"
            className={cn(
                'gap-1',
                urgent && value > 0
                    ? 'border-amber-600/20 bg-amber-500/10 text-amber-700 dark:text-amber-300'
                    : '',
            )}
            title={label}
        >
            {icon}
            {value}
        </Badge>
    );
}

function dateRange(
    startsAt: string | null | undefined,
    endsAt: string | null | undefined,
    formatDate: (value: string | null | undefined) => string,
    t: (key: string, replacements?: Record<string, string | number>) => string,
) {
    if (!startsAt && !endsAt) {
        return t('table.no_dates');
    }

    if (!startsAt) {
        return t('table.until_date', { value: formatDate(endsAt) });
    }

    if (!endsAt) {
        return t('table.from_date', { value: formatDate(startsAt) });
    }

    return `${formatDate(startsAt)} - ${formatDate(endsAt)}`;
}

function periodAccent(period: string) {
    if (period === 'current') {
        return 'bg-emerald-500';
    }

    if (period === 'upcoming') {
        return 'bg-sky-500';
    }

    if (period === 'ended') {
        return 'bg-muted-foreground/40';
    }

    return 'bg-amber-500';
}

function visitWithFilters(filters: TeacherClassFilters) {
    router.get(
        teacherClassesIndex.url({
            query: {
                period: filters.period === 'all' ? undefined : filters.period,
                q: filters.q === '' ? undefined : filters.q,
                status: filters.status === 'all' ? undefined : filters.status,
                year: filters.year === 'all' ? undefined : filters.year,
            },
        }),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
}
