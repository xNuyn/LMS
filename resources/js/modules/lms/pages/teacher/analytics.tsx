import { Head, Link } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    ArrowLeft,
    BarChart3,
    CalendarDays,
    ChevronRight,
    ClipboardCheck,
    FileText,
    GraduationCap,
    UsersRound,
} from 'lucide-react';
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
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as teacherDashboard } from '@/routes/lms/teacher';
import { index as teacherClassesIndex } from '@/routes/lms/teacher/classes';
import type { BreadcrumbItem } from '@/shared/types';
import type { ReactNode } from 'react';

type Classroom = {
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

type Summary = {
    classroomCount: number;
    learnerCount: number;
    activeLearnerCount: number;
    completionRate: number;
    pendingSubmissionCount: number;
    overdueAssignmentCount: number;
    ungradedSubmissionCount: number;
};

type LearnerProgressRow = {
    id: string;
    learnerId: string;
    learnerName?: string | null;
    completedLessons: number;
    totalLessons: number;
    completionRate: number;
    status: string;
    lastActivityAt?: string | null;
};

type SubmissionReportRow = {
    id: string;
    title: string;
    dueAt?: string | null;
    submittedCount: number;
    gradedCount: number;
};

type ReviewQueueRow = {
    id: string;
    assignmentTitle?: string | null;
    studentName?: string | null;
    studentEmail?: string | null;
    submittedAt?: string | null;
    dueAt?: string | null;
    attemptNo: number;
    attachmentsCount: number;
    gradeStatus: string;
    submissionStatus: string;
    itemType: string;
    cta: string;
    targetUrl?: string | null;
};

type OverdueAssignmentRow = {
    id: string;
    title: string;
    dueAt?: string | null;
    missingCount: number;
};

type TeacherAnalyticsProps = {
    classroom: Classroom;
    summary: Summary;
    learnerProgress: LearnerProgressRow[];
    submissionReport: SubmissionReportRow[];
    ungradedQueue: ReviewQueueRow[];
    overdueAssignments: OverdueAssignmentRow[];
};

const periodTone: Record<string, Parameters<typeof LmsStatusBadge>[0]['tone']> =
    {
        current: 'success',
        ended: 'neutral',
        undated: 'warning',
        upcoming: 'info',
    };

export default function TeacherAnalytics({
    classroom,
    learnerProgress,
    overdueAssignments,
    submissionReport,
    summary,
    ungradedQueue,
}: TeacherAnalyticsProps) {
    const { t } = useTranslation();
    const dates = useDateFormatter();
    const schedule = formatDateRange(
        classroom.startsAt,
        classroom.endsAt,
        dates.date,
        t('classroom.no_dates'),
    );
    const metrics = [
        {
            helper: t('metrics.helpers.active_learners', {
                count: summary.activeLearnerCount,
            }),
            icon: UsersRound,
            key: 'learners',
            value: summary.learnerCount,
        },
        {
            helper: t('metrics.helpers.assignments', {
                count: classroom.assignmentCount,
            }),
            icon: BarChart3,
            key: 'completion',
            value: `${summary.completionRate}%`,
        },
        {
            helper: t('metrics.helpers.pending_submissions', {
                count: summary.pendingSubmissionCount,
            }),
            icon: ClipboardCheck,
            key: 'ungraded',
            value: summary.ungradedSubmissionCount,
        },
        {
            helper: t('metrics.helpers.missing_work', {
                count: overdueAssignments.reduce(
                    (total, item) => total + item.missingCount,
                    0,
                ),
            }),
            icon: AlertTriangle,
            key: 'overdue',
            value: summary.overdueAssignmentCount,
        },
    ] as const;

    return (
        <>
            <Head title={t('head', { name: classroom.name })} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-6 xl:flex-row xl:items-end xl:justify-between">
                    <div className="space-y-3">
                        <Button asChild variant="ghost" size="sm">
                            <Link href={teacherClassesIndex()}>
                                <ArrowLeft className="size-4" />
                                {t('actions.back')}
                            </Link>
                        </Button>
                        <div className="space-y-2">
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge variant="outline" className="gap-1">
                                    <GraduationCap className="size-3" />
                                    {t('eyebrow')}
                                </Badge>
                                <LmsStatusBadge
                                    status={classroom.status}
                                    label={t(`statuses.${classroom.status}`)}
                                />
                                <LmsStatusBadge
                                    status={classroom.period}
                                    label={t(`periods.${classroom.period}`)}
                                    tone={periodTone[classroom.period]}
                                />
                            </div>
                            <h1 className="text-2xl font-semibold tracking-normal">
                                {classroom.name}
                            </h1>
                            <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                <span>{classroom.code}</span>
                                <span>·</span>
                                <span>
                                    {t(`positions.${classroom.position}`, {
                                        fallback: classroom.position,
                                    })}
                                </span>
                                <span>·</span>
                                <span>{schedule}</span>
                            </div>
                        </div>
                    </div>
                    <div className="grid gap-2 rounded-lg border bg-muted/30 p-2 md:grid-cols-3 xl:min-w-96">
                        <QuickSignal
                            label={t('signals.last_activity')}
                            value={
                                classroom.lastActivityAt
                                    ? dates.dateTime(classroom.lastActivityAt)
                                    : t('classroom.no_activity')
                            }
                        />
                        <QuickSignal
                            label={t('signals.active_learners')}
                            value={`${classroom.activeLearnerCount}/${classroom.learnerCount}`}
                        />
                        <QuickSignal
                            label={t('signals.completion')}
                            value={`${classroom.completionRate}%`}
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

                <section className="grid gap-4 xl:grid-cols-[minmax(0,1.4fr)_minmax(360px,0.8fr)]">
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Activity className="size-4" />
                                {t('progress.title')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {learnerProgress.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('progress.empty_title')}
                                    description={t('progress.empty')}
                                />
                            ) : (
                                <LmsTableShell>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>
                                                {t('progress.learner')}
                                            </TableHead>
                                            <TableHead className="text-right">
                                                {t('progress.lessons')}
                                            </TableHead>
                                            <TableHead className="text-right">
                                                {t('progress.completion')}
                                            </TableHead>
                                            <TableHead>
                                                {t('progress.last_activity')}
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {learnerProgress.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell>
                                                    <div className="font-medium">
                                                        {row.learnerName ??
                                                            t('values.empty')}
                                                    </div>
                                                    <LmsStatusBadge
                                                        status={row.status}
                                                        label={t(
                                                            `progress.statuses.${row.status}`,
                                                            {
                                                                fallback:
                                                                    row.status,
                                                            },
                                                        )}
                                                    />
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    {row.completedLessons}/
                                                    {row.totalLessons}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <div className="font-medium">
                                                        {row.completionRate}%
                                                    </div>
                                                    <ProgressBar
                                                        value={
                                                            row.completionRate
                                                        }
                                                    />
                                                </TableCell>
                                                <TableCell>
                                                    {row.lastActivityAt
                                                        ? dates.dateTime(
                                                              row.lastActivityAt,
                                                          )
                                                        : t('values.empty')}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </LmsTableShell>
                            )}
                        </CardContent>
                    </Card>

                    <div className="space-y-4">
                        <WorkQueueCard
                            dates={dates}
                            items={ungradedQueue}
                            title={t('ungraded.title')}
                            emptyTitle={t('ungraded.empty_title')}
                            emptyDescription={t('ungraded.empty')}
                            t={t}
                        />
                        <OverdueCard
                            dates={dates}
                            items={overdueAssignments}
                            title={t('overdue.title')}
                            emptyTitle={t('overdue.empty_title')}
                            emptyDescription={t('overdue.empty')}
                            t={t}
                        />
                    </div>
                </section>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <FileText className="size-4" />
                            {t('submissions.title')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {submissionReport.length === 0 ? (
                            <LmsEmptyState
                                size="compact"
                                title={t('submissions.empty_title')}
                                description={t('submissions.empty')}
                            />
                        ) : (
                            <LmsTableShell>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>
                                            {t('submissions.assignment')}
                                        </TableHead>
                                        <TableHead>
                                            {t('submissions.due_at')}
                                        </TableHead>
                                        <TableHead className="text-right">
                                            {t('submissions.submitted')}
                                        </TableHead>
                                        <TableHead className="text-right">
                                            {t('submissions.graded')}
                                        </TableHead>
                                        <TableHead className="text-right">
                                            {t('submissions.rate')}
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {submissionReport.map((item) => {
                                        const denominator = Math.max(
                                            item.submittedCount,
                                            item.gradedCount,
                                        );
                                        const rate =
                                            denominator === 0
                                                ? 0
                                                : Math.round(
                                                      (item.gradedCount /
                                                          denominator) *
                                                          100,
                                                  );

                                        return (
                                            <TableRow key={item.id}>
                                                <TableCell className="font-medium">
                                                    {item.title}
                                                </TableCell>
                                                <TableCell>
                                                    {item.dueAt
                                                        ? dates.dateTime(
                                                              item.dueAt,
                                                          )
                                                        : t('values.empty')}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    {item.submittedCount}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    {item.gradedCount}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <div className="font-medium">
                                                        {rate}%
                                                    </div>
                                                    <ProgressBar value={rate} />
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </LmsTableShell>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function QuickSignal({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-md bg-background px-3 py-2">
            <div className="truncate text-sm font-medium">{value}</div>
            <div className="text-xs text-muted-foreground">{label}</div>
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

function WorkQueueCard({
    dates,
    emptyDescription,
    emptyTitle,
    items,
    t,
    title,
}: {
    dates: ReturnType<typeof useDateFormatter>;
    emptyDescription: string;
    emptyTitle: string;
    items: ReviewQueueRow[];
    t: (
        key: string,
        replacements?: Record<string, string | number> | { fallback?: string },
    ) => string;
    title: string;
}) {
    return (
        <Card className="rounded-lg">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <ClipboardCheck className="size-4" />
                    {title}
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                {items.length === 0 ? (
                    <LmsEmptyState
                        size="compact"
                        title={emptyTitle}
                        description={emptyDescription}
                    />
                ) : (
                    items.slice(0, 6).map((item) => (
                        <ActionRow
                            key={item.id}
                            primary={
                                item.assignmentTitle ?? t('values.untitled')
                            }
                            secondary={[
                                item.studentName ?? item.studentEmail,
                                item.submittedAt
                                    ? dates.dateTime(item.submittedAt)
                                    : null,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                            badges={[
                                <LmsStatusBadge
                                    key="submission"
                                    status={item.submissionStatus}
                                />,
                                <LmsStatusBadge
                                    key="grade"
                                    status={item.gradeStatus}
                                />,
                            ]}
                            action={
                                item.targetUrl ? (
                                    <Button asChild size="sm" variant="outline">
                                        <Link href={item.targetUrl}>
                                            {t(`actions.${item.cta}`, {
                                                fallback: item.cta,
                                            })}
                                            <ChevronRight className="size-4" />
                                        </Link>
                                    </Button>
                                ) : null
                            }
                        />
                    ))
                )}
            </CardContent>
        </Card>
    );
}

function OverdueCard({
    dates,
    emptyDescription,
    emptyTitle,
    items,
    t,
    title,
}: {
    dates: ReturnType<typeof useDateFormatter>;
    emptyDescription: string;
    emptyTitle: string;
    items: OverdueAssignmentRow[];
    t: (key: string, replacements?: Record<string, string | number>) => string;
    title: string;
}) {
    return (
        <Card className="rounded-lg">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <AlertTriangle className="size-4 text-amber-600 dark:text-amber-300" />
                    {title}
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                {items.length === 0 ? (
                    <LmsEmptyState
                        size="compact"
                        title={emptyTitle}
                        description={emptyDescription}
                    />
                ) : (
                    items.slice(0, 6).map((item) => (
                        <ActionRow
                            key={item.id}
                            primary={item.title}
                            secondary={
                                item.dueAt
                                    ? dates.dateTime(item.dueAt)
                                    : t('values.empty')
                            }
                            badges={[
                                <Badge
                                    key="missing"
                                    variant="outline"
                                    className="border-amber-600/20 bg-amber-500/10 text-amber-700 dark:text-amber-300"
                                >
                                    {t('overdue.missing', {
                                        count: item.missingCount,
                                    })}
                                </Badge>,
                            ]}
                        />
                    ))
                )}
            </CardContent>
        </Card>
    );
}

function ActionRow({
    action,
    badges,
    primary,
    secondary,
}: {
    action?: ReactNode;
    badges?: ReactNode[];
    primary: string;
    secondary: string;
}) {
    return (
        <div className="rounded-md border p-3 text-sm">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0 space-y-2">
                    <div className="truncate font-medium">{primary}</div>
                    <div className="truncate text-xs text-muted-foreground">
                        {secondary}
                    </div>
                    {badges && badges.length > 0 ? (
                        <div className="flex flex-wrap gap-1">{badges}</div>
                    ) : null}
                </div>
                {action ? <div className="shrink-0">{action}</div> : null}
            </div>
        </div>
    );
}

function formatDateRange(
    startsAt: string | null | undefined,
    endsAt: string | null | undefined,
    formatDate: (value: string | null | undefined) => string,
    fallback: string,
) {
    if (!startsAt && !endsAt) {
        return fallback;
    }

    if (!startsAt) {
        return formatDate(endsAt);
    }

    if (!endsAt) {
        return formatDate(startsAt);
    }

    return `${formatDate(startsAt)} - ${formatDate(endsAt)}`;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Teacher Dashboard',
        href: teacherDashboard(),
    },
];

TeacherAnalytics.layout = { breadcrumbs };
