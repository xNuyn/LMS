import { Head, Link } from '@inertiajs/react';
import {
    Activity,
    ArrowRight,
    BarChart3,
    BookOpenCheck,
    CheckCircle2,
    ClipboardCheck,
    Clock3,
    MessageSquareText,
    Play,
    RotateCcw,
    UsersRound,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { LmsEmptyState } from '@/modules/lms/components/common';
import {
    StudentPageHeader,
    StudentProgressBar,
    StudentProgressRing,
    StudentSidePanel,
    StudentStatCard,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { cn } from '@/shared/lib/utils';
import { show as assignmentShow } from '@/routes/lms/student/assignments';
import { index as assignmentsIndex } from '@/routes/lms/student/assignments';
import { index as studentClassesIndex } from '@/routes/lms/student/classes';
import { show as studentClassShow } from '@/routes/lms/student/classes';
import { show as legacyStudentCourseShow } from '@/routes/lms/student/classes/courses';
import { show as studentCourseShow } from '@/routes/lms/student/classes/curriculum';
import { show as studentLessonShow } from '@/routes/lms/student/classes/curriculum/lessons';
import type { BreadcrumbItem } from '@/shared/types';

type CourseAction = 'continue' | 'review' | 'start' | 'view';
type CourseFilter = 'all' | 'completed' | 'in_progress' | 'not_started';
type StudentRoute = ReturnType<typeof studentClassesIndex>;
type Translate = ReturnType<typeof useTranslation>['t'];
type StatItem = {
    accent: 'feedback' | 'focus' | 'learning' | 'warning';
    description: string;
    href?: StudentRoute;
    icon: typeof UsersRound;
    key:
        | 'activeClasses'
        | 'activeCourses'
        | 'pendingAssignments'
        | 'returnedFeedback';
    muted?: boolean;
    value: number;
};

type LessonReference = {
    id: string;
    title: string;
};

type PendingAssignment = {
    classroomName?: string | null;
    dueAt?: string | null;
    id: string;
    title: string;
};

type CourseProgressRow = {
    action: CourseAction;
    classroomId: string;
    classroomCourseId: string;
    classroomName?: string | null;
    completedLessons?: number;
    completionRate: number;
    courseId: string;
    courseTitle?: string | null;
    lastActivityAt?: string | null;
    nextLesson?: LessonReference | null;
    pendingAssignments?: number;
    status: string;
    totalLessons?: number;
};

type NextAction =
    | {
          classroomName?: string | null;
          dueAt?: string | null;
          id: string;
          title: string;
          type: 'assignment';
      }
    | {
          action: CourseAction;
          classroomId: string;
          classroomCourseId: string;
          classroomName?: string | null;
          courseId: string;
          courseTitle?: string | null;
          lesson?: LessonReference | null;
          type: 'course';
      }
    | null;

type ProgressIndexProps = {
    activity: Array<{
        assignmentId?: string | null;
        classroomId?: string | null;
        courseId?: string | null;
        feedbackId?: string | null;
        id: string;
        lessonId?: string | null;
        occurredAt?: string | null;
        quizId?: string | null;
        subtitle?: string | null;
        targetUrl?: string | null;
        title?: string | null;
        type?: string | null;
    }>;
    byClass: Array<{
        classroomId: string;
        classroomName: string;
        completedLessons?: number;
        completionRate: number;
        nextAction?: {
            courseId: string;
            courseTitle?: string | null;
            lesson?: LessonReference | null;
            type: CourseAction;
        } | null;
        pendingAssignments?: number;
        totalLessons?: number;
    }>;
    byCourse: CourseProgressRow[];
    nextAction?: NextAction;
    overview: {
        activeClasses: number;
        activeCourses: number;
        completedLessons: number;
        completionRate: number;
        nextMilestone?: {
            percent: number | null;
            remainingLessons: number | null;
        } | null;
        pendingAssignments: number;
        returnedFeedback: number;
        totalLessons: number;
    };
    pendingAssignments?: PendingAssignment[];
};

const courseFilters: CourseFilter[] = [
    'all',
    'in_progress',
    'not_started',
    'completed',
];

export default function ProgressIndex({
    activity,
    byClass,
    byCourse,
    nextAction = null,
    overview,
    pendingAssignments = [],
}: ProgressIndexProps) {
    const { locale, t } = useTranslation();
    const [courseFilter, setCourseFilter] = useState<CourseFilter>('all');
    const sortedCourses = useMemo(
        () => [...byCourse].sort(sortCourseRows),
        [byCourse],
    );
    const filteredCourses = sortedCourses.filter((course) =>
        courseFilter === 'all' ? true : course.status === courseFilter,
    );
    const stats: StatItem[] = [
        {
            accent: 'learning',
            description: t('overview.activeClassesDescription'),
            href: studentClassesIndex(),
            icon: UsersRound,
            key: 'activeClasses',
            value: overview.activeClasses,
        },
        {
            accent: 'focus',
            description: t('overview.activeCoursesDescription'),
            icon: BookOpenCheck,
            key: 'activeCourses',
            value: overview.activeCourses,
        },
        {
            accent: 'warning',
            description:
                overview.pendingAssignments > 0
                    ? t('overview.pendingAssignmentsDescription')
                    : t('overview.noPendingAssignmentsDescription'),
            href: assignmentsIndex(),
            icon: ClipboardCheck,
            key: 'pendingAssignments',
            value: overview.pendingAssignments,
        },
        {
            accent: 'feedback',
            description:
                overview.returnedFeedback > 0
                    ? t('overview.returnedFeedbackDescription')
                    : t('overview.noReturnedFeedbackDescription'),
            icon: MessageSquareText,
            key: 'returnedFeedback',
            muted: overview.returnedFeedback === 0,
            value: overview.returnedFeedback,
        },
    ];

    return (
        <>
            <Head title={t('head')} />
            <div className="space-y-6">
                <StudentPageHeader
                    eyebrow={t('eyebrow')}
                    title={t('title')}
                    description={t('overview.scope', {
                        classes: overview.activeClasses,
                        completed: overview.completedLessons,
                        total: overview.totalLessons,
                    })}
                    badge={
                        <Badge variant="secondary">
                            {t('overview.lessons', {
                                completed: overview.completedLessons,
                                total: overview.totalLessons,
                            })}
                        </Badge>
                    }
                />

                <NextActionPanel
                    nextAction={nextAction}
                    pendingCount={overview.pendingAssignments}
                    t={t}
                />

                <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                    {stats.map((stat) => {
                        const card = (
                            <StudentStatCard
                                accent={stat.accent}
                                className={
                                    stat.muted ? 'opacity-75' : undefined
                                }
                                icon={stat.icon}
                                label={t(`overview.${stat.key}`)}
                                value={stat.value}
                                description={stat.description}
                            />
                        );

                        return stat.href ? (
                            <Link
                                key={stat.key}
                                href={stat.href}
                                className="block h-full rounded-3xl focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
                            >
                                {card}
                            </Link>
                        ) : (
                            <div key={stat.key} className="h-full">
                                {card}
                            </div>
                        );
                    })}
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start xl:gap-8">
                    <section className="space-y-6">
                        <div className="student-card space-y-5 rounded-3xl border p-5">
                            <div className="flex items-center gap-3">
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                                    <UsersRound className="size-5" />
                                </span>
                                <div>
                                    <h2 className="text-base font-semibold">
                                        {t('classes.title')}
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        {t('classes.description')}
                                    </p>
                                </div>
                            </div>
                            {byClass.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('classes.empty_title')}
                                    description={t('classes.empty')}
                                />
                            ) : (
                                <div className="space-y-3">
                                    {byClass.map((item) => (
                                        <Link
                                            key={item.classroomId}
                                            href={studentClassShow(
                                                item.classroomId,
                                            )}
                                            className="block rounded-2xl border bg-[var(--student-surface)] p-4 transition-colors hover:border-[var(--student-focus)]/50 focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
                                        >
                                            <div className="mb-3 flex flex-wrap items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <h3 className="text-sm font-semibold">
                                                        {item.classroomName}
                                                    </h3>
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        {item.nextAction
                                                            ? t(
                                                                  'classes.next',
                                                                  {
                                                                      title:
                                                                          item
                                                                              .nextAction
                                                                              .lesson
                                                                              ?.title ??
                                                                          item
                                                                              .nextAction
                                                                              .courseTitle ??
                                                                          t(
                                                                              'courses.untitled',
                                                                          ),
                                                                  },
                                                              )
                                                            : t(
                                                                  'classes.no_next',
                                                              )}
                                                    </p>
                                                </div>
                                                <div className="flex shrink-0 flex-wrap justify-end gap-2">
                                                    {item.pendingAssignments &&
                                                    item.pendingAssignments >
                                                        0 ? (
                                                        <Badge variant="outline">
                                                            {t(
                                                                'classes.pending_tasks',
                                                                {
                                                                    count: item.pendingAssignments,
                                                                },
                                                            )}
                                                        </Badge>
                                                    ) : null}
                                                    <span className="inline-flex items-center gap-1 text-xs font-semibold text-[var(--student-learning)]">
                                                        {t(
                                                            'classes.view_class',
                                                        )}
                                                        <ArrowRight className="size-3.5" />
                                                    </span>
                                                </div>
                                            </div>
                                            <StudentProgressBar
                                                value={item.completionRate}
                                                label={t('overview.lessons', {
                                                    completed:
                                                        item.completedLessons ??
                                                        0,
                                                    total:
                                                        item.totalLessons ?? 0,
                                                })}
                                            />
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </div>

                        <div className="student-card space-y-5 rounded-3xl border p-5">
                            <div className="flex flex-wrap items-start justify-between gap-4">
                                <div className="flex min-w-0 items-center gap-3">
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-focus)]/10 text-[var(--student-focus)]">
                                        <BookOpenCheck className="size-5" />
                                    </span>
                                    <div>
                                        <h2 className="text-base font-semibold">
                                            {t('courses.title')}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {t('courses.description')}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex rounded-full border bg-background/40 p-1">
                                    {courseFilters.map((filter) => (
                                        <button
                                            key={filter}
                                            type="button"
                                            onClick={() =>
                                                setCourseFilter(filter)
                                            }
                                            className={cn(
                                                'rounded-full px-3 py-1.5 text-xs font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none',
                                                filter === courseFilter
                                                    ? 'bg-[var(--student-focus)] text-black'
                                                    : 'text-muted-foreground hover:text-foreground',
                                            )}
                                        >
                                            {t(`courses.filters.${filter}`)}
                                        </button>
                                    ))}
                                </div>
                            </div>
                            {byCourse.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('courses.empty_title')}
                                    description={t('courses.empty')}
                                />
                            ) : filteredCourses.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('courses.filter_empty_title')}
                                    description={t('courses.filter_empty')}
                                />
                            ) : (
                                <div className="grid gap-5 md:grid-cols-2">
                                    {filteredCourses.map((item) => (
                                        <CourseProgressCard
                                            key={`${item.classroomId}-${item.courseId}`}
                                            course={item}
                                            locale={locale}
                                            t={t}
                                        />
                                    ))}
                                </div>
                            )}
                        </div>
                    </section>

                    <aside className="space-y-6 lg:sticky lg:top-24 lg:h-fit">
                        <StudentSidePanel
                            icon={<BarChart3 className="size-5" />}
                            title={t('overview.completionRate')}
                            description={t('overview.completionDescription')}
                        >
                            <div className="flex justify-center">
                                <StudentProgressRing
                                    value={overview.completionRate}
                                    label={t('overview.completionRate')}
                                />
                            </div>
                            <StudentProgressBar
                                value={overview.completionRate}
                                label={t('overview.lessons', {
                                    completed: overview.completedLessons,
                                    total: overview.totalLessons,
                                })}
                                className="mt-5"
                            />
                            {overview.nextMilestone &&
                            overview.nextMilestone.percent !== null &&
                            overview.nextMilestone.remainingLessons !== null ? (
                                <p className="mt-4 rounded-2xl border bg-[var(--student-surface)] p-3 text-sm leading-6 text-muted-foreground">
                                    {t('overview.next_milestone', {
                                        lessons:
                                            overview.nextMilestone
                                                .remainingLessons,
                                        percent: overview.nextMilestone.percent,
                                    })}
                                </p>
                            ) : null}
                        </StudentSidePanel>

                        <StudentSidePanel
                            icon={<ClipboardCheck className="size-5" />}
                            title={t('pending.title')}
                            description={t('pending.description', {
                                count: overview.pendingAssignments,
                            })}
                            action={
                                <Button asChild variant="ghost" size="sm">
                                    <Link href={assignmentsIndex()}>
                                        {t('pending.view_all')}
                                    </Link>
                                </Button>
                            }
                        >
                            {pendingAssignments.length === 0 ? (
                                <p className="text-sm leading-6 text-muted-foreground">
                                    {t('pending.empty')}
                                </p>
                            ) : (
                                <div className="space-y-3">
                                    {pendingAssignments.map((assignment) => (
                                        <Link
                                            key={assignment.id}
                                            href={assignmentShow(assignment.id)}
                                            className="block rounded-2xl border bg-[var(--student-surface)] p-3 transition-colors hover:border-[var(--student-warning)]/60 focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
                                        >
                                            <p className="text-sm font-semibold">
                                                {assignment.title}
                                            </p>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {assignment.classroomName ??
                                                    t('pending.no_classroom')}
                                            </p>
                                            <p className="mt-2 inline-flex items-center gap-1 text-xs text-muted-foreground">
                                                <Clock3 className="size-3.5" />
                                                {assignment.dueAt
                                                    ? t('pending.due', {
                                                          date: formatDateTime(
                                                              assignment.dueAt,
                                                              locale,
                                                          ),
                                                      })
                                                    : t('pending.no_due_date')}
                                            </p>
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </StudentSidePanel>

                        <StudentSidePanel
                            icon={<Activity className="size-5" />}
                            title={t('activity.title')}
                            description={t('activity.description')}
                        >
                            {activity.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('activity.empty_title')}
                                    description={t('activity.empty')}
                                />
                            ) : (
                                <div className="student-timeline space-y-3">
                                    {activity.map((item) => (
                                        <Link
                                            key={item.id}
                                            href={
                                                item.targetUrl ??
                                                (item.classroomId &&
                                                item.courseId
                                                    ? legacyStudentCourseShow([
                                                          item.classroomId,
                                                          item.courseId,
                                                      ])
                                                    : studentClassesIndex())
                                            }
                                            className="relative flex gap-3 rounded-2xl pl-6 focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
                                        >
                                            <span className="absolute top-3.5 left-0 z-1 size-2.5 rounded-full bg-[var(--student-focus)] ring-4 ring-background" />
                                            <div className="min-w-0 flex-1 rounded-2xl border border-[var(--student-border)] bg-[var(--student-surface)] p-3 transition-colors hover:border-[var(--student-focus)]/50">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <div className="min-w-0 text-sm font-semibold">
                                                        {item.title ??
                                                            t(
                                                                'activity.untitled',
                                                            )}
                                                    </div>
                                                    <div className="shrink-0 text-xs text-muted-foreground">
                                                        {item.occurredAt
                                                            ? formatDateTime(
                                                                  item.occurredAt,
                                                                  locale,
                                                              )
                                                            : t(
                                                                  'activity.no_date',
                                                              )}
                                                    </div>
                                                </div>
                                                <p className="mt-1 text-sm leading-6 text-muted-foreground">
                                                    {t(
                                                        `activity.types.${item.type ?? 'course_progress'}`,
                                                    )}
                                                    {item.subtitle
                                                        ? ` · ${item.subtitle}`
                                                        : ''}
                                                </p>
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </StudentSidePanel>
                    </aside>
                </div>
            </div>
        </>
    );
}

function NextActionPanel({
    nextAction,
    pendingCount,
    t,
}: {
    nextAction: NextAction;
    pendingCount: number;
    t: Translate;
}) {
    if (nextAction === null) {
        return (
            <section className="student-card flex flex-col gap-4 rounded-3xl border p-5 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex items-start gap-3">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                        <CheckCircle2 className="size-5" />
                    </span>
                    <div>
                        <h2 className="text-base font-semibold">
                            {t('nextAction.empty_title')}
                        </h2>
                        <p className="mt-1 text-sm leading-6 text-muted-foreground">
                            {t('nextAction.empty_description')}
                        </p>
                    </div>
                </div>
                <Button asChild variant="outline">
                    <Link href={studentClassesIndex()}>
                        {t('nextAction.go_to_classes')}
                        <ArrowRight className="size-4" />
                    </Link>
                </Button>
            </section>
        );
    }

    if (nextAction.type === 'assignment') {
        return (
            <section className="student-card rounded-3xl border border-[var(--student-warning)]/40 p-5">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-start gap-3">
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-warning)]/15 text-[var(--student-warning)]">
                            <ClipboardCheck className="size-5" />
                        </span>
                        <div>
                            <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                                {t('nextAction.title')}
                            </p>
                            <h2 className="mt-1 text-base font-semibold">
                                {t('nextAction.assignment_title', {
                                    count: pendingCount,
                                })}
                            </h2>
                            <p className="mt-1 text-sm leading-6 text-muted-foreground">
                                {nextAction.title}
                                {nextAction.classroomName
                                    ? ` · ${nextAction.classroomName}`
                                    : ''}
                            </p>
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline">
                            <Link href={assignmentsIndex()}>
                                {t('nextAction.view_tasks')}
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href={assignmentShow(nextAction.id)}>
                                {t('nextAction.view_task')}
                                <ArrowRight className="size-4" />
                            </Link>
                        </Button>
                    </div>
                </div>
            </section>
        );
    }

    const actionHref =
        nextAction.lesson && nextAction.action !== 'review'
            ? studentLessonShow([
                  nextAction.classroomId,
                  nextAction.classroomCourseId,
                  nextAction.lesson.id,
              ])
            : studentCourseShow([
                  nextAction.classroomId,
                  nextAction.classroomCourseId,
              ]);

    return (
        <section className="student-card rounded-3xl border border-[var(--student-learning)]/30 p-5">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex items-start gap-3">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                        {nextAction.action === 'review' ? (
                            <RotateCcw className="size-5" />
                        ) : (
                            <Play className="size-5" />
                        )}
                    </span>
                    <div>
                        <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                            {t('nextAction.title')}
                        </p>
                        <h2 className="mt-1 text-base font-semibold">
                            {nextAction.courseTitle ?? t('courses.untitled')}
                        </h2>
                        <p className="mt-1 text-sm leading-6 text-muted-foreground">
                            {nextAction.lesson
                                ? t('nextAction.next_lesson', {
                                      title: nextAction.lesson.title,
                                  })
                                : (nextAction.classroomName ??
                                  t('nextAction.course_description'))}
                        </p>
                    </div>
                </div>
                <Button asChild>
                    <Link href={actionHref}>
                        {t(`courses.actions.${nextAction.action}`)}
                        <ArrowRight className="size-4" />
                    </Link>
                </Button>
            </div>
        </section>
    );
}

function CourseProgressCard({
    course,
    locale,
    t,
}: {
    course: CourseProgressRow;
    locale: string;
    t: Translate;
}) {
    const href =
        course.nextLesson && course.action !== 'review'
            ? studentLessonShow([
                  course.classroomId,
                  course.classroomCourseId,
                  course.nextLesson.id,
              ])
            : studentCourseShow([course.classroomId, course.classroomCourseId]);
    const nextLabel = course.nextLesson
        ? course.completedLessons && course.completedLessons > 0
            ? t('courses.next_lesson', { title: course.nextLesson.title })
            : t('courses.first_lesson', { title: course.nextLesson.title })
        : t('courses.no_next_lesson');

    return (
        <Link
            href={href}
            className="group block rounded-2xl border bg-[var(--student-surface)] p-5 transition-colors hover:border-[var(--student-focus)]/50 focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
        >
            <div className="mb-4 flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h3 className="line-clamp-2 text-sm leading-6 font-semibold">
                        {course.courseTitle ?? t('courses.untitled')}
                    </h3>
                    <p className="mt-1 text-xs text-muted-foreground">
                        {course.classroomName ??
                            studentLabel(t, 'status', course.status)}
                    </p>
                </div>
                <Badge variant="outline">
                    {studentLabel(t, 'status', course.status)}
                </Badge>
            </div>
            <StudentProgressBar
                value={course.completionRate}
                label={t('overview.lessons', {
                    completed: course.completedLessons ?? 0,
                    total: course.totalLessons ?? 0,
                })}
            />
            <div className="mt-4 space-y-2">
                <p className="text-sm leading-6 text-muted-foreground">
                    {nextLabel}
                </p>
                {course.status === 'not_started' ? (
                    <p className="text-xs text-muted-foreground">
                        {t('courses.not_opened')}
                    </p>
                ) : course.lastActivityAt ? (
                    <p className="text-xs text-muted-foreground">
                        {t('courses.last_activity', {
                            date: formatDateTime(course.lastActivityAt, locale),
                        })}
                    </p>
                ) : null}
            </div>
            <div className="mt-4 flex items-center justify-between gap-3">
                {course.pendingAssignments && course.pendingAssignments > 0 ? (
                    <Badge variant="secondary">
                        {t('courses.pending_tasks', {
                            count: course.pendingAssignments,
                        })}
                    </Badge>
                ) : (
                    <span />
                )}
                <span className="inline-flex items-center gap-1 text-sm font-semibold text-[var(--student-learning)]">
                    {t(`courses.actions.${course.action}`)}
                    <ArrowRight className="size-4 transition-transform group-hover:translate-x-0.5" />
                </span>
            </div>
        </Link>
    );
}

function sortCourseRows(first: CourseProgressRow, second: CourseProgressRow) {
    const priority =
        actionPriority(first.action) - actionPriority(second.action);

    if (priority !== 0) {
        return priority;
    }

    return (
        (second.lastActivityAt ? Date.parse(second.lastActivityAt) : 0) -
        (first.lastActivityAt ? Date.parse(first.lastActivityAt) : 0)
    );
}

function actionPriority(action: CourseAction): number {
    return (
        {
            continue: 0,
            start: 1,
            view: 2,
            review: 3,
        } satisfies Record<CourseAction, number>
    )[action];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Progress', href: '#' }];

ProgressIndex.layout = { breadcrumbs };
