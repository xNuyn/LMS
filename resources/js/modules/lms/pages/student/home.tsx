import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    Bell,
    BookOpenCheck,
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    ChevronRight,
    ClipboardCheck,
    FileCheck2,
    GraduationCap,
    HelpCircle,
    ListChecks,
    MessageSquareText,
    Play,
    RotateCcw,
    Sparkles,
} from 'lucide-react';
import { LmsEmptyState } from '@/modules/lms/components/common';
import {
    StudentCallout,
    StudentHero,
    StudentProgressBar,
    StudentProgressRing,
    StudentSidePanel,
    StudentStatCard,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { home as studentHome } from '@/routes/lms/student';
import {
    index as studentAssignmentsIndex,
    show as studentAssignmentShow,
} from '@/routes/lms/student/assignments';
import { attempt as studentAssignmentQuizAttempt } from '@/routes/lms/student/assignments/quiz';
import { index as studentClassesIndex } from '@/routes/lms/student/classes';
import { show as studentCourseShow } from '@/routes/lms/student/classes/curriculum';
import { show as studentLessonShow } from '@/routes/lms/student/classes/curriculum/lessons';
import {
    index as studentFeedbackIndex,
    show as studentFeedbackShow,
} from '@/routes/lms/student/feedback';
import { index as studentNotificationsIndex } from '@/routes/lms/student/notifications';
import { index as studentProgressIndex } from '@/routes/lms/student/progress';
import { result as studentQuizResult } from '@/routes/lms/student/quiz-attempts';
import type { BreadcrumbItem } from '@/shared/types';
import type { NotificationCenter } from '@/shared/types/auth';

type LearningAction = 'continue' | 'review' | 'start' | 'view';
type AssignmentAction =
    | 'continue_draft'
    | 'open_assignment'
    | 'resubmit_assignment'
    | 'start_quiz';
type DeadlineBucket =
    | 'later'
    | 'no_due_date'
    | 'overdue'
    | 'this_week'
    | 'today'
    | 'tomorrow';
type GreetingPeriod = 'afternoon' | 'evening' | 'morning' | 'noon';

type LessonReference = {
    id: string;
    title: string;
};

type LearningItem = {
    action: LearningAction;
    classroomId: string;
    classroomCourseId: string;
    classroomName?: string | null;
    id: string;
    lastActivityAt?: string | null;
    progress: {
        completedLessons: number;
        completionRate: number;
        status: string;
        totalLessons: number;
    };
    resumeLesson?: LessonReference | null;
    title: string;
};

type ActionItem = {
    action: AssignmentAction;
    classroomName?: string | null;
    deadlineBucket: DeadlineBucket;
    dueAt?: string | null;
    id: string;
    itemType: 'assignment' | 'quiz';
    submissionStatus: string;
    title: string;
    workflow: string;
};

type FeedbackItem = {
    action?: 'review_and_resubmit' | 'review_feedback' | 'view_quiz_result';
    assignmentTitle?: string | null;
    classroomName?: string | null;
    feedbackReadAt?: string | null;
    id: string;
    itemType?: 'assignment' | 'quiz';
    quizAttemptId?: string | null;
    returnedAt?: string | null;
    status: string;
};

type HomeNextAction =
    | (ActionItem & { type: 'assignment' })
    | (FeedbackItem & { type: 'feedback' })
    | (LearningItem & { type: 'learning' })
    | null;

type StudentHomeProps = {
    activeClasses: Array<{ code: string; id: string; name: string }>;
    activeCourses: LearningItem[];
    continueLearning?: LearningItem | null;
    continueLearningItems?: LearningItem[];
    feedbackSummary?: {
        count: number;
        items: FeedbackItem[];
    };
    learner?: {
        name?: string | null;
    };
    nextAction?: HomeNextAction;
    nextActions: ActionItem[];
    notificationCenter?: NotificationCenter;
    onboarding: {
        showProfilePrompt: boolean;
        showWelcome: boolean;
    };
    openAssignmentCount?: number;
    progressSummary: {
        activeCourses: number;
        completedLessons: number;
        completionRate: number;
        totalLessons: number;
    };
    recentActivity?: RecentActivityItem[];
    upcomingWork?: {
        items: ActionItem[];
        summary: UpcomingWorkSummary;
        timezone: string;
    };
};

type RecentActivityItem = {
    id: string;
    occurredAt?: string | null;
    subtitle?: string | null;
    targetUrl?: string | null;
    title?: string | null;
    type: string;
};

type UpcomingWorkSummary = {
    later: number;
    noDueDate: number;
    overdue: number;
    thisWeek: number;
    today: number;
    tomorrow: number;
    total: number;
};

export default function StudentHome({
    activeClasses,
    continueLearning,
    continueLearningItems = [],
    feedbackSummary = { count: 0, items: [] },
    learner,
    nextAction = null,
    nextActions,
    notificationCenter = { items: [], unreadCount: 0 },
    onboarding,
    openAssignmentCount = nextActions.length,
    progressSummary,
    recentActivity = [],
    upcomingWork = {
        items: nextActions,
        summary: emptyUpcomingSummary(),
        timezone: 'UTC',
    },
}: StudentHomeProps) {
    const { locale, t } = useTranslation();
    const heroActionHref = nextActionHref(nextAction, continueLearning);
    const heroActionLabel = nextAction
        ? nextActionActionLabel(nextAction, t)
        : t('actions.view_classes');
    const heroActionIcon = renderNextActionIcon(nextAction);
    const greetingPeriod = getGreetingPeriod(new Date());
    const stats = [
        {
            accent: 'focus',
            description: t('cards.classes.description'),
            href: studentClassesIndex(),
            icon: CalendarDays,
            key: 'classes',
            value: activeClasses.length,
        },
        {
            accent: 'learning',
            description: t('cards.lessons.description', {
                completed: progressSummary.completedLessons,
                total: progressSummary.totalLessons,
            }),
            href: studentProgressIndex(),
            icon: BookOpenCheck,
            key: 'lessons',
            value: `${progressSummary.completedLessons} / ${progressSummary.totalLessons}`,
        },
        {
            accent: 'warning',
            description:
                openAssignmentCount > 0
                    ? t('cards.assignments.description', {
                          count: openAssignmentCount,
                      })
                    : t('cards.assignments.empty_description'),
            href: studentAssignmentsIndex(),
            icon: ClipboardCheck,
            key: 'assignments',
            value: openAssignmentCount,
        },
        ...(feedbackSummary.count > 0
            ? [
                  {
                      accent: 'feedback' as const,
                      description: t('cards.feedback.description', {
                          count: feedbackSummary.count,
                      }),
                      href: studentFeedbackIndex(),
                      icon: MessageSquareText,
                      key: 'feedback',
                      value: feedbackSummary.count,
                  },
              ]
            : []),
    ] as const;

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-col gap-6">
                <StudentHero
                    badge={
                        <Badge variant="secondary" className="w-fit">
                            {t('hero.badge')}
                        </Badge>
                    }
                    title={
                        onboarding.showWelcome
                            ? t('hero.first_time_title')
                            : t('hero.title', {
                                  greeting: t(
                                      `hero.greetings.${greetingPeriod}`,
                                  ),
                                  name: learner?.name ?? t('hero.default_name'),
                              })
                    }
                    description={
                        <div className="space-y-4">
                            <p>
                                {onboarding.showWelcome
                                    ? t('hero.first_time_description')
                                    : t('hero.description', {
                                          assignments: openAssignmentCount,
                                          feedback: feedbackSummary.count,
                                          courses:
                                              progressSummary.activeCourses,
                                      })}
                            </p>
                            <HeroNextAction
                                locale={locale}
                                nextAction={nextAction}
                                t={t}
                            />
                        </div>
                    }
                    action={
                        <Button asChild size="lg">
                            <Link href={heroActionHref}>
                                {heroActionIcon}
                                {heroActionLabel}
                                <ChevronRight className="size-4" />
                            </Link>
                        </Button>
                    }
                    aside={
                        <div className="student-card rounded-3xl border p-4">
                            <div className="flex items-center gap-4">
                                <StudentProgressRing
                                    value={progressSummary.completionRate}
                                    label={t('hero.progress_label')}
                                    size="sm"
                                />
                                <div className="min-w-0 space-y-1">
                                    <p className="text-sm font-semibold">
                                        {t('hero.progress_title')}
                                    </p>
                                    <p className="text-sm leading-6 text-muted-foreground">
                                        {t('hero.progress_scope', {
                                            completed:
                                                progressSummary.completedLessons,
                                            total: progressSummary.totalLessons,
                                        })}
                                    </p>
                                </div>
                            </div>
                        </div>
                    }
                />

                <section className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:items-start xl:gap-8">
                    <div className="space-y-6">
                        <div className="grid gap-5 md:grid-cols-3 xl:grid-cols-4">
                            {stats.map((item) => (
                                <Link
                                    key={item.key}
                                    href={item.href}
                                    className="group block h-full rounded-3xl focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
                                >
                                    <StudentStatCard
                                        className="transition-colors group-hover:border-[var(--student-focus)]/50"
                                        icon={item.icon}
                                        label={t(`cards.${item.key}.title`)}
                                        value={item.value}
                                        description={
                                            <span className="inline-flex items-center gap-1">
                                                {item.description}
                                                <ArrowRight className="size-3.5" />
                                            </span>
                                        }
                                        accent={item.accent}
                                    />
                                </Link>
                            ))}
                        </div>

                        <ContinueLearningSection
                            items={continueLearningItems}
                            t={t}
                        />
                    </div>

                    <aside className="space-y-6 lg:sticky lg:top-24 lg:h-fit">
                        <ActionItemsPanel
                            items={nextActions}
                            locale={locale}
                            nextLearning={continueLearning}
                            summary={upcomingWork.summary}
                            t={t}
                        />

                        <NotificationsPanel
                            notificationCenter={notificationCenter}
                            locale={locale}
                            t={t}
                        />

                        <RecentActivityPanel
                            items={recentActivity}
                            locale={locale}
                            t={t}
                        />
                    </aside>
                </section>

                {onboarding.showProfilePrompt ? (
                    <StudentCallout
                        icon={GraduationCap}
                        title={t('profile_prompt.title')}
                        description={t('profile_prompt.description')}
                        tone="success"
                    />
                ) : null}
            </div>
        </>
    );
}

