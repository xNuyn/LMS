import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarClock,
    CheckCircle2,
    ClipboardCheck,
    FileText,
    HelpCircle,
    LockKeyhole,
    MessageSquareText,
    PencilLine,
    Send,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { LmsEmptyState } from '@/modules/lms/components/common';
import {
    StudentPageHeader,
    StudentSidePanel,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { cn } from '@/shared/lib/utils';
import { show as assignmentShow } from '@/routes/lms/student/assignments';
import { show as feedbackShow } from '@/routes/lms/student/feedback';
import { result as quizAttemptResult } from '@/routes/lms/student/quiz-attempts';
import type { BreadcrumbItem } from '@/shared/types';

type AssignmentAction =
    | 'continue_draft'
    | 'review_feedback'
    | 'revise_submission'
    | 'start_assignment'
    | 'start_quiz'
    | 'view_past_work'
    | 'view_result'
    | 'view_submission';
type AssignmentFilter = 'all' | 'closed' | 'in_review' | 'results' | 'to_do';
type DeadlineBucket =
    | 'later'
    | 'no_due_date'
    | 'overdue'
    | 'this_week'
    | 'today'
    | 'tomorrow';
type TaskBucket = 'all' | 'closed' | 'in_review' | 'results' | 'to_do';
type Workflow =
    | 'closed'
    | 'draft'
    | 'late'
    | 'needs_revision'
    | 'returned'
    | 'submitted'
    | 'to_do';

type AssignmentItem = {
    action: AssignmentAction;
    classroomName?: string | null;
    dateKind: 'closed' | 'due' | 'graded' | 'returned' | 'submitted';
    deadlineBucket: DeadlineBucket;
    displayDate?: string | null;
    dueAt?: string | null;
    feedbackId?: string | null;
    feedbackReadAt?: string | null;
    gradeStatus?: string | null;
    id: string;
    isClosed: boolean;
    itemType: 'assignment' | 'quiz';
    quizAttemptId?: string | null;
    sourceType?: string | null;
    status: string;
    submissionStatus: string;
    submittedAt?: string | null;
    taskBucket: TaskBucket;
    title: string;
    workflow: Workflow;
};

type AssignmentSummary = {
    closed: number;
    draft: number;
    inReview: number;
    late: number;
    needsRevision: number;
    results: number;
    returned: number;
    submitted: number;
    toDoBucket: number;
    toDo: number;
    total: number;
    unreadFeedback: number;
};

type AssignmentsIndexProps = {
    assignments: AssignmentItem[];
    summary?: AssignmentSummary;
};

const filters: AssignmentFilter[] = [
    'to_do',
    'in_review',
    'results',
    'closed',
    'all',
];

export default function AssignmentsIndex({
    assignments,
    summary = emptySummary(),
}: AssignmentsIndexProps) {
    const { locale, t } = useTranslation();
    const [activeFilter, setActiveFilter] = useState<AssignmentFilter>(
        summary.toDoBucket > 0
            ? 'to_do'
            : summary.inReview > 0
              ? 'in_review'
              : summary.results > 0
                ? 'results'
                : 'all',
    );
    const visibleAssignments = useMemo(
        () => filterAssignments(assignments, activeFilter),
        [activeFilter, assignments],
    );

    return (
        <>
            <Head title={t('head')} />
            <div className="space-y-6">
                <StudentPageHeader
                    eyebrow={t('eyebrow')}
                    title={t('title')}
                    description={t('description', {
                        closed: summary.closed,
                        draft: summary.draft,
                        inReview: summary.inReview,
                        late: summary.late,
                        needsRevision: summary.needsRevision,
                        returned: summary.returned,
                        results: summary.results,
                        submitted: summary.submitted,
                        toDo: summary.toDo,
                        toDoBucket: summary.toDoBucket,
                        total: summary.total,
                    })}
                    badge={
                        <Badge variant="secondary">
                            {t('summary.scope', {
                                count: summary.total,
                                toDo: summary.toDoBucket,
                            })}
                        </Badge>
                    }
                />

                {assignments.length === 0 ? (
                    <LmsEmptyState
                        icon={<ClipboardCheck />}
                        title={t('empty.all_title')}
                        description={t('empty.all_description')}
                    />
                ) : (
                    <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start xl:grid-cols-[minmax(0,1fr)_20rem] xl:gap-8">
                        <section className="min-w-0 space-y-5">
                            <div className="flex gap-2 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible">
                                {filters.map((filter) => (
                                    <Button
                                        key={filter}
                                        type="button"
                                        variant={
                                            activeFilter === filter
                                                ? 'default'
                                                : 'outline'
                                        }
                                        size="sm"
                                        onClick={() => setActiveFilter(filter)}
                                    >
                                        {t(`filters.${filter}`, {
                                            count: filterCount(summary, filter),
                                        })}
                                    </Button>
                                ))}
                            </div>

                            {summary.toDo === 0 &&
                            summary.draft === 0 &&
                            summary.needsRevision === 0 ? (
                                <div className="rounded-3xl border bg-[var(--student-surface)] p-4 text-sm leading-6 text-muted-foreground">
                                    <span className="font-semibold text-foreground">
                                        {t('caught_up.title')}
                                    </span>{' '}
                                    {t('caught_up.description')}
                                </div>
                            ) : null}

                            {visibleAssignments.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t(`empty.${activeFilter}_title`)}
                                    description={t(
                                        `empty.${activeFilter}_description`,
                                    )}
                                />
                            ) : (
                                <AssignmentList
                                    activeFilter={activeFilter}
                                    assignments={visibleAssignments}
                                    locale={locale}
                                    t={t}
                                />
                            )}
                        </section>

                        <aside className="space-y-6 lg:sticky lg:top-24 lg:h-fit">
                            <AssignmentSummaryPanel summary={summary} t={t} />

                            {summary.closed > 0 ? (
                                <StudentSidePanel
                                    icon={<LockKeyhole className="size-5" />}
                                    title={t('closed.title')}
                                    description={
                                        activeFilter === 'closed'
                                            ? t('closed.description')
                                            : t('closed.short_description')
                                    }
                                    action={
                                        activeFilter !== 'closed' ? (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    setActiveFilter('closed')
                                                }
                                            >
                                                {t('closed.view')}
                                            </Button>
                                        ) : null
                                    }
                                >
                                    <p className="text-sm leading-6 text-muted-foreground">
                                        {t('closed.body')}
                                    </p>
                                </StudentSidePanel>
                            ) : null}
                        </aside>
                    </div>
                )}
            </div>
        </>
    );
}

