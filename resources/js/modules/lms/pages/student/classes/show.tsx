import { Head, Link } from '@inertiajs/react';
import {
    BookOpenCheck,
    CalendarClock,
    ChevronRight,
    ClipboardCheck,
    Play,
    Layers3,
    Search,
    UsersRound,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { LmsEmptyState } from '@/modules/lms/components/common';
import {
    StudentActionCard,
    StudentLearningCard,
    StudentProgressBar,
    StudentPageHeader,
    StudentProgressRing,
    StudentSidePanel,
    studentLabel,
} from '@/modules/lms/components/student';
import { Avatar, AvatarFallback } from '@/shared/components/ui/avatar';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import {
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
} from '@/shared/components/ui/tabs';
import { useInitials } from '@/shared/hooks/use-initials';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { show as studentAssignmentShow } from '@/routes/lms/student/assignments';
import { show as studentCourseShow } from '@/routes/lms/student/classes/curriculum';
import { show as studentLessonShow } from '@/routes/lms/student/classes/curriculum/lessons';
import type { BreadcrumbItem } from '@/shared/types';
import type { ReactNode } from 'react';

type CurriculumAction = 'continue' | 'start' | 'review' | 'view';
type ClassroomAvailabilityStatus = 'closed' | 'ended' | 'open' | 'upcoming';
type CurriculumState = 'available' | 'completed' | 'current' | 'in_progress';

type StudentClassShowProps = {
    classroom: {
        id: string;
        name: string;
        code: string;
        status: string;
        startsAt?: string | null;
        endsAt?: string | null;
        availability: {
            status: ClassroomAvailabilityStatus;
            canAccessLearning: boolean;
            startsAt?: string | null;
            endsAt?: string | null;
        };
    };
    curriculum: Array<{
        id: string;
        title: string;
        subtitle?: string | null;
        classroomCourseId: string;
        progress: {
            completedLessons: number;
            totalLessons: number;
            completionRate: number;
            status: string;
        };
        resumeLesson?: { id: string; title: string } | null;
        action: CurriculumAction | 'locked';
        locked?: boolean;
    }>;
    assignments: Array<{
        id: string;
        title: string;
        status: string;
        submissionStatus?: string | null;
        dueAt?: string | null;
        locked?: boolean;
    }>;
    members: Array<{
        id: string;
        userId: string;
        studentCode?: string | null;
        name?: string | null;
        position: string;
        joinedAt?: string | null;
        isCurrentUser: boolean;
    }>;
    nextAction?: {
        type: CurriculumAction;
        courseId: string;
        classroomCourseId: string;
        courseTitle: string;
        lesson?: { id: string; title: string } | null;
    } | null;
    progress: {
        completedLessons: number;
        totalLessons: number;
        completionRate: number;
    };
};

export default function StudentClassShow({
    assignments,
    classroom,
    curriculum,
    members,
    nextAction,
    progress,
}: StudentClassShowProps) {
    const { locale, t } = useTranslation();
    const getInitials = useInitials();
    const [memberQuery, setMemberQuery] = useState('');
    const normalizedMemberQuery = memberQuery.trim().toLowerCase();
    const filteredMembers = useMemo(
        () =>
            normalizedMemberQuery === ''
                ? members
                : members.filter((member) => {
                      const name = member.name ?? t('members.unknown_name');
                      const position = studentLabel(
                          t,
                          'position',
                          member.position,
                      );

                      return `${name} ${position} ${member.studentCode ?? ''}`
                          .toLowerCase()
                          .includes(normalizedMemberQuery);
                  }),
        [members, normalizedMemberQuery, t],
    );
    const teachers = useMemo(
        () =>
            members.filter((member) =>
                ['teacher', 'assistant_teacher'].includes(member.position),
            ),
        [members],
    );
    const primaryTeacher = teachers[0];
    const canAccessLearning = classroom.availability.canAccessLearning;
    const nextAssignment =
        canAccessLearning
            ? (assignments.find(
                  (assignment) => assignment.status === 'published',
              ) ?? null)
            : null;
    const nextActionHref = nextAction
        ? nextAction.lesson
            ? studentLessonShow([
                  classroom.id,
                  nextAction.classroomCourseId,
                  nextAction.lesson.id,
              ])
            : studentCourseShow([classroom.id, nextAction.classroomCourseId])
        : null;
    const heroMetadata = [
        primaryTeacher?.name
            ? t('metadata.teacher', { name: primaryTeacher.name })
            : null,
        classroom.startsAt && classroom.endsAt
            ? t('metadata.schedule_range', {
                  start: formatDateTime(classroom.startsAt, locale),
                  end: formatDateTime(classroom.endsAt, locale),
              })
            : null,
        t('metadata.curriculum_count', { count: curriculum.length }),
    ].filter((item): item is string => item !== null);

    return (
        <>
            <Head title={classroom.name} />
            <div className="flex flex-col gap-7">
                <section className="student-hero rounded-3xl p-5 sm:p-6">
                    <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_14rem] lg:items-center">
                        <div className="min-w-0 space-y-5">
                            <StudentPageHeader
                                badge={
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge variant="outline">
                                            {classroom.code}
                                        </Badge>
                                        <Badge variant="secondary">
                                            {studentLabel(
                                                t,
                                                'status',
                                                classroom.status,
                                            )}
                                        </Badge>
                                    </div>
                                }
                                eyebrow={t('hero.eyebrow')}
                                title={classroom.name}
                                description={
                                    <span className="grid gap-2">
                                        <span>
                                            {t('progress.lessons', {
                                                completed:
                                                    progress.completedLessons,
                                                total: progress.totalLessons,
                                            })}
                                        </span>
                                        {nextAction ? (
                                            <span>
                                                {t('hero.next', {
                                                    title:
                                                        nextAction.lesson
                                                            ?.title ??
                                                        nextAction.courseTitle,
                                                })}
                                            </span>
                                        ) : null}
                                    </span>
                                }
                            />
                            {heroMetadata.length > 0 ? (
                                <div className="flex flex-wrap gap-x-3 gap-y-2 text-sm text-muted-foreground">
                                    {heroMetadata.map((item) => (
                                        <span key={item}>{item}</span>
                                    ))}
                                </div>
                            ) : null}
                            {!canAccessLearning ? (
                                <div className="rounded-2xl border bg-background/70 p-4 text-sm text-muted-foreground">
                                    <div className="font-medium text-foreground">
                                        {t(
                                            `availability.title.${classroom.availability.status}`,
                                        )}
                                    </div>
                                    <div className="mt-1">
                                        {availabilityMessage(
                                            classroom.availability,
                                            locale,
                                            t,
                                        )}
                                    </div>
                                </div>
                            ) : null}
                            <div className="flex flex-wrap gap-2">
                                {nextAction && nextActionHref ? (
                                    <Button asChild size="lg">
                                        <Link href={nextActionHref}>
                                            <Play className="size-4" />
                                            {t(`actions.${nextAction.type}`)}
                                        </Link>
                                    </Button>
                                ) : null}
                                <Button asChild variant="outline" size="lg">
                                    <a href="#student-curriculum">
                                        {t('actions.view_curriculum')}
                                    </a>
                                </Button>
                            </div>
                        </div>
                        <div className="justify-self-start lg:justify-self-end">
                            <StudentProgressRing
                                value={progress.completionRate}
                                label={t('progress.label')}
                            />
                        </div>
                    </div>
                </section>

                <section className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:items-start xl:gap-8">
                    <div className="lg:order-2">
                        <StudentSidePanel
                            icon={<UsersRound className="size-5" />}
                            title={t('overview.title')}
                            description={t('overview.description')}
                        >
                            <div className="mb-5 grid gap-3">
                                {nextAction && nextActionHref ? (
                                    <OverviewRow
                                        title={t('overview.next_learning')}
                                        description={
                                            nextAction.lesson?.title ??
                                            nextAction.courseTitle
                                        }
                                        action={
                                            <Link
                                                href={nextActionHref}
                                                className="inline-flex items-center gap-1 text-sm font-semibold text-[var(--student-focus)]"
                                            >
                                                {t(
                                                    `actions.${nextAction.type}`,
                                                )}
                                                <ChevronRight className="size-4" />
                                            </Link>
                                        }
                                    />
                                ) : null}
                                <OverviewRow
                                    title={t('overview.open_tasks')}
                                    description={
                                        nextAssignment
                                            ? nextAssignment.title
                                            : t('assignments.empty')
                                    }
                                    action={
                                        nextAssignment ? (
                                            <Link
                                                href={studentAssignmentShow(
                                                    nextAssignment.id,
                                                )}
                                                className="inline-flex items-center gap-1 text-sm font-semibold text-[var(--student-focus)]"
                                            >
                                                {t('actions.view_task')}
                                                <ChevronRight className="size-4" />
                                            </Link>
                                        ) : canAccessLearning ? null : (
                                            <span className="text-sm font-medium text-muted-foreground">
                                                {t(
                                                    'availability.locked_action',
                                                )}
                                            </span>
                                        )
                                    }
                                />
                                <OverviewRow
                                    title={t('overview.people')}
                                    description={t('members.description', {
                                        count: members.length,
                                    })}
                                    meta={
                                        primaryTeacher?.name
                                            ? t('metadata.teacher', {
                                                  name: primaryTeacher.name,
                                              })
                                            : null
                                    }
                                />
                            </div>

                            <Tabs defaultValue="assignments">
                                <TabsList className="grid h-auto w-full grid-cols-2 rounded-2xl">
                                    <TabsTrigger value="assignments">
                                        {t('overview.tabs.assignments', {
                                            count: assignments.length,
                                        })}
                                    </TabsTrigger>
                                    <TabsTrigger value="members">
                                        {t('overview.tabs.members', {
                                            count: members.length,
                                        })}
                                    </TabsTrigger>
                                </TabsList>

                                <TabsContent value="assignments">
                                    {assignments.length === 0 ? (
                                        <LmsEmptyState
                                            size="compact"
                                            title={t('assignments.empty_title')}
                                            description={t('assignments.empty')}
                                        />
                                    ) : (
                                        <div className="grid max-h-[28rem] gap-4 overflow-y-auto pr-2">
                                            {assignments.map((assignment) => {
                                                const card = (
                                                    <StudentActionCard
                                                        icon={ClipboardCheck}
                                                        title={assignment.title}
                                                        description={
                                                            <span className="flex flex-wrap items-center gap-2">
                                                                <span>
                                                                    {studentLabel(
                                                                        t,
                                                                        'status',
                                                                        assignment.submissionStatus ??
                                                                            'pending',
                                                                    )}
                                                                </span>
                                                                {assignment.dueAt ? (
                                                                    <span className="inline-flex items-center gap-1">
                                                                        <CalendarClock className="size-3.5" />
                                                                        {formatDateTime(
                                                                            assignment.dueAt,
                                                                            locale,
                                                                        )}
                                                                    </span>
                                                                ) : null}
                                                            </span>
                                                        }
                                                        meta={
                                                            <Badge variant="outline">
                                                                {assignment.locked
                                                                    ? t(
                                                                          'availability.locked_badge',
                                                                      )
                                                                    : studentLabel(
                                                                          t,
                                                                          'status',
                                                                          assignment.status,
                                                                      )}
                                                            </Badge>
                                                        }
                                                    />
                                                );

                                                return assignment.locked ? (
                                                    <div key={assignment.id}>
                                                        {card}
                                                    </div>
                                                ) : (
                                                    <Link
                                                        key={assignment.id}
                                                        href={studentAssignmentShow(
                                                            assignment.id,
                                                        )}
                                                    >
                                                        {card}
                                                    </Link>
                                                );
                                            })}
                                        </div>
                                    )}
                                </TabsContent>

                                <TabsContent value="members">
                                    <div className="space-y-4">
                                        <div className="relative">
                                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                            <Input
                                                value={memberQuery}
                                                onChange={(event) =>
                                                    setMemberQuery(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder={t(
                                                    'members.search',
                                                )}
                                                className="pl-9"
                                            />
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {t('members.description', {
                                                count: members.length,
                                            })}
                                        </div>
                                        {filteredMembers.length === 0 ? (
                                            <LmsEmptyState
                                                size="compact"
                                                title={t(
                                                    members.length === 0
                                                        ? 'members.empty_title'
                                                        : 'members.no_results_title',
                                                )}
                                                description={t(
                                                    members.length === 0
                                                        ? 'members.empty'
                                                        : 'members.no_results',
                                                )}
                                            />
                                        ) : (
                                            <div
                                                className="grid max-h-[26rem] gap-4 overflow-y-auto pr-2"
                                                aria-label={t(
                                                    'members.list_label',
                                                )}
                                            >
                                                {filteredMembers.map(
                                                    (member) => {
                                                        const name =
                                                            member.name ??
                                                            t(
                                                                'members.unknown_name',
                                                            );

                                                        return (
                                                            <div
                                                                key={member.id}
                                                                className="flex items-center gap-4 rounded-2xl border bg-background/70 p-4"
                                                            >
                                                                <Avatar className="size-10">
                                                                    <AvatarFallback className="bg-[var(--student-focus)]/10 text-xs font-semibold text-[var(--student-focus)]">
                                                                        {getInitials(
                                                                            name,
                                                                        )}
                                                                    </AvatarFallback>
                                                                </Avatar>
                                                                <div className="min-w-0 flex-1">
                                                                    <div className="flex min-w-0 flex-wrap items-center gap-2">
                                                                        <span className="truncate text-sm font-semibold">
                                                                            {
                                                                                name
                                                                            }
                                                                        </span>
                                                                        {member.isCurrentUser ? (
                                                                            <Badge variant="secondary">
                                                                                {t(
                                                                                    'members.you',
                                                                                )}
                                                                            </Badge>
                                                                        ) : null}
                                                                        {member.studentCode ? (
                                                                            <Badge variant="outline">
                                                                                {t(
                                                                                    'members.student_code',
                                                                                    {
                                                                                        code: member.studentCode,
                                                                                    },
                                                                                )}
                                                                            </Badge>
                                                                        ) : null}
                                                                    </div>
                                                                    <div className="mt-1 flex flex-wrap gap-x-2 gap-y-1 text-xs text-muted-foreground">
                                                                        <span>
                                                                            {studentLabel(
                                                                                t,
                                                                                'position',
                                                                                member.position,
                                                                            )}
                                                                        </span>
                                                                        {member.joinedAt ? (
                                                                            <span>
                                                                                {t(
                                                                                    'members.joined',
                                                                                    {
                                                                                        date: formatDateTime(
                                                                                            member.joinedAt,
                                                                                            locale,
                                                                                        ),
                                                                                    },
                                                                                )}
                                                                            </span>
                                                                        ) : null}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        );
                                                    },
                                                )}
                                            </div>
                                        )}
                                    </div>
                                </TabsContent>
                            </Tabs>
                        </StudentSidePanel>
                    </div>

                    <div
                        id="student-curriculum"
                        className="student-card scroll-mt-24 rounded-3xl border p-5 sm:p-6 lg:order-1"
                    >
                        <div className="mb-6 flex items-center gap-3">
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                                <BookOpenCheck className="size-5" />
                            </span>
                            <div className="min-w-0">
                                <h2 className="text-base font-semibold">
                                    {t('curriculum.title')}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {t('curriculum.description')}
                                </p>
                            </div>
                        </div>

                        {curriculum.length === 0 ? (
                            <LmsEmptyState
                                size="compact"
                                title={t('curriculum.empty_title')}
                                description={t('curriculum.empty')}
                            />
                        ) : (
                            <div className="grid gap-4">
                                {curriculum.map((course) => {
                                    const state = curriculumState(
                                        course,
                                        nextAction,
                                    );
                                    const href = studentCourseShow([
                                        classroom.id,
                                        course.classroomCourseId,
                                    ]);
                                    const card = (
                                        <StudentLearningCard
                                            className={
                                                state === 'current' ||
                                                state === 'in_progress'
                                                    ? 'border-[var(--student-learning)]/60 ring-1 ring-[var(--student-learning)]/30'
                                                    : undefined
                                            }
                                            icon={Layers3}
                                            status={
                                                state === 'completed'
                                                    ? 'completed'
                                                    : 'available'
                                            }
                                            title={
                                                <span className="flex min-w-0 flex-wrap items-center gap-2">
                                                    <span className="truncate">
                                                        {course.title}
                                                    </span>
                                                    {course.locked ? (
                                                        <Badge variant="outline">
                                                            {t(
                                                                'availability.locked_badge',
                                                            )}
                                                        </Badge>
                                                    ) : state === 'current' ||
                                                      state ===
                                                          'in_progress' ? (
                                                        <Badge variant="secondary">
                                                            {t(
                                                                `curriculum.state.${state}`,
                                                            )}
                                                        </Badge>
                                                    ) : null}
                                                </span>
                                            }
                                            description={
                                                <div className="space-y-3">
                                                    {course.subtitle ? (
                                                        <p>{course.subtitle}</p>
                                                    ) : null}
                                                    <div className="flex flex-wrap items-center gap-2 text-xs font-medium">
                                                        <span>
                                                            {t(
                                                                'curriculum.lessons',
                                                                {
                                                                    completed:
                                                                        course
                                                                            .progress
                                                                            .completedLessons,
                                                                    total: course
                                                                        .progress
                                                                        .totalLessons,
                                                                },
                                                            )}
                                                        </span>
                                                        <span>
                                                            {course.locked
                                                                ? t(
                                                                      `availability.status.${classroom.availability.status}`,
                                                                  )
                                                                : t(
                                                                      `curriculum.state.${state}`,
                                                                  )}
                                                        </span>
                                                    </div>
                                                    <StudentProgressBar
                                                        value={
                                                            course.progress
                                                                .completionRate
                                                        }
                                                    />
                                                </div>
                                            }
                                            meta={
                                                <span className="inline-flex min-h-11 items-center gap-1 text-sm font-medium text-[var(--student-learning)]">
                                                    {course.locked
                                                        ? t(
                                                              'availability.locked_action',
                                                          )
                                                        : t(
                                                              `curriculum.actions.${course.action}`,
                                                          )}
                                                    {!course.locked ? (
                                                        <ChevronRight className="size-4" />
                                                    ) : null}
                                                </span>
                                            }
                                        />
                                    );

                                    return course.locked ? (
                                        <div key={course.classroomCourseId}>
                                            {card}
                                        </div>
                                    ) : (
                                        <Link
                                            key={course.classroomCourseId}
                                            href={href}
                                        >
                                            {card}
                                        </Link>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                </section>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Class', href: '#' }];

StudentClassShow.layout = { breadcrumbs };

function availabilityMessage(
    availability: StudentClassShowProps['classroom']['availability'],
    locale: string,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    if (availability.status === 'upcoming' && availability.startsAt) {
        return t('availability.message.upcoming', {
            date: formatDateTime(availability.startsAt, locale),
        });
    }

    if (availability.status === 'ended' && availability.endsAt) {
        return t('availability.message.ended', {
            date: formatDateTime(availability.endsAt, locale),
        });
    }

    return t(`availability.message.${availability.status}`);
}

function OverviewRow({
    action,
    description,
    meta,
    title,
}: {
    action?: ReactNode;
    description: ReactNode;
    meta?: ReactNode;
    title: ReactNode;
}) {
    return (
        <div className="rounded-2xl border bg-background/60 p-4">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <div className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                        {title}
                    </div>
                    <div className="mt-1 text-sm leading-6 font-medium">
                        {description}
                    </div>
                    {meta ? (
                        <div className="mt-1 text-xs text-muted-foreground">
                            {meta}
                        </div>
                    ) : null}
                </div>
                {action ? <div className="shrink-0">{action}</div> : null}
            </div>
        </div>
    );
}

function curriculumState(
    course: StudentClassShowProps['curriculum'][number],
    nextAction: StudentClassShowProps['nextAction'],
): CurriculumState {
    if (course.progress.status === 'completed') {
        return 'completed';
    }

    if (nextAction?.classroomCourseId === course.classroomCourseId) {
        return 'current';
    }

    if (course.progress.completedLessons > 0) {
        return 'in_progress';
    }

    return 'available';
}
