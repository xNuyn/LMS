import { Head, Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    BookOpenCheck,
    Boxes,
    BriefcaseBusiness,
    ClipboardList,
    Copy,
    GraduationCap,
    Library,
    LockKeyhole,
    Plus,
    ShieldCheck,
    Sparkles,
    UsersRound,
} from 'lucide-react';
import {
    LmsEmptyState,
    LmsLockedState,
    LmsStatusBadge,
    PermissionGate,
} from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/shared/components/ui/card';
import { useTranslation } from '@/shared/hooks/use-translation';
import { cn } from '@/shared/lib/utils';
import { dashboard as lmsDashboard } from '@/routes/lms';
import {
    create as classroomsCreate,
    index as classroomsIndex,
} from '@/routes/lms/classrooms';
import {
    create as coursesCreate,
    index as coursesIndex,
} from '@/routes/lms/courses';
import {
    create as flashcardsCreate,
    index as flashcardsIndex,
} from '@/routes/lms/flashcards';
import { index as mediaIndex } from '@/routes/lms/media';
import {
    create as questionBankCreate,
    index as questionBankIndex,
} from '@/routes/lms/question-bank';
import {
    create as quizzesCreate,
    index as quizzesIndex,
} from '@/routes/lms/quizzes';
import { index as organizationReportsIndex } from '@/routes/lms/reports/organization';
import { dashboard as teacherDashboard } from '@/routes/lms/teacher';
import { overdue as overdueAssignments } from '@/routes/lms/teacher/assignments';
import { ungraded as ungradedSubmissions } from '@/routes/lms/teacher/submissions';
import type { BreadcrumbItem } from '@/shared/types';
import type { ComponentType } from 'react';

type DashboardCan = {
    viewDashboard: boolean;
    viewCourses: boolean;
    createCourses: boolean;
    viewClassrooms: boolean;
    createClassrooms: boolean;
    manageAssignments: boolean;
    manageGrades: boolean;
    viewQuizzes: boolean;
    createQuizzes: boolean;
    viewQuestionBank: boolean;
    createQuestionBank: boolean;
    viewFlashcards: boolean;
    createFlashcards: boolean;
    viewMedia: boolean;
    manageMedia: boolean;
    viewTeacherReports: boolean;
    viewOrganizationReports: boolean;
};

type DashboardSummary = {
    courses: number;
    publishedCourses: number;
    classrooms: number;
    activeClassrooms: number;
    assignments: number;
    openAssignments: number;
    overdueAssignments: number;
    quizzes: number;
    questionBank: number;
    flashcardDecks: number;
    mediaAssets: number;
    ungradedSubmissions: number;
};

type DashboardProps = {
    can: DashboardCan;
    summary: DashboardSummary;
};

type MetricCard = {
    key: string;
    value: number;
    context: number;
    icon: ComponentType<{ className?: string }>;
    visible: boolean;
};

type WorkspaceCard = {
    key: string;
    icon: ComponentType<{ className?: string }>;
    primaryMetric: number;
    secondaryMetric: number;
    href: ReturnType<typeof lmsDashboard>;
    actionHref?: ReturnType<typeof lmsDashboard>;
    actionKey?: string;
    visible: boolean;
    tone: string;
};

