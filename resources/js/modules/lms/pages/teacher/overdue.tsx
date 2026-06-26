import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    BarChart3,
    CalendarClock,
    ChevronRight,
    GraduationCap,
    UsersRound,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { LmsEmptyState, LmsStatusBadge } from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/shared/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import { analytics as teacherClassAnalytics } from '@/routes/lms/teacher/classes';
import { overdue as teacherOverdueAssignments } from '@/routes/lms/teacher/assignments';
import type { BreadcrumbItem } from '@/shared/types';
import type { ReactNode } from 'react';

type TeacherClassroom = {
    id: string;
    name: string;
    code: string;
    status: string;
    learnerCount: number;
};

type OverdueAssignment = {
    id: string;
    title: string;
    classroomId: string;
    classroomName?: string | null;
    dueAt?: string | null;
    learnerCount: number;
    missingCount: number;
    submittedCount: number;
};

type OverdueProps = {
    classes: TeacherClassroom[];
    overdueAssignments: OverdueAssignment[];
};

export default function TeacherOverdue({
    classes,
    overdueAssignments,
}: OverdueProps) {
    const { t } = useTranslation();
    const dates = useDateFormatter();
    const [activeClassroomId, setActiveClassroomId] = useState('all');
    const rows = useMemo(
        () => filterByClassroom(overdueAssignments, activeClassroomId),
        [activeClassroomId, overdueAssignments],
    );
    const totalMissing = rows.reduce(
        (total, item) => total + item.missingCount,
        0,
    );
    const affectedLearners = rows.reduce(
        (total, item) => total + item.learnerCount,
        0,
    );
    const oldestDueAt = rows[0]?.dueAt;

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-6 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <Badge variant="outline" className="w-fit gap-1">
                            <AlertTriangle className="size-3" />
                            {t('badge')}
                        </Badge>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {t('title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('description')}
                        </p>
                        {activeClassroomId !== 'all' ? (
                            <Badge variant="secondary">
                                {t('filters.active', {
                                    classroom: classroomName(
                                        classes,
                                        activeClassroomId,
                                    ),
                                })}
                            </Badge>
                        ) : null}
                    </div>
                    <Select
                        value={activeClassroomId}
                        onValueChange={(value) =>
                            setActiveClassroomId(value ?? 'all')
                        }
                    >
                        <SelectTrigger className="w-full lg:w-80">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">
                                {t('filters.all_classes')}
                            </SelectItem>
                            {classes.map((classroom) => (
                                <SelectItem
                                    key={classroom.id}
                                    value={classroom.id}
                                >
                                    {classroom.name} · {classroom.code}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                <section className="grid gap-4 md:grid-cols-3">
                    <MetricCard
                        icon={<CalendarClock className="size-4" />}
                        label={t('metrics.assignments')}
                        helper={
                            activeClassroomId === 'all'
                                ? t('metrics.helpers.all_classes', {
                                      count: classes.length,
                                  })
                                : t('metrics.helpers.selected_class')
                        }
                        value={rows.length}
                    />
                    <MetricCard
                        icon={<UsersRound className="size-4" />}
                        label={t('metrics.missing')}
                        helper={t('metrics.helpers.affected', {
                            count: affectedLearners,
                        })}
                        value={totalMissing}
                    />
                    <MetricCard
                        icon={<BarChart3 className="size-4" />}
                        label={t('metrics.oldest_due')}
                        helper={t('metrics.helpers.oldest_due')}
                        value={
                            oldestDueAt
                                ? dates.dateTime(oldestDueAt)
                                : t('values.empty')
                        }
                    />
                </section>

                <Card className="rounded-lg">
                    <CardHeader className="gap-3">
                        <div className="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <AlertTriangle className="size-4 text-amber-600 dark:text-amber-300" />
                                {t('list.title')}
                            </CardTitle>
                            <div className="text-sm text-muted-foreground">
                                {activeClassroomId === 'all'
                                    ? t('filters.showing_all', {
                                          count: overdueAssignments.length,
                                      })
                                    : t('filters.showing_class', {
                                          count: rows.length,
                                      })}
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {rows.length === 0 ? (
                            <LmsEmptyState
                                icon={<GraduationCap />}
                                size="compact"
                                title={
                                    activeClassroomId === 'all'
                                        ? t('list.empty_title')
                                        : t('list.empty_filtered_title')
                                }
                                description={
                                    activeClassroomId === 'all'
                                        ? t('list.empty')
                                        : t('list.empty_filtered')
                                }
                            />
                        ) : (
                            rows.map((item) => (
                                <OverdueRow
                                    key={item.id}
                                    dates={dates}
                                    item={item}
                                    t={t}
                                />
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function MetricCard({
    helper,
    icon,
    label,
    value,
}: {
    helper: string;
    icon: ReactNode;
    label: string;
    value: number | string;
}) {
    return (
        <Card className="rounded-lg">
            <CardHeader className="flex flex-row items-center justify-between gap-3 space-y-0">
                <CardTitle className="text-sm">{label}</CardTitle>
                {icon}
            </CardHeader>
            <CardContent className="space-y-1">
                <div className="text-2xl font-semibold">{value}</div>
                <p className="text-xs text-muted-foreground">{helper}</p>
            </CardContent>
        </Card>
    );
}

function OverdueRow({
    dates,
    item,
    t,
}: {
    dates: ReturnType<typeof useDateFormatter>;
    item: OverdueAssignment;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const submittedRate =
        item.learnerCount === 0
            ? 0
            : Math.round((item.submittedCount / item.learnerCount) * 100);

    return (
        <div className="rounded-lg border bg-card p-4 text-sm shadow-sm">
            <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div className="min-w-0 flex-1 space-y-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="line-clamp-2 text-base font-semibold">
                            {item.title}
                        </h2>
                        <Badge
                            variant="outline"
                            className="border-amber-600/20 bg-amber-500/10 text-amber-700 dark:text-amber-300"
                        >
                            {t('list.missing', {
                                count: item.missingCount,
                            })}
                        </Badge>
                    </div>
                    <div className="grid gap-3 md:grid-cols-3">
                        <Meta
                            label={t('fields.classroom')}
                            value={item.classroomName ?? t('values.empty')}
                        />
                        <Meta
                            label={t('fields.due_at')}
                            value={
                                item.dueAt
                                    ? dates.dateTime(item.dueAt)
                                    : t('values.empty')
                            }
                        />
                        <Meta
                            label={t('fields.submissions')}
                            value={t('fields.submission_counts', {
                                submitted: item.submittedCount,
                                total: item.learnerCount,
                            })}
                        />
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <LmsStatusBadge
                            status="overdue"
                            label={t('statuses.overdue')}
                            tone="warning"
                        />
                        <Badge variant="secondary">
                            {t('fields.submission_rate', {
                                rate: submittedRate,
                            })}
                        </Badge>
                    </div>
                </div>
                <Button asChild className="shrink-0" variant="outline">
                    <Link href={teacherClassAnalytics(item.classroomId)}>
                        {t('actions.open_class')}
                        <ChevronRight className="size-4" />
                    </Link>
                </Button>
            </div>
        </div>
    );
}

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="min-w-0 rounded-md bg-muted/40 px-3 py-2">
            <div className="text-xs text-muted-foreground">{label}</div>
            <div className="truncate font-medium">{value}</div>
        </div>
    );
}

function filterByClassroom(rows: OverdueAssignment[], classroomId: string) {
    if (classroomId === 'all') {
        return rows;
    }

    return rows.filter((row) => row.classroomId === classroomId);
}

function classroomName(classes: TeacherClassroom[], classroomId: string) {
    return (
        classes.find((classroom) => classroom.id === classroomId)?.name ??
        classroomId
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Teacher Overdue Assignments',
        href: teacherOverdueAssignments(),
    },
];

TeacherOverdue.layout = { breadcrumbs };