function HeroNextAction({
    locale,
    nextAction,
    t,
}: {
    locale: string;
    nextAction: HomeNextAction;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    if (nextAction === null) {
        return (
            <div className="rounded-2xl border bg-background/30 p-4">
                <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                    {t('next_action.title')}
                </p>
                <p className="mt-1 text-sm font-semibold">
                    {t('next_action.empty_title')}
                </p>
                <p className="mt-1 text-sm text-muted-foreground">
                    {t('next_action.empty_description')}
                </p>
            </div>
        );
    }

    if (nextAction.type === 'assignment') {
        return (
            <div className="rounded-2xl border border-[var(--student-warning)]/40 bg-background/30 p-4">
                <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                    {t('next_action.title')}
                </p>
                <p className="mt-1 text-sm font-semibold">{nextAction.title}</p>
                <p className="mt-1 text-sm text-muted-foreground">
                    {nextAction.classroomName ?? t('action_items.no_classroom')}
                    {nextAction.dueAt
                        ? ` · ${deadlineLabel(nextAction, locale, t)}`
                        : ` · ${t('deadline_buckets.no_due_date')}`}
                </p>
            </div>
        );
    }

    if (nextAction.type === 'feedback') {
        return (
            <div className="rounded-2xl border border-[var(--student-feedback)]/40 bg-background/30 p-4">
                <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                    {t('next_action.title')}
                </p>
                <p className="mt-1 text-sm font-semibold">
                    {nextAction.assignmentTitle ?? t('feedback.untitled')}
                </p>
                <p className="mt-1 text-sm text-muted-foreground">
                    {nextAction.classroomName ?? t('feedback.no_classroom')}
                </p>
            </div>
        );
    }

    return (
        <div className="rounded-2xl border border-[var(--student-learning)]/30 bg-background/30 p-4">
            <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                {t('next_action.title')}
            </p>
            <p className="mt-1 text-sm font-semibold">{nextAction.title}</p>
            <p className="mt-1 text-sm text-muted-foreground">
                {nextAction.resumeLesson
                    ? t('next_action.next_lesson', {
                          title: nextAction.resumeLesson.title,
                      })
                    : (nextAction.classroomName ??
                      t('continue_learning.no_classroom'))}
            </p>
        </div>
    );
}

function ContinueLearningSection({
    items,
    t,
}: {
    items: LearningItem[];
    t: ReturnType<typeof useTranslation>['t'];
}) {
    return (
        <section className="student-card rounded-3xl border p-5 sm:p-6">
            <div className="mb-5 flex flex-wrap items-start justify-between gap-4">
                <div className="flex min-w-0 items-start gap-3">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                        <Play className="size-5" />
                    </span>
                    <div className="min-w-0">
                        <h2 className="text-base font-semibold">
                            {t('continue_learning.title')}
                        </h2>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('continue_learning.description')}
                        </p>
                    </div>
                </div>
                <Button asChild variant="outline" size="sm">
                    <Link href={studentProgressIndex()}>
                        {t('continue_learning.view_progress')}
                    </Link>
                </Button>
            </div>

            {items.length === 0 ? (
                <LmsEmptyState
                    size="compact"
                    title={t('continue_learning.empty_title')}
                    description={t('continue_learning.empty_description')}
                />
            ) : (
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {items.map((item) => (
                        <LearningCard
                            key={`${item.classroomId}-${item.id}`}
                            item={item}
                            t={t}
                        />
                    ))}
                </div>
            )}
        </section>
    );
}