export default function LmsDashboard({ can, summary }: DashboardProps) {
    const { t } = useTranslation();
    const metrics: MetricCard[] = [
        {
            key: 'content',
            value: summary.courses,
            context: summary.publishedCourses,
            icon: BookOpenCheck,
            visible: can.viewCourses,
        },
        {
            key: 'classrooms',
            value: summary.classrooms,
            context: summary.activeClassrooms,
            icon: GraduationCap,
            visible: can.viewClassrooms,
        },
        {
            key: 'assignments',
            value: summary.assignments,
            context: summary.openAssignments,
            icon: ClipboardList,
            visible: can.viewClassrooms || can.manageAssignments,
        },
        {
            key: 'review',
            value: summary.ungradedSubmissions,
            context: summary.overdueAssignments,
            icon: ShieldCheck,
            visible: can.manageGrades || can.viewTeacherReports,
        },
    ].filter((item) => item.visible);
    const workspaces: WorkspaceCard[] = [
        {
            key: 'content',
            icon: Library,
            primaryMetric: summary.courses,
            secondaryMetric: summary.quizzes,
            href: coursesIndex(),
            actionHref: can.createCourses ? coursesCreate() : undefined,
            actionKey: 'new_course',
            visible: can.viewCourses,
            tone: 'border-sky-500/20 bg-sky-500/5',
        },
        {
            key: 'classrooms',
            icon: UsersRound,
            primaryMetric: summary.classrooms,
            secondaryMetric: summary.openAssignments,
            href: classroomsIndex(),
            actionHref: can.createClassrooms ? classroomsCreate() : undefined,
            actionKey: 'new_classroom',
            visible: can.viewClassrooms,
            tone: 'border-emerald-500/20 bg-emerald-500/5',
        },
        {
            key: 'assessment',
            icon: Boxes,
            primaryMetric: summary.quizzes,
            secondaryMetric: summary.questionBank + summary.flashcardDecks,
            href: quizzesIndex(),
            actionHref: can.createQuizzes ? quizzesCreate() : undefined,
            actionKey: 'new_quiz',
            visible: can.viewQuizzes || can.viewQuestionBank,
            tone: 'border-violet-500/20 bg-violet-500/5',
        },
        {
            key: 'flashcards',
            icon: Copy,
            primaryMetric: summary.flashcardDecks,
            secondaryMetric: summary.questionBank,
            href: flashcardsIndex(),
            actionHref: can.createFlashcards ? flashcardsCreate() : undefined,
            actionKey: 'new_flashcard_deck',
            visible: can.viewFlashcards,
            tone: 'border-teal-500/20 bg-teal-500/5',
        },
        {
            key: 'teaching',
            icon: BriefcaseBusiness,
            primaryMetric: summary.ungradedSubmissions,
            secondaryMetric: summary.overdueAssignments,
            href: teacherDashboard(),
            visible: can.viewTeacherReports,
            tone: 'border-amber-500/20 bg-amber-500/5',
        },
    ].filter((item) => item.visible);
    const hasOperationalAccess = metrics.length > 0 || workspaces.length > 0;

    return (
        <>
            <Head title={t('head')} />
            <div className="@container/main flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 xl:flex-row xl:items-end xl:justify-between">
                    <div className="max-w-3xl space-y-3">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {t('badge')}
                            </Badge>
                            <LmsStatusBadge
                                status={can.viewDashboard ? 'active' : 'locked'}
                            />
                        </div>
                        <div className="space-y-2">
                            <h1 className="text-2xl font-semibold tracking-normal">
                                {t('title')}
                            </h1>
                            <p className="text-sm leading-6 text-muted-foreground">
                                {t('description')}
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {can.createCourses ? (
                            <Button asChild>
                                <Link href={coursesCreate()}>
                                    <Plus className="size-4" />
                                    {t('actions.new_course')}
                                </Link>
                            </Button>
                        ) : null}
                        {can.createClassrooms ? (
                            <Button variant="outline" asChild>
                                <Link href={classroomsCreate()}>
                                    <Plus className="size-4" />
                                    {t('actions.new_classroom')}
                                </Link>
                            </Button>
                        ) : null}
                    </div>
                </div>

                <PermissionGate
                    permission="lms.dashboard.view"
                    fallback={
                        <LmsLockedState
                            title={t('locked.title')}
                            description={t('locked.description')}
                        />
                    }
                >
                    {hasOperationalAccess ? (
                        <>
                            <section className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                {metrics.map((item) => (
                                    <MetricCard
                                        key={item.key}
                                        item={item}
                                        label={t(`metrics.${item.key}.label`)}
                                        context={t(
                                            `metrics.${item.key}.context`,
                                            { count: item.context },
                                        )}
                                    />
                                ))}
                            </section>

                            <section className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_20rem]">
                                <div className="grid gap-4 @3xl/main:grid-cols-2">
                                    {workspaces.map((workspace) => (
                                        <WorkspaceCard
                                            key={workspace.key}
                                            workspace={workspace}
                                            title={t(
                                                `workspaces.${workspace.key}.title`,
                                            )}
                                            description={t(
                                                `workspaces.${workspace.key}.description`,
                                            )}
                                            primaryLabel={t(
                                                `workspaces.${workspace.key}.primary`,
                                            )}
                                            secondaryLabel={t(
                                                `workspaces.${workspace.key}.secondary`,
                                            )}
                                            openLabel={t('actions.open')}
                                            actionLabel={
                                                workspace.actionKey
                                                    ? t(
                                                          `actions.${workspace.actionKey}`,
                                                      )
                                                    : undefined
                                            }
                                        />
                                    ))}
                                </div>

                                <section className="flex flex-col gap-4">
                                    <CapabilityPanel can={can} />
                                    <QuickAccessPanel can={can} />
                                </section>
                            </section>
                        </>
                    ) : (
                        <LmsEmptyState
                            size="compact"
                            icon={<LockKeyhole />}
                            title={t('empty.title')}
                            description={t('empty.description')}
                        />
                    )}
                </PermissionGate>
            </div>
        </>
    );
}

function MetricCard({
    context,
    item,
    label,
}: {
    context: string;
    item: MetricCard;
    label: string;
}) {
    const Icon = item.icon;

    return (
        <Card className="rounded-lg">
            <CardHeader className="flex flex-row items-center justify-between gap-3 space-y-0 pb-2">
                <CardTitle className="truncate text-sm font-medium">
                    {label}
                </CardTitle>
                <Icon className="size-4 shrink-0 text-muted-foreground" />
            </CardHeader>
            <CardContent className="space-y-1">
                <div className="text-2xl font-semibold tabular-nums">
                    {item.value}
                </div>
                <p className="text-xs text-muted-foreground">{context}</p>
            </CardContent>
        </Card>
    );
}

