import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    BarChart3,
    ChevronRight,
    ClipboardCheck,
    GraduationCap,
    UsersRound,
} from 'lucide-react';
import { LmsEmptyState } from '@/modules/lms/components/common';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/shared/components/ui/card';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as teacherDashboard } from '@/routes/lms/teacher';
import { analytics as teacherClassAnalytics } from '@/routes/lms/teacher/classes';
import type { BreadcrumbItem } from '@/shared/types';

type TeacherDashboardProps = {
    summary: {
        classroomCount: number;
        learnerCount: number;
        activeLearnerCount: number;
        completionRate: number;
        pendingSubmissionCount: number;
        overdueAssignmentCount: number;
        ungradedSubmissionCount: number;
    };
    classes: Array<{
        id: string;
        name: string;
        code: string;
        status: string;
        learnerCount: number;
    }>;
    learnerProgress: Array<{
        id: string;
        learnerName?: string | null;
        classroomName?: string | null;
        completionRate: number;
    }>;
    submissionReport: Array<{
        id: string;
        title: string;
        submittedCount: number;
        gradedCount: number;
    }>;
    ungradedQueue: Array<{
        id: string;
        assignmentTitle?: string | null;
        learnerName?: string | null;
        classroomName?: string | null;
    }>;
    overdueAssignments: Array<{
        id: string;
        title: string;
        classroomName?: string | null;
        missingCount: number;
    }>;
    emptyState: boolean;
};

export default function TeacherDashboard({
    classes,
    emptyState,
    learnerProgress,
    overdueAssignments,
    submissionReport,
    summary,
    ungradedQueue,
}: TeacherDashboardProps) {
    const { t } = useTranslation();
    const metrics = [
        ['classrooms', summary.classroomCount, GraduationCap],
        ['learners', summary.learnerCount, UsersRound],
        ['completion', `${summary.completionRate}%`, BarChart3],
        ['ungraded', summary.ungradedSubmissionCount, ClipboardCheck],
    ] as const;

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="space-y-2 border-b pb-6">
                    <h1 className="text-2xl font-semibold tracking-normal">
                        {t('title')}
                    </h1>
                    <p className="max-w-2xl text-sm text-muted-foreground">
                        {t('description')}
                    </p>
                </div>

                {emptyState ? (
                    <LmsEmptyState
                        icon={<GraduationCap />}
                        title={t('empty.title')}
                        description={t('empty.description')}
                    />
                ) : null}

                <section className="grid gap-4 md:grid-cols-4">
                    {metrics.map(([key, value, Icon]) => (
                        <Card key={key} className="rounded-lg">
                            <CardHeader className="flex flex-row items-center justify-between gap-3 space-y-0">
                                <CardTitle className="text-sm">
                                    {t(`metrics.${key}`)}
                                </CardTitle>
                                <Icon className="size-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent className="text-2xl font-semibold">
                                {value}
                            </CardContent>
                        </Card>
                    ))}
                </section>

                <section className="grid gap-4 xl:grid-cols-[1fr_1fr]">
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle className="text-base">
                                {t('classes.title')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {classes.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('classes.empty_title')}
                                    description={t('classes.empty')}
                                />
                            ) : (
                                classes.map((classroom) => (
                                    <Link
                                        key={classroom.id}
                                        href={teacherClassAnalytics(
                                            classroom.id,
                                        )}
                                        className="flex items-center justify-between gap-3 rounded-md border p-3 text-sm transition-colors hover:bg-muted"
                                    >
                                        <div className="min-w-0">
                                            <div className="truncate font-medium">
                                                {classroom.name}
                                            </div>
                                            <div className="text-muted-foreground">
                                                {classroom.learnerCount}{' '}
                                                {t('classes.learners')}
                                            </div>
                                        </div>
                                        <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                                    </Link>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle className="text-base">
                                {t('progress.title')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {learnerProgress.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('progress.empty_title')}
                                    description={t('progress.empty')}
                                />
                            ) : (
                                learnerProgress.slice(0, 8).map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex justify-between gap-3 rounded-md border p-3 text-sm"
                                    >
                                        <div className="min-w-0">
                                            <div className="truncate font-medium">
                                                {item.learnerName}
                                            </div>
                                            <div className="truncate text-muted-foreground">
                                                {item.classroomName}
                                            </div>
                                        </div>
                                        <span>{item.completionRate}%</span>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </section>

                <section className="grid gap-4 xl:grid-cols-3">
                    <DashboardList
                        title={t('submissions.title')}
                        emptyTitle={t('submissions.empty_title')}
                        emptyDescription={t('submissions.empty')}
                        items={submissionReport.map((item) => ({
                            id: item.id,
                            primary: item.title,
                            secondary: t('submissions.counts', {
                                submitted: item.submittedCount,
                                graded: item.gradedCount,
                            }),
                        }))}
                    />
                    <DashboardList
                        title={t('ungraded.title')}
                        emptyTitle={t('ungraded.empty_title')}
                        emptyDescription={t('ungraded.empty')}
                        items={ungradedQueue.map((item) => ({
                            id: item.id,
                            primary: item.assignmentTitle ?? '',
                            secondary: `${item.learnerName} · ${item.classroomName}`,
                        }))}
                    />
                    <DashboardList
                        title={t('overdue.title')}
                        icon={<AlertTriangle className="size-4" />}
                        emptyTitle={t('overdue.empty_title')}
                        emptyDescription={t('overdue.empty')}
                        items={overdueAssignments.map((item) => ({
                            id: item.id,
                            primary: item.title,
                            secondary: t('overdue.missing', {
                                count: item.missingCount,
                            }),
                        }))}
                    />
                </section>
            </div>
        </>
    );
}

function DashboardList({
    emptyDescription,
    emptyTitle,
    icon,
    items,
    title,
}: {
    emptyDescription: string;
    emptyTitle: string;
    icon?: React.ReactNode;
    items: Array<{ id: string; primary: string; secondary: string }>;
    title: string;
}) {
    return (
        <Card className="rounded-lg">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    {icon}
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
                    items.map((item) => (
                        <div
                            key={item.id}
                            className="rounded-md border p-3 text-sm"
                        >
                            <div className="truncate font-medium">
                                {item.primary}
                            </div>
                            <div className="truncate text-muted-foreground">
                                {item.secondary}
                            </div>
                        </div>
                    ))
                )}
            </CardContent>
        </Card>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Teacher Dashboard',
        href: teacherDashboard(),
    },
];

TeacherDashboard.layout = { breadcrumbs };