function AssignmentList({
    activeFilter,
    assignments,
    locale,
    t,
}: {
    activeFilter: AssignmentFilter;
    assignments: AssignmentItem[];
    locale: string;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    if (activeFilter !== 'to_do') {
        return (
            <div className="grid gap-5 md:grid-cols-2">
                {assignments.map((assignment) => (
                    <AssignmentCard
                        key={assignment.id}
                        assignment={assignment}
                        locale={locale}
                        t={t}
                    />
                ))}
            </div>
        );
    }

    const groups = deadlineGroups(assignments);

    return (
        <div className="space-y-6">
            {groups.map((group) => (
                <section key={group.bucket} className="space-y-3">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-sm font-semibold">
                            {t(`deadline_buckets.${group.bucket}`)}
                        </h2>
                        <Badge variant="outline">
                            {t('deadline_buckets.count', {
                                count: group.items.length,
                            })}
                        </Badge>
                    </div>
                    <div className="grid gap-5 md:grid-cols-2">
                        {group.items.map((assignment) => (
                            <AssignmentCard
                                key={assignment.id}
                                assignment={assignment}
                                locale={locale}
                                t={t}
                            />
                        ))}
                    </div>
                </section>
            ))}
        </div>
    );
}

function AssignmentCard({
    assignment,
    locale,
    t,
}: {
    assignment: AssignmentItem;
    locale: string;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const href =
        assignment.action === 'view_result' && assignment.quizAttemptId
            ? quizAttemptResult(assignment.quizAttemptId)
            : ['review_feedback', 'revise_submission'].includes(
                    assignment.action,
                ) && assignment.feedbackId
              ? feedbackShow(assignment.feedbackId)
              : assignmentShow(assignment.id);
    const isPriority =
        ['to_do', 'draft', 'late', 'needs_revision'].includes(
            assignment.workflow,
        ) || assignment.action === 'review_feedback';

    return (
        <Link
            href={href}
            className="group block rounded-3xl focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
        >
            <div
                className={cn(
                    'student-card flex h-full flex-col justify-between rounded-3xl border p-5 transition-all sm:p-6',
                    isPriority
                        ? 'border-[var(--student-warning)]/40 ring-1 ring-[var(--student-warning)]/10'
                        : assignment.workflow === 'closed'
                          ? 'opacity-85 hover:opacity-100'
                          : 'hover:border-[var(--student-learning)]/40',
                )}
            >
                <div className="space-y-4">
                    <div className="flex items-start justify-between gap-4">
                        <span
                            className={cn(
                                'flex size-11 shrink-0 items-center justify-center rounded-2xl',
                                assignment.workflow === 'closed'
                                    ? 'bg-destructive/10 text-destructive'
                                    : assignment.workflow === 'returned' ||
                                        assignment.workflow === 'needs_revision'
                                      ? 'bg-[var(--student-feedback)]/10 text-[var(--student-feedback)]'
                                      : 'bg-[var(--student-learning)]/10 text-[var(--student-learning)]',
                            )}
                        >
                            <AssignmentTypeIcon assignment={assignment} />
                        </span>
                        <div className="flex flex-wrap justify-end gap-2">
                            <Badge variant="outline">
                                {t(`types.${assignment.itemType}`)}
                            </Badge>
                            <Badge
                                variant={
                                    assignment.workflow === 'closed'
                                        ? 'destructive'
                                        : 'outline'
                                }
                                className={
                                    assignment.workflow === 'closed'
                                        ? ''
                                        : 'border-[var(--student-learning)]/30 bg-[var(--student-learning)]/10 text-[var(--student-learning)]'
                                }
                            >
                                {statusLabel(assignment, t)}
                            </Badge>
                        </div>
                    </div>

                    <div>
                        <h2 className="line-clamp-2 text-base leading-6 font-semibold">
                            {assignment.title}
                        </h2>
                        <p className="mt-1 text-sm leading-6 text-muted-foreground">
                            {assignment.classroomName ??
                                t('fields.no_classroom')}
                        </p>
                    </div>

                    <div className="rounded-2xl border bg-[var(--student-surface)] p-3">
                        <p className="inline-flex items-center gap-1 text-sm text-muted-foreground">
                            <CalendarClock className="size-4" />
                            {dateLabel(assignment, locale, t)}
                        </p>
                        <p className="mt-2 text-sm font-medium">
                            {helperText(assignment, t)}
                        </p>
                    </div>
                </div>

                <span className="mt-5 inline-flex items-center gap-1 text-sm font-semibold text-[var(--student-learning)]">
                    {t(`actions.${assignment.action}`)}
                    <ArrowRight className="size-4 transition-transform group-hover:translate-x-0.5" />
                </span>
            </div>
        </Link>
    );
}

function AssignmentSummaryPanel({
    summary,
    t,
}: {
    summary: AssignmentSummary;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    return (
        <StudentSidePanel
            icon={<ClipboardCheck className="size-5" />}
            title={t('summary_panel.title')}
            description={t('summary_panel.description')}
        >
            <div className="grid grid-cols-2 gap-3">
                <SummaryMetric
                    label={t('summary_panel.to_do')}
                    value={summary.toDoBucket}
                />
                <SummaryMetric
                    label={t('summary_panel.in_review')}
                    value={summary.inReview}
                />
                <SummaryMetric
                    label={t('summary_panel.results')}
                    value={summary.results}
                />
                <SummaryMetric
                    label={t('summary_panel.closed')}
                    value={summary.closed}
                />
            </div>
            {summary.unreadFeedback > 0 ? (
                <div className="mt-4 rounded-2xl border border-[var(--student-feedback)]/30 bg-[var(--student-feedback)]/10 p-3 text-sm font-medium text-[var(--student-feedback)]">
                    {t('summary_panel.unread_feedback', {
                        count: summary.unreadFeedback,
                    })}
                </div>
            ) : null}
        </StudentSidePanel>
    );
}

function SummaryMetric({
    label,
    value,
}: {
    label: string;
    value: number | string;
}) {
    return (
        <div className="rounded-2xl border bg-[var(--student-surface)] p-3 text-center">
            <p className="text-lg font-semibold">{value}</p>
            <p className="text-xs text-muted-foreground">{label}</p>
        </div>
    );
}

function filterAssignments(
    assignments: AssignmentItem[],
    filter: AssignmentFilter,
) {
    if (filter === 'all') {
        return assignments;
    }

    return assignments.filter((assignment) => assignment.taskBucket === filter);
}

function filterCount(summary: AssignmentSummary, filter: AssignmentFilter) {
    if (filter === 'all') {
        return summary.total;
    }

    if (filter === 'to_do') {
        return summary.toDoBucket;
    }

    if (filter === 'in_review') {
        return summary.inReview;
    }

    if (filter === 'results') {
        return summary.results;
    }

    return summary[filter];
}

function AssignmentTypeIcon({ assignment }: { assignment: AssignmentItem }) {
    if (assignment.workflow === 'closed') {
        return <LockKeyhole className="size-5" />;
    }

    if (assignment.feedbackId) {
        return <MessageSquareText className="size-5" />;
    }

    if (assignment.itemType === 'quiz') {
        return <HelpCircle className="size-5" />;
    }

    if (assignment.submissionStatus === 'draft') {
        return <PencilLine className="size-5" />;
    }

    if (
        assignment.submissionStatus === 'submitted' ||
        assignment.submissionStatus === 'resubmitted' ||
        assignment.submissionStatus === 'late'
    ) {
        return <Send className="size-5" />;
    }

    if (assignment.workflow === 'returned') {
        return <CheckCircle2 className="size-5" />;
    }

    return <FileText className="size-5" />;
}

function statusLabel(
    assignment: AssignmentItem,
    t: ReturnType<typeof useTranslation>['t'],
) {
    if (assignment.workflow === 'closed') {
        return t('status.closed');
    }

    if (assignment.workflow === 'needs_revision') {
        return t('status.needs_revision');
    }

    if (assignment.workflow === 'late') {
        return studentLabel(t, 'status', 'late');
    }

    if (assignment.workflow === 'draft') {
        return studentLabel(t, 'status', 'draft');
    }

    if (assignment.gradeStatus === 'graded') {
        return studentLabel(t, 'status', 'graded');
    }

    if (assignment.gradeStatus === 'result_available') {
        return studentLabel(t, 'status', 'result_available');
    }

    if (assignment.submissionStatus === 'resubmitted') {
        return studentLabel(t, 'status', 'resubmitted');
    }

    if (assignment.feedbackId && assignment.feedbackReadAt === null) {
        return t('status.unread_feedback');
    }

    return studentLabel(t, 'status', assignment.submissionStatus);
}

function dateLabel(
    assignment: AssignmentItem,
    locale: string,
    t: ReturnType<typeof useTranslation>['t'],
) {
    if (assignment.dateKind === 'due') {
        return dueDateLabel(assignment, locale, t);
    }

    if (!assignment.displayDate) {
        return t(`dates.${assignment.dateKind}_missing`);
    }

    return t(`dates.${assignment.dateKind}`, {
        date: formatDateTime(assignment.displayDate, locale),
    });
}

function dueDateLabel(
    assignment: AssignmentItem,
    locale: string,
    t: ReturnType<typeof useTranslation>['t'],
) {
    if (
        !assignment.displayDate ||
        assignment.deadlineBucket === 'no_due_date'
    ) {
        return t('dates.no_due_date');
    }

    if (assignment.deadlineBucket === 'overdue') {
        return t('dates.overdue', {
            date: formatDateTime(assignment.displayDate, locale),
        });
    }

    if (assignment.deadlineBucket === 'today') {
        return t('dates.due_today', {
            date: formatDateTime(assignment.displayDate, locale),
        });
    }

    if (assignment.deadlineBucket === 'tomorrow') {
        return t('dates.due_tomorrow', {
            date: formatDateTime(assignment.displayDate, locale),
        });
    }

    return t('dates.due', {
        date: formatDateTime(assignment.displayDate, locale),
    });
}

function deadlineGroups(assignments: AssignmentItem[]) {
    const buckets: DeadlineBucket[] = [
        'overdue',
        'today',
        'tomorrow',
        'this_week',
        'later',
        'no_due_date',
    ];

    return buckets
        .map((bucket) => ({
            bucket,
            items: assignments.filter(
                (assignment) => assignment.deadlineBucket === bucket,
            ),
        }))
        .filter((group) => group.items.length > 0);
}

function helperText(
    assignment: AssignmentItem,
    t: ReturnType<typeof useTranslation>['t'],
) {
    if (assignment.action === 'review_feedback') {
        return assignment.feedbackReadAt
            ? t('helpers.feedback_read')
            : t('helpers.feedback_unread');
    }

    if (assignment.action === 'view_result') {
        return assignment.feedbackReadAt
            ? t('helpers.result_reviewed')
            : t('helpers.result_unread');
    }

    if (assignment.action === 'revise_submission') {
        return t('helpers.revision');
    }

    if (
        assignment.submissionStatus === 'submitted' ||
        assignment.submissionStatus === 'resubmitted' ||
        assignment.submissionStatus === 'late'
    ) {
        return t('helpers.waiting_review');
    }

    if (assignment.workflow === 'needs_revision') {
        return t('helpers.revision');
    }

    if (assignment.workflow === 'late') {
        return t('helpers.late');
    }

    if (assignment.workflow === 'closed') {
        return t('helpers.closed');
    }

    if (assignment.deadlineBucket === 'overdue') {
        return t('helpers.overdue');
    }

    if (assignment.deadlineBucket === 'today') {
        return t('helpers.due_today');
    }

    if (assignment.submissionStatus === 'draft') {
        return t('helpers.draft');
    }

    return t('helpers.open');
}

function emptySummary(): AssignmentSummary {
    return {
        closed: 0,
        draft: 0,
        inReview: 0,
        late: 0,
        needsRevision: 0,
        results: 0,
        returned: 0,
        submitted: 0,
        toDoBucket: 0,
        toDo: 0,
        total: 0,
        unreadFeedback: 0,
    };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Assignments', href: '#' }];

AssignmentsIndex.layout = { breadcrumbs };