function WorkspaceCard({
    actionLabel,
    description,
    openLabel,
    primaryLabel,
    secondaryLabel,
    title,
    workspace,
}: {
    actionLabel?: string;
    description: string;
    openLabel: string;
    primaryLabel: string;
    secondaryLabel: string;
    title: string;
    workspace: WorkspaceCard;
}) {
    const Icon = workspace.icon;

    return (
        <Card className={cn('rounded-lg', workspace.tone)}>
            <CardHeader className="space-y-3">
                <div className="flex items-start justify-between gap-3">
                    <div className="flex min-w-0 items-center gap-3">
                        <div className="flex size-9 shrink-0 items-center justify-center rounded-md border bg-background">
                            <Icon className="size-4 text-muted-foreground" />
                        </div>
                        <CardTitle className="truncate text-base">
                            {title}
                        </CardTitle>
                    </div>
                    <Button size="icon-sm" variant="ghost" asChild>
                        <Link href={workspace.href} aria-label={openLabel}>
                            <ArrowUpRight className="size-4" />
                        </Link>
                    </Button>
                </div>
                <p className="text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <div className="grid grid-cols-2 gap-2">
                    <div className="rounded-md border bg-background/70 p-3">
                        <div className="text-xl font-semibold tabular-nums">
                            {workspace.primaryMetric}
                        </div>
                        <div className="truncate text-xs text-muted-foreground">
                            {primaryLabel}
                        </div>
                    </div>
                    <div className="rounded-md border bg-background/70 p-3">
                        <div className="text-xl font-semibold tabular-nums">
                            {workspace.secondaryMetric}
                        </div>
                        <div className="truncate text-xs text-muted-foreground">
                            {secondaryLabel}
                        </div>
                    </div>
                </div>

                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" asChild>
                        <Link href={workspace.href}>{openLabel}</Link>
                    </Button>
                    {workspace.actionHref && actionLabel ? (
                        <Button size="sm" asChild>
                            <Link href={workspace.actionHref}>
                                <Plus className="size-4" />
                                {actionLabel}
                            </Link>
                        </Button>
                    ) : null}
                </div>
            </CardContent>
        </Card>
    );
}

function CapabilityPanel({ can }: { can: DashboardCan }) {
    const { t } = useTranslation();
    const capabilities = [
        ['content', can.viewCourses],
        [
            'create',
            can.createCourses || can.createQuizzes || can.createFlashcards,
        ],
        ['classrooms', can.viewClassrooms],
        ['grading', can.manageGrades],
        ['reports', can.viewTeacherReports || can.viewOrganizationReports],
        ['media', can.viewMedia || can.manageMedia],
    ] as const;

    return (
        <Card className="rounded-lg">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <ShieldCheck className="size-4 text-muted-foreground" />
                    {t('capabilities.title')}
                </CardTitle>
            </CardHeader>
            <CardContent className="flex flex-wrap gap-2">
                {capabilities.map(([key, enabled]) => (
                    <Badge
                        key={key}
                        variant={enabled ? 'secondary' : 'outline'}
                        className={cn(
                            'rounded-md',
                            !enabled && 'text-muted-foreground',
                        )}
                    >
                        {enabled ? (
                            <ShieldCheck className="size-3" />
                        ) : (
                            <LockKeyhole className="size-3" />
                        )}
                        {t(`capabilities.${key}`)}
                    </Badge>
                ))}
            </CardContent>
        </Card>
    );
}

function QuickAccessPanel({ can }: { can: DashboardCan }) {
    const { t } = useTranslation();
    const links = [
        {
            key: 'media',
            href: mediaIndex(),
            visible: can.viewMedia,
        },
        {
            key: 'question_bank',
            href: questionBankIndex(),
            visible: can.viewQuestionBank,
        },
        {
            key: 'flashcards',
            href: flashcardsIndex(),
            visible: can.viewFlashcards,
        },
        {
            key: 'new_question',
            href: questionBankCreate(),
            visible: can.createQuestionBank,
        },
        {
            key: 'ungraded',
            href: ungradedSubmissions(),
            visible: can.viewTeacherReports,
        },
        {
            key: 'overdue',
            href: overdueAssignments(),
            visible: can.viewTeacherReports,
        },
        {
            key: 'organization_reports',
            href: organizationReportsIndex(),
            visible: can.viewOrganizationReports,
        },
    ].filter((item) => item.visible);

    return (
        <Card className="rounded-lg">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <Sparkles className="size-4 text-muted-foreground" />
                    {t('quick_access.title')}
                </CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-2">
                {links.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('quick_access.empty')}
                    </p>
                ) : (
                    links.map((item) => (
                        <Button
                            key={item.key}
                            variant="ghost"
                            className="justify-between rounded-md"
                            asChild
                        >
                            <Link href={item.href}>
                                {t(`quick_access.${item.key}`)}
                                <ArrowUpRight className="size-4" />
                            </Link>
                        </Button>
                    ))
                )}
            </CardContent>
        </Card>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
];

LmsDashboard.layout = {
    breadcrumbs,
};
