import { Head, Link } from '@inertiajs/react';
import {
    BookOpenCheck,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock3,
    ClipboardCheck,
    FileText,
    Layers3,
    Play,
    RotateCcw,
} from 'lucide-react';
import { LmsEmptyState } from '@/modules/lms/components/common';
import {
    StudentHero,
    StudentLearningCard,
    StudentProgressBar,
    StudentProgressRing,
    StudentSidePanel,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { cn } from '@/shared/lib/utils';
import { show as studentClassShow } from '@/routes/lms/student/classes';
import { show as studentCurriculumLessonShow } from '@/routes/lms/student/classes/curriculum/lessons';
import { result as quizAttemptResult } from '@/routes/lms/student/quiz-attempts';
import type { BreadcrumbItem } from '@/shared/types';
import type { LucideIcon } from 'lucide-react';

type CourseRuntimeProps = {
    classroom: { id: string; name: string };
    course: {
        id: string;
        title: string;
        subtitle?: string | null;
        estimatedDurationMinutes?: number | null;
    };
    classroomCourse: {
        id: string;
    };
    outline: Array<{
        id: string;
        title: string;
        lessonType: string;
        displayOrder: number;
        estimatedDurationMinutes?: number | null;
        attemptStatus?: string | null;
        completed: boolean;
        flashcardCount?: number | null;
        isCurrent: boolean;
        isNext: boolean;
        latestQuizAttemptId?: string | null;
        locked: boolean;
        quiz?: {
            questionCount: number;
            timeLimitMinutes?: number | null;
            attemptLimit?: number | null;
            quizType?: string | null;
        } | null;
        status: string;
    }>;
    progress: {
        progressPercent: number;
        completedLessons: number;
        totalLessons: number;
        status: string;
    };
    resume?: { id: string; title: string } | null;
};

type CourseTranslate = ReturnType<typeof useTranslation>['t'];
type CourseSummaryItem = {
    icon: LucideIcon;
    key: string;
    label: string;
    value: number;
};
type LessonOutlineItem = CourseRuntimeProps['outline'][number];
type LessonViewStatus = 'completed' | 'current' | 'in_progress' | 'available';
type CourseAction = 'resume' | 'review' | 'start';

export default function CourseRuntime({
    classroom,
    classroomCourse,
    course,
    outline,
    progress,
    resume,
}: CourseRuntimeProps) {
    const { t } = useTranslation();
    const hasLessons = outline.length > 0;
    const courseAction = resolveCourseAction(progress, resume, outline);
    const actionLesson = resolveCourseActionLesson(
        courseAction,
        resume,
        outline,
    );
    const totalMinutes =
        course.estimatedDurationMinutes ??
        outline.reduce(
            (total, lesson) => total + (lesson.estimatedDurationMinutes ?? 0),
            0,
        );
    const lessonTypeCounts = outline.reduce<Record<string, number>>(
        (counts, lesson) => ({
            ...counts,
            [lesson.lessonType]: (counts[lesson.lessonType] ?? 0) + 1,
        }),
        {},
    );
    const summaryItems: CourseSummaryItem[] = [
        {
            icon: BookOpenCheck,
            key: 'lessons',
            label: t('summary.labels.lessons'),
            value: outline.length,
        },
        ...(totalMinutes > 0
            ? [
                  {
                      icon: Clock3,
                      key: 'minutes',
                      label: t('summary.labels.minutes'),
                      value: totalMinutes,
                  },
              ]
            : []),
        ...(lessonTypeCounts.text
            ? [
                  {
                      icon: FileText,
                      key: 'readings',
                      label: t('summary.labels.readings'),
                      value: lessonTypeCounts.text,
                  },
              ]
            : []),
        ...(lessonTypeCounts.flashcard
            ? [
                  {
                      icon: Layers3,
                      key: 'flashcards',
                      label: t('summary.labels.flashcards'),
                      value: lessonTypeCounts.flashcard,
                  },
              ]
            : []),
        ...(lessonTypeCounts.quiz
            ? [
                  {
                      icon: ClipboardCheck,
                      key: 'quizzes',
                      label: t('summary.labels.quizzes'),
                      value: lessonTypeCounts.quiz,
                  },
              ]
            : []),
    ];
    const nextLesson = actionLesson ?? null;

    return (
        <>
            <Head title={course.title} />
            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start xl:gap-8">
                <section className="space-y-6">
                    <StudentHero
                        badge={
                            <Badge variant="outline">{classroom.name}</Badge>
                        }
                        title={course.title}
                        description={course.subtitle ?? t('course.no_subtitle')}
                        action={
                            <div className="flex flex-wrap gap-2">
                                {courseAction && actionLesson ? (
                                    <Button asChild size="lg">
                                        <Link
                                            href={studentCurriculumLessonShow([
                                                classroom.id,
                                                classroomCourse.id,
                                                actionLesson.id,
                                            ])}
                                        >
                                            {courseAction === 'review' ? (
                                                <RotateCcw className="size-4" />
                                            ) : (
                                                <Play className="size-4" />
                                            )}
                                            {t(`actions.${courseAction}`)}
                                        </Link>
                                    </Button>
                                ) : null}
                                <Button asChild size="lg" variant="outline">
                                    <Link href={studentClassShow(classroom.id)}>
                                        <ChevronLeft className="size-4" />
                                        {t('actions.back_to_class')}
                                    </Link>
                                </Button>
                            </div>
                        }
                    />

                    <div className="student-card rounded-3xl border p-5 sm:p-6">
                        <div className="mb-6 flex items-center gap-3">
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                                <BookOpenCheck className="size-5" />
                            </span>
                            <div className="min-w-0">
                                <h2 className="text-base font-semibold">
                                    {t('outline.title')}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {t('outline.description')}
                                </p>
                            </div>
                        </div>

                        {hasLessons ? (
                            <>
                                <div className="grid gap-4">
                                    {outline.map((lesson, index) => {
                                        const viewStatus =
                                            lessonViewStatus(lesson);
                                        const status =
                                            viewStatus === 'completed'
                                                ? 'completed'
                                                : 'available';
                                        const Icon = lessonIcon(
                                            lesson.lessonType,
                                            viewStatus,
                                        );
                                        const lessonTitle = splitLessonTitle(
                                            lesson.title,
                                        );
                                        const actionLabel = t(
                                            `outline.actions.${lessonActionKey(
                                                lesson,
                                                viewStatus,
                                            )}`,
                                        );
                                        const metaItems = lessonMetaItems(
                                            lesson,
                                            t,
                                        );
                                        const content = (
                                            <StudentLearningCard
                                                icon={Icon}
                                                iconPosition="top-right"
                                                title={
                                                    <span className="flex min-w-0 flex-wrap items-center gap-2">
                                                        <span className="rounded-full border px-2 py-0.5 font-mono text-xs text-muted-foreground">
                                                            {String(
                                                                index + 1,
                                                            ).padStart(2, '0')}
                                                        </span>
                                                        <span className="min-w-0">
                                                            {lessonTitle.title}
                                                        </span>
                                                    </span>
                                                }
                                                description={
                                                    <LessonDescription
                                                        metaItems={metaItems}
                                                        topic={
                                                            lessonTitle.topic
                                                        }
                                                    />
                                                }
                                                status={status}
                                                className={
                                                    viewStatus === 'current' ||
                                                    viewStatus === 'in_progress'
                                                        ? 'border-[var(--student-learning)]/70 bg-[var(--student-learning)]/5 ring-1 ring-[var(--student-learning)]/20'
                                                        : undefined
                                                }
                                                meta={
                                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                                        <Badge
                                                            variant={
                                                                viewStatus ===
                                                                    'completed' ||
                                                                viewStatus ===
                                                                    'current'
                                                                    ? 'default'
                                                                    : 'outline'
                                                            }
                                                        >
                                                            {t(
                                                                `outline.status.${viewStatus}`,
                                                            )}
                                                        </Badge>
                                                        <span className="inline-flex items-center gap-1 text-sm font-medium text-[var(--student-learning)]">
                                                            {actionLabel}
                                                            <ChevronRight className="size-4" />
                                                        </span>
                                                    </div>
                                                }
                                            />
                                        );

                                        return (
                                            <Link
                                                key={lesson.id}
                                                className="block rounded-2xl focus-visible:ring-2 focus-visible:ring-[var(--student-learning)] focus-visible:ring-offset-2 focus-visible:outline-none"
                                                href={lessonHref(
                                                    classroom.id,
                                                    classroomCourse.id,
                                                    lesson,
                                                    viewStatus,
                                                )}
                                            >
                                                {content}
                                            </Link>
                                        );
                                    })}
                                </div>
                            </>
                        ) : (
                            <LmsEmptyState
                                size="compact"
                                title={t('outline.empty_title')}
                                description={t('outline.empty_description')}
                            />
                        )}
                    </div>
                </section>

                <StudentSidePanel
                    icon={<CheckCircle2 className="size-5" />}
                    title={t('progress.title')}
                    description={t('progress.description')}
                    className="h-fit lg:sticky lg:top-24"
                >
                    <div className="space-y-5">
                        <div className="flex justify-center">
                            <StudentProgressRing
                                value={progress.progressPercent}
                                label={t('progress.title')}
                            />
                        </div>
                        <StudentProgressBar
                            value={progress.progressPercent}
                            label={t('progress.lessons', {
                                completed: progress.completedLessons,
                                total: progress.totalLessons,
                            })}
                        />
                        <div className="rounded-2xl border bg-background/50 p-4">
                            <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                                {t(nextPanelTitleKey(courseAction))}
                            </p>
                            {nextLesson ? (
                                <div className="mt-3 space-y-3">
                                    <div>
                                        <p className="font-semibold">
                                            {
                                                splitLessonTitle(
                                                    nextLesson.title,
                                                ).title
                                            }
                                        </p>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {lessonMetaItems(
                                                nextLesson,
                                                t,
                                            ).join(' · ')}
                                        </p>
                                    </div>
                                    <Button asChild className="w-full">
                                        <Link
                                            href={studentCurriculumLessonShow([
                                                classroom.id,
                                                classroomCourse.id,
                                                nextLesson.id,
                                            ])}
                                        >
                                            {courseAction
                                                ? t(
                                                      `next.actions.${courseAction}`,
                                                  )
                                                : t('actions.start')}
                                            <ChevronRight className="size-4" />
                                        </Link>
                                    </Button>
                                </div>
                            ) : (
                                <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                    {t('next.empty')}
                                </p>
                            )}
                        </div>
                        <div className="rounded-2xl border bg-background/50 p-4">
                            <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                                {t('summary.title')}
                            </p>
                            <CourseSummaryGrid items={summaryItems} compact />
                        </div>
                        {courseAction && actionLesson ? (
                            <Button asChild className="w-full">
                                <Link
                                    href={studentCurriculumLessonShow([
                                        classroom.id,
                                        classroomCourse.id,
                                        actionLesson.id,
                                    ])}
                                >
                                    {t(`actions.${courseAction}`)}
                                    <ChevronRight className="size-4" />
                                </Link>
                            </Button>
                        ) : null}
                    </div>
                </StudentSidePanel>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Course', href: '#' }];

CourseRuntime.layout = { breadcrumbs };

function CourseSummaryGrid({
    compact = false,
    items,
}: {
    compact?: boolean;
    items: CourseSummaryItem[];
}) {
    return (
        <div
            className={cn(
                'grid gap-2',
                compact ? 'mt-3 grid-cols-2' : 'grid-cols-2',
            )}
        >
            {items.map((item) => (
                <CourseSummaryMetric
                    compact={compact}
                    item={item}
                    key={item.key}
                />
            ))}
        </div>
    );
}

function CourseSummaryMetric({
    compact = false,
    item,
}: {
    compact?: boolean;
    item: CourseSummaryItem;
}) {
    const Icon = item.icon;

    return (
        <div
            className={cn(
                'rounded-xl border bg-background/70',
                compact ? 'p-2.5' : 'p-3',
            )}
        >
            <div className="flex items-center justify-between gap-2">
                <span
                    className={cn(
                        'font-semibold text-foreground tabular-nums',
                        compact ? 'text-lg' : 'text-2xl',
                    )}
                >
                    {item.value}
                </span>
                <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                    <Icon className="size-4" />
                </span>
            </div>
            <p className="mt-1 text-xs leading-4 text-muted-foreground">
                {item.label}
            </p>
        </div>
    );
}

function LessonDescription({
    metaItems,
    topic,
}: {
    metaItems: string[];
    topic?: string | null;
}) {
    return (
        <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
            {metaItems.map((item) => (
                <span key={item}>{item}</span>
            ))}
            {topic ? <span>{topic}</span> : null}
        </span>
    );
}

function resolveCourseAction(
    progress: CourseRuntimeProps['progress'],
    resume: CourseRuntimeProps['resume'],
    outline: LessonOutlineItem[],
): CourseAction | null {
    if (outline.length === 0) {
        return null;
    }

    if (
        progress.totalLessons > 0 &&
        progress.completedLessons >= progress.totalLessons
    ) {
        return 'review';
    }

    if (
        progress.completedLessons > 0 ||
        outline.some((lesson) => lesson.attemptStatus === 'started')
    ) {
        return 'resume';
    }

    return 'start';
}

function resolveCourseActionLesson(
    action: CourseAction | null,
    resume: CourseRuntimeProps['resume'],
    outline: LessonOutlineItem[],
): LessonOutlineItem | null {
    if (action === null) {
        return null;
    }

    if (action === 'review') {
        return outline.find((lesson) => lesson.completed) ?? outline[0] ?? null;
    }

    return (
        outline.find((lesson) => lesson.id === resume?.id) ??
        outline.find((lesson) => lesson.status === 'not_started') ??
        null
    );
}

function lessonViewStatus(lesson: LessonOutlineItem): LessonViewStatus {
    if (lesson.completed) {
        return 'completed';
    }

    if (lesson.isCurrent || lesson.status === 'current') {
        return 'current';
    }

    if (lesson.status === 'in_progress') {
        return 'in_progress';
    }

    return 'available';
}

function nextPanelTitleKey(action: CourseAction | null): string {
    if (action === 'resume') {
        return 'next.title_current';
    }

    if (action === 'review') {
        return 'next.title_review';
    }

    return 'next.title';
}

function lessonActionKey(
    lesson: LessonOutlineItem,
    status: LessonViewStatus,
): string {
    if (status === 'completed') {
        return lesson.lessonType === 'quiz' && lesson.latestQuizAttemptId
            ? 'view_result'
            : 'review_lesson';
    }

    if (status === 'current' || status === 'in_progress') {
        return lesson.lessonType === 'quiz' ? 'continue_quiz' : 'continue';
    }

    return lesson.lessonType === 'quiz' ? 'start_quiz' : 'start_lesson';
}

function lessonIcon(lessonType: string, status: LessonViewStatus): LucideIcon {
    if (status === 'completed') {
        return CheckCircle2;
    }

    if (lessonType === 'flashcard') {
        return Layers3;
    }

    if (lessonType === 'quiz') {
        return ClipboardCheck;
    }

    if (lessonType === 'embed' || lessonType === 'slideshow') {
        return Play;
    }

    return FileText;
}

function lessonHref(
    classroomId: string,
    classroomCourseId: string,
    lesson: LessonOutlineItem,
    status: LessonViewStatus,
) {
    if (
        status === 'completed' &&
        lesson.lessonType === 'quiz' &&
        lesson.latestQuizAttemptId
    ) {
        return quizAttemptResult(lesson.latestQuizAttemptId);
    }

    return studentCurriculumLessonShow([
        classroomId,
        classroomCourseId,
        lesson.id,
    ]);
}

function lessonMetaItems(
    lesson: LessonOutlineItem,
    t: CourseTranslate,
): string[] {
    const items = [studentLabel(t, 'lesson_type', lesson.lessonType)];

    if (lesson.estimatedDurationMinutes) {
        items.push(
            t('outline.meta.minutes', {
                count: lesson.estimatedDurationMinutes,
            }),
        );
    }

    if (lesson.lessonType === 'flashcard' && lesson.flashcardCount) {
        items.push(t('outline.meta.cards', { count: lesson.flashcardCount }));
    }

    if (lesson.lessonType === 'quiz' && lesson.quiz?.questionCount) {
        items.push(
            t('outline.meta.questions', {
                count: lesson.quiz.questionCount,
            }),
        );
    }

    return items;
}

function splitLessonTitle(title: string): { title: string; topic?: string } {
    const [headline, ...rest] = title.split(':');
    const topic = rest.join(':').trim();

    return {
        title: headline.trim() || title,
        topic: topic || undefined,
    };
}