function LearningCard({
    item,
    t,
}: {
    item: LearningItem;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const href = learningHref(item);
    const ActionIcon =
        item.action === 'review'
            ? RotateCcw
            : item.action === 'start'
              ? Play
              : BookOpenCheck;

    return (
        <Link
            href={href}
            className="group flex h-full flex-col justify-between rounded-2xl border bg-[var(--student-surface)] p-4 transition-colors hover:border-[var(--student-learning)]/50 focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
        >
            <div className="space-y-3">
                <div className="min-w-0">
                    <h3 className="line-clamp-3 text-sm leading-6 font-semibold">
                        {item.title}
                    </h3>
                    <p className="mt-1 text-xs text-muted-foreground">
                        {item.classroomName ??
                            t('continue_learning.no_classroom')}
                    </p>
                </div>
                <StudentProgressBar
                    value={item.progress.completionRate}
                    label={t('continue_learning.progress', {
                        completed: item.progress.completedLessons,
                        total: item.progress.totalLessons,
                    })}
                />
                <p className="text-sm leading-6 text-muted-foreground">
                    {item.resumeLesson
                        ? t('continue_learning.next_lesson', {
                              title: item.resumeLesson.title,
                          })
                        : t('continue_learning.no_next_lesson')}
                </p>
            </div>
            <span className="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-[var(--student-learning)]">
                <ActionIcon className="size-4" />
                {t(`continue_learning.actions.${item.action}`)}
                <ArrowRight className="size-4 transition-transform group-hover:translate-x-0.5" />
            </span>
        </Link>
    );
}

function ActionItemsPanel({
    items,
    locale,
    nextLearning,
    summary,
    t,
}: {
    items: ActionItem[];
    locale: string;
    nextLearning?: LearningItem | null;
    summary: UpcomingWorkSummary;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    return (
        <StudentSidePanel
            icon={<ListChecks className="size-5" />}
            title={t('upcoming_work.title')}
            description={
                items.length === 0
                    ? t('upcoming_work.empty_description')
                    : t('upcoming_work.description')
            }
            action={
                <Button asChild variant="ghost" size="sm">
                    <Link href={studentAssignmentsIndex()}>
                        {t('upcoming_work.view_all')}
                    </Link>
                </Button>
            }
        >
            {items.length === 0 ? (
                <div className="space-y-4">
                    <LmsEmptyState
                        size="compact"
                        title={t('upcoming_work.empty_title')}
                        description={t('upcoming_work.empty_description')}
                    />
                    {nextLearning ? (
                        <Button asChild className="w-full">
                            <Link href={learningHref(nextLearning)}>
                                {t('continue_learning.actions.continue')}
                                <ArrowRight className="size-4" />
                            </Link>
                        </Button>
                    ) : null}
                </div>
            ) : (
                <div className="space-y-4">
                    <div className="grid grid-cols-3 gap-2">
                        <DeadlineMetric
                            label={t('upcoming_work.overdue')}
                            value={summary.overdue}
                            tone={summary.overdue > 0 ? 'danger' : 'muted'}
                        />
                        <DeadlineMetric
                            label={t('upcoming_work.today')}
                            value={summary.today}
                            tone={summary.today > 0 ? 'warning' : 'muted'}
                        />
                        <DeadlineMetric
                            label={t('upcoming_work.this_week')}
                            value={summary.thisWeek}
                            tone="muted"
                        />
                    </div>
                    {items.map((item) => (
                        <ActionItemCard
                            key={item.id}
                            item={item}
                            locale={locale}
                            t={t}
                        />
                    ))}
                </div>
            )}
        </StudentSidePanel>
    );
}

function ActionItemCard({
    item,
    locale,
    t,
}: {
    item: ActionItem;
    locale: string;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const ItemIcon = item.itemType === 'quiz' ? HelpCircle : ClipboardCheck;
    const isOverdue = item.deadlineBucket === 'overdue';

    return (
        <Link
            href={assignmentActionHref(item)}
            className="group block rounded-2xl border bg-[var(--student-surface)] p-4 transition-colors hover:border-[var(--student-warning)]/60 focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
        >
            <div className="flex items-start gap-3">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-warning)]/15 text-[var(--student-warning)]">
                    <ItemIcon className="size-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-start justify-between gap-2">
                        <h3 className="text-sm leading-6 font-semibold">
                            {item.title}
                        </h3>
                        <Badge
                            variant={isOverdue ? 'destructive' : 'outline'}
                            className={
                                isOverdue
                                    ? ''
                                    : 'border-[var(--student-warning)]/30 bg-[var(--student-warning)]/10 text-[var(--student-warning)]'
                            }
                        >
                            {t(`deadline_buckets.${item.deadlineBucket}`)}
                        </Badge>
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        {item.classroomName ?? t('action_items.no_classroom')}
                    </p>
                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                            {isOverdue ? (
                                <AlertTriangle className="size-3.5" />
                            ) : (
                                <CalendarClock className="size-3.5" />
                            )}
                            {item.dueAt
                                ? deadlineLabel(item, locale, t)
                                : t('deadline_buckets.no_due_date')}
                        </span>
                        <span className="inline-flex items-center gap-1 text-sm font-semibold text-[var(--student-warning)]">
                            {t(`actions.${item.action}`)}
                            <ArrowRight className="size-4 transition-transform group-hover:translate-x-0.5" />
                        </span>
                    </div>
                </div>
            </div>
        </Link>
    );
}

function NotificationsPanel({
    notificationCenter,
    locale,
    t,
}: {
    notificationCenter: NotificationCenter;
    locale: string;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const items = notificationCenter.items.slice(0, 3);

    return (
        <StudentSidePanel
            icon={<Bell className="size-5" />}
            title={t('notifications.title')}
            description={t('notifications.description', {
                count: notificationCenter.unreadCount,
            })}
            action={
                <Button asChild variant="ghost" size="sm">
                    <Link href={studentNotificationsIndex()}>
                        {t('notifications.view_all')}
                    </Link>
                </Button>
            }
        >
            {items.length === 0 ? (
                <LmsEmptyState
                    size="compact"
                    title={t('notifications.empty_title')}
                    description={t('notifications.empty_description')}
                />
            ) : (
                <div className="space-y-3">
                    {items.map((item) => (
                        <Link
                            key={item.id}
                            href={item.url ?? studentNotificationsIndex()}
                            className="block rounded-2xl border bg-[var(--student-surface)] p-4 transition-colors hover:border-[var(--student-focus)]/60 focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <h3 className="line-clamp-2 text-sm leading-6 font-semibold">
                                        {item.title}
                                    </h3>
                                    {item.body ? (
                                        <p className="mt-1 line-clamp-2 text-xs text-muted-foreground">
                                            {item.body}
                                        </p>
                                    ) : null}
                                </div>
                                <Badge
                                    variant={
                                        item.readAt === null
                                            ? 'default'
                                            : 'outline'
                                    }
                                >
                                    {item.readAt === null
                                        ? t('notifications.unread')
                                        : t('notifications.read')}
                                </Badge>
                            </div>
                            <p className="mt-3 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                <span>{item.category}</span>
                                {item.createdAt ? (
                                    <>
                                        <span aria-hidden="true">·</span>
                                        <span>
                                            {formatDateTime(
                                                item.createdAt,
                                                locale,
                                            )}
                                        </span>
                                    </>
                                ) : null}
                            </p>
                        </Link>
                    ))}
                </div>
            )}
        </StudentSidePanel>
    );
}

function RecentActivityPanel({
    items,
    locale,
    t,
}: {
    items: RecentActivityItem[];
    locale: string;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    return (
        <StudentSidePanel
            icon={<Sparkles className="size-5" />}
            title={t('recent_activity.title')}
            description={t('recent_activity.description')}
            action={
                <Button asChild variant="ghost" size="sm">
                    <Link href={studentProgressIndex()}>
                        {t('recent_activity.view_all')}
                    </Link>
                </Button>
            }
        >
            {items.length === 0 ? (
                <LmsEmptyState
                    size="compact"
                    title={t('recent_activity.empty_title')}
                    description={t('recent_activity.empty_description')}
                />
            ) : (
                <div className="space-y-3">
                    {items.slice(0, 5).map((item) => {
                        const ItemIcon = activityIcon(item.type);

                        return (
                            <Link
                                key={item.id}
                                href={item.targetUrl ?? studentProgressIndex()}
                                className="group block rounded-2xl border bg-[var(--student-surface)] p-4 transition-colors hover:border-[var(--student-learning)]/50 focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
                            >
                                <div className="flex items-start gap-3">
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                                        <ItemIcon className="size-5" />
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <h3 className="line-clamp-2 text-sm leading-6 font-semibold">
                                                {item.title ??
                                                    t(
                                                        'recent_activity.untitled',
                                                    )}
                                            </h3>
                                            <Badge variant="outline">
                                                {activityLabel(item.type, t)}
                                            </Badge>
                                        </div>
                                        {item.subtitle ? (
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {item.subtitle}
                                            </p>
                                        ) : null}
                                        {item.occurredAt ? (
                                            <p className="mt-3 text-xs text-muted-foreground">
                                                {formatDateTime(
                                                    item.occurredAt,
                                                    locale,
                                                )}
                                            </p>
                                        ) : null}
                                    </div>
                                </div>
                            </Link>
                        );
                    })}
                </div>
            )}
        </StudentSidePanel>
    );
}

function nextActionHref(
    nextAction: HomeNextAction,
    fallbackLearning?: LearningItem | null,
) {
    if (nextAction?.type === 'assignment') {
        return assignmentActionHref(nextAction);
    }

    if (nextAction?.type === 'feedback') {
        return feedbackActionHref(nextAction);
    }

    if (nextAction?.type === 'learning') {
        return learningHref(nextAction);
    }

    if (fallbackLearning) {
        return learningHref(fallbackLearning);
    }

    return studentClassesIndex();
}

function assignmentActionHref(item: Pick<ActionItem, 'action' | 'id'>) {
    if (item.action === 'start_quiz') {
        return studentAssignmentQuizAttempt(item.id);
    }

    return studentAssignmentShow(item.id);
}

function feedbackActionHref(item: FeedbackItem) {
    if (
        item.action === 'view_quiz_result' &&
        item.itemType === 'quiz' &&
        item.quizAttemptId
    ) {
        return studentQuizResult(item.quizAttemptId);
    }

    return studentFeedbackShow(item.id);
}

function learningHref(item: LearningItem) {
    if (item.resumeLesson && item.action !== 'review') {
        return studentLessonShow([
            item.classroomId,
            item.classroomCourseId,
            item.resumeLesson.id,
        ]);
    }

    return studentCourseShow([item.classroomId, item.classroomCourseId]);
}

function nextActionActionLabel(
    nextAction: HomeNextAction,
    t: ReturnType<typeof useTranslation>['t'],
) {
    if (nextAction?.type === 'assignment') {
        return t(`actions.${nextAction.action}`);
    }

    if (nextAction?.type === 'learning') {
        return t(`continue_learning.actions.${nextAction.action}`);
    }

    if (nextAction?.type === 'feedback') {
        if (nextAction.action === 'view_quiz_result') {
            return t('actions.view_quiz_result');
        }

        if (
            nextAction.status === 'needs_revision' ||
            nextAction.action === 'review_and_resubmit'
        ) {
            return t('actions.review_and_resubmit');
        }

        return t('actions.review_feedback');
    }

    return t('actions.view_classes');
}

function activityIcon(type: string) {
    if (type === 'lesson_completed') {
        return BookOpenCheck;
    }

    if (type === 'quiz_submitted') {
        return HelpCircle;
    }

    if (type === 'assignment_submitted' || type === 'assignment_resubmitted') {
        return FileCheck2;
    }

    if (type === 'feedback_read') {
        return MessageSquareText;
    }

    return CheckCircle2;
}

function activityLabel(
    type: string,
    t: ReturnType<typeof useTranslation>['t'],
) {
    if (
        [
            'assignment_resubmitted',
            'assignment_submitted',
            'feedback_read',
            'lesson_completed',
            'quiz_submitted',
        ].includes(type)
    ) {
        return t(`recent_activity.types.${type}`);
    }

    return t('recent_activity.types.activity');
}

function renderNextActionIcon(nextAction: HomeNextAction) {
    if (nextAction?.type === 'assignment') {
        return nextAction.itemType === 'quiz' ? (
            <HelpCircle className="size-4" />
        ) : (
            <ClipboardCheck className="size-4" />
        );
    }

    if (nextAction?.type === 'learning') {
        return nextAction.action === 'review' ? (
            <RotateCcw className="size-4" />
        ) : (
            <Play className="size-4" />
        );
    }

    if (nextAction?.type === 'feedback') {
        return <MessageSquareText className="size-4" />;
    }

    return <CheckCircle2 className="size-4" />;
}

function DeadlineMetric({
    label,
    tone,
    value,
}: {
    label: string;
    tone: 'danger' | 'muted' | 'warning';
    value: number;
}) {
    return (
        <div
            className={
                tone === 'danger'
                    ? 'rounded-2xl border border-destructive/30 bg-destructive/10 p-3 text-center text-destructive'
                    : tone === 'warning'
                      ? 'rounded-2xl border border-[var(--student-warning)]/30 bg-[var(--student-warning)]/10 p-3 text-center text-[var(--student-warning)]'
                      : 'rounded-2xl border bg-[var(--student-surface)] p-3 text-center text-muted-foreground'
            }
        >
            <p className="text-base font-semibold">{value}</p>
            <p className="text-xs font-medium">{label}</p>
        </div>
    );
}

function deadlineLabel(
    item: Pick<ActionItem, 'deadlineBucket' | 'dueAt'>,
    locale: string,
    t: ReturnType<typeof useTranslation>['t'],
) {
    if (!item.dueAt || item.deadlineBucket === 'no_due_date') {
        return t('deadline_buckets.no_due_date');
    }

    if (item.deadlineBucket === 'overdue') {
        return t('deadline_labels.overdue', {
            date: formatDateTime(item.dueAt, locale),
        });
    }

    if (item.deadlineBucket === 'today') {
        return t('deadline_labels.today', {
            date: formatDateTime(item.dueAt, locale),
        });
    }

    if (item.deadlineBucket === 'tomorrow') {
        return t('deadline_labels.tomorrow', {
            date: formatDateTime(item.dueAt, locale),
        });
    }

    if (item.deadlineBucket === 'this_week') {
        return t('deadline_labels.this_week', {
            date: formatDateTime(item.dueAt, locale),
        });
    }

    return t('deadline_labels.later', {
        date: formatDateTime(item.dueAt, locale),
    });
}

function emptyUpcomingSummary(): UpcomingWorkSummary {
    return {
        later: 0,
        noDueDate: 0,
        overdue: 0,
        thisWeek: 0,
        today: 0,
        tomorrow: 0,
        total: 0,
    };
}

function getGreetingPeriod(date: Date): GreetingPeriod {
    const hour = date.getHours();

    if (hour >= 5 && hour < 11) {
        return 'morning';
    }

    if (hour >= 11 && hour < 13) {
        return 'noon';
    }

    if (hour >= 13 && hour < 18) {
        return 'afternoon';
    }

    return 'evening';
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Student',
        href: studentHome(),
    },
];

StudentHome.layout = {
    breadcrumbs,
};
