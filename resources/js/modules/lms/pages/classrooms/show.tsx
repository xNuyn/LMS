import { Head, Link, router } from '@inertiajs/react';
import {
    Archive,
    ArrowRight,
    BookCheck,
    BookOpen,
    CalendarDays,
    CheckCircle2,
    ClipboardList,
    Clock,
    Pencil,
    Play,
    RotateCcw,
    Square,
    UserPlus,
    UsersRound,
} from 'lucide-react';
import { useState } from 'react';
import {
    LmsConfirmDialog,
    LmsEmptyState,
    LmsStatusBadge,
} from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as lmsDashboard } from '@/routes/lms';
import {
    activate as classroomsActivate,
    archive as classroomsArchive,
    close as classroomsClose,
    edit as classroomsEdit,
    index as classroomsIndex,
    restore as classroomsRestore,
} from '@/routes/lms/classrooms';
import { index as classroomAssignmentsIndex } from '@/routes/lms/classrooms/assignments';
import { index as classroomCurriculumIndex } from '@/routes/lms/classrooms/curriculum';
import { index as classroomGradebookIndex } from '@/routes/lms/classrooms/gradebook';
import { index as classroomMembersIndex } from '@/routes/lms/classrooms/members';
import type { ClassroomDetail, ClassroomShowCan } from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { ComponentProps, ReactNode } from 'react';

type Props = {
    classroom: ClassroomDetail;
    can: ClassroomShowCan;
};

type TransitionAction = 'activate' | 'close' | 'archive' | 'restore';

const transitionRoutes = {
    activate: classroomsActivate,
    close: classroomsClose,
    archive: classroomsArchive,
    restore: classroomsRestore,
};

export default function ClassroomShow({ can, classroom }: Props) {
    const { t } = useTranslation();
    const dates = useDateFormatter();
    const [activeDialog, setActiveDialog] = useState<TransitionAction | null>(
        null,
    );

    function transitionClassroom(action: TransitionAction) {
        router.post(
            transitionRoutes[action](classroom.id).url,
            {},
            {
                preserveScroll: true,
                onFinish: () => setActiveDialog(null),
            },
        );
    }

    const membersCount = classroom.membersCount ?? 0;
    const curriculumItemsCount = classroom.curriculumItemsCount ?? 0;
    const assignmentsCount = classroom.assignmentsCount ?? 0;
    const schedule = scheduleLabel(
        classroom.startsAt,
        classroom.endsAt,
        t('values.unscheduled'),
        dates.dateRange,
    );
    const readiness = [
        {
            key: 'members',
            icon: <UsersRound className="size-4" />,
            done: membersCount > 0,
            href: classroomMembersIndex(classroom.id),
        },
        {
            key: 'curriculum',
            icon: <BookOpen className="size-4" />,
            done: curriculumItemsCount > 0,
            href: classroomCurriculumIndex(classroom.id),
        },
        {
            key: 'assignments',
            icon: <ClipboardList className="size-4" />,
            done: assignmentsCount > 0,
            href: classroomAssignmentsIndex(classroom.id),
        },
    ] as const;
    const completedSteps = readiness.filter((step) => step.done).length;

    return (
        <>
            <Head title={t('head', { name: classroom.name })} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="space-y-5 border-b pb-5">
                    <div className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                        <div className="max-w-4xl space-y-3">
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge variant="outline" className="rounded-md">
                                    {t('badge')}
                                </Badge>
                                <Badge variant="secondary" className="rounded-md">
                                    {classroom.code}
                                </Badge>
                                <LmsStatusBadge
                                    status={classroom.status}
                                    label={statusLabel(classroom.status, t)}
                                />
                            </div>
                            <div className="space-y-2">
                                <h1 className="text-2xl font-semibold tracking-normal md:text-3xl">
                                    {classroom.name}
                                </h1>
                                <p className="max-w-3xl text-sm leading-6 text-muted-foreground">
                                    {classroom.description ??
                                        t('fallback_description')}
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-2 text-sm text-muted-foreground">
                                <HeaderPill
                                    icon={<CalendarDays className="size-4" />}
                                    label={schedule}
                                />
                                <HeaderPill
                                    icon={<Clock className="size-4" />}
                                    label={t('labels.updated', {
                                        value: dates.dateTime(
                                            classroom.updatedAt,
                                            t('values.empty'),
                                        ),
                                    })}
                                />
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2 xl:justify-end">
                            {can.updateClassroom ? (
                                <Button asChild>
                                    <Link
                                        href={classroomCurriculumIndex(
                                            classroom.id,
                                        )}
                                    >
                                        <BookOpen className="size-4" />
                                        {t('actions.curriculum')}
                                    </Link>
                                </Button>
                            ) : null}
                            {can.updateClassroom ? (
                                <Button asChild variant="outline">
                                    <Link
                                        href={classroomMembersIndex(
                                            classroom.id,
                                        )}
                                    >
                                        <UserPlus className="size-4" />
                                        {t('actions.members')}
                                    </Link>
                                </Button>
                            ) : null}
                            {can.updateClassroom ? (
                                <Button asChild variant="outline">
                                    <Link href={classroomsEdit(classroom.id)}>
                                        <Pencil className="size-4" />
                                        {t('actions.edit')}
                                    </Link>
                                </Button>
                            ) : null}
                            {can.activateClassroom ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setActiveDialog('activate')}
                                >
                                    <Play className="size-4" />
                                    {t('actions.activate')}
                                </Button>
                            ) : null}
                        </div>
                    </div>

                    <div className="grid gap-2 md:grid-cols-3">
                        <Metric
                            href={classroomMembersIndex(classroom.id)}
                            icon={<UsersRound className="size-4" />}
                            label={t('metrics.members')}
                            value={membersCount}
                        />
                        <Metric
                            href={classroomCurriculumIndex(classroom.id)}
                            icon={<BookOpen className="size-4" />}
                            label={t('metrics.curriculum')}
                            value={curriculumItemsCount}
                        />
                        <Metric
                            href={classroomAssignmentsIndex(classroom.id)}
                            icon={<ClipboardList className="size-4" />}
                            label={t('metrics.assignments')}
                            value={assignmentsCount}
                        />
                    </div>
                </div>

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <section className="space-y-4">
                        <Panel
                            title={t('panels.curriculum')}
                            description={t('panel_descriptions.curriculum')}
                            action={
                                can.updateClassroom ? (
                                    <Button asChild variant="outline" size="sm">
                                        <Link
                                            href={classroomCurriculumIndex(
                                                classroom.id,
                                            )}
                                        >
                                            {t('actions.manage')}
                                            <ArrowRight className="size-4" />
                                        </Link>
                                    </Button>
                                ) : null
                            }
                        >
                            {classroom.curriculum.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('empty.curriculum')}
                                    description={t('empty.curriculum_help')}
                                />
                            ) : (
                                <div className="grid gap-2">
                                    {classroom.curriculum.map((item) => (
                                        <PreviewRow
                                            key={item.id}
                                            icon={
                                                <BookOpen className="size-4" />
                                            }
                                            title={item.title}
                                            meta={statusLabel(item.status, t)}
                                            badge={t('labels.course')}
                                        />
                                    ))}
                                </div>
                            )}
                        </Panel>

                        <Panel
                            title={t('panels.assignments')}
                            description={t('panel_descriptions.assignments')}
                            action={
                                can.updateClassroom ? (
                                    <Button asChild variant="outline" size="sm">
                                        <Link
                                            href={classroomAssignmentsIndex(
                                                classroom.id,
                                            )}
                                        >
                                            {t('actions.manage')}
                                            <ArrowRight className="size-4" />
                                        </Link>
                                    </Button>
                                ) : null
                            }
                        >
                            {classroom.assignments.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('empty.assignments')}
                                    description={t('empty.assignments_help')}
                                />
                            ) : (
                                <div className="grid gap-2">
                                    {classroom.assignments.map((assignment) => (
                                        <PreviewRow
                                            key={assignment.id}
                                            icon={
                                                <ClipboardList className="size-4" />
                                            }
                                            title={assignment.title}
                                            meta={dates.dateTime(
                                                assignment.dueAt,
                                                t('values.no_due_date'),
                                            )}
                                            badge={statusLabel(
                                                assignment.status,
                                                t,
                                            )}
                                        />
                                    ))}
                                </div>
                            )}
                        </Panel>
                    </section>

                    <aside className="space-y-4">
                        <Panel
                            title={t('panels.readiness')}
                            description={t('panel_descriptions.readiness', {
                                completed: completedSteps,
                                total: readiness.length,
                            })}
                        >
                            <div className="grid gap-2">
                                {readiness.map((step) => (
                                    <ReadinessStep
                                        key={step.key}
                                        done={step.done}
                                        href={step.href}
                                        icon={step.icon}
                                        title={t(`readiness.${step.key}`)}
                                    />
                                ))}
                            </div>
                        </Panel>

                        <Panel
                            title={t('panels.members')}
                            description={t('panel_descriptions.members')}
                            action={
                                can.updateClassroom ? (
                                    <Button asChild variant="outline" size="sm">
                                        <Link
                                            href={classroomMembersIndex(
                                                classroom.id,
                                            )}
                                        >
                                            {t('actions.manage')}
                                            <ArrowRight className="size-4" />
                                        </Link>
                                    </Button>
                                ) : null
                            }
                        >
                            {classroom.members.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('empty.members')}
                                    description={t('empty.members_help')}
                                />
                            ) : (
                                <div className="grid gap-2">
                                    {classroom.members.map((member) => (
                                        <MemberRow
                                            key={member.id}
                                            name={
                                                member.name ??
                                                member.email ??
                                                member.userId
                                            }
                                            email={member.email}
                                            position={positionLabel(
                                                member.position,
                                                t,
                                            )}
                                            status={statusLabel(
                                                member.status,
                                                t,
                                            )}
                                        />
                                    ))}
                                </div>
                            )}
                        </Panel>

                        <Panel title={t('panels.overview')}>
                            <dl className="grid gap-3 text-sm">
                                <Meta
                                    label={t('labels.code')}
                                    value={classroom.code}
                                />
                                <Meta
                                    label={t('labels.status')}
                                    value={statusLabel(classroom.status, t)}
                                />
                                <Meta
                                    label={t('labels.schedule')}
                                    value={schedule}
                                />
                            </dl>
                        </Panel>

                        <Panel title={t('panels.actions')}>
                            <div className="grid gap-2">
                                {can.updateClassroom ? (
                                    <Button asChild variant="outline">
                                        <Link
                                            href={classroomGradebookIndex(
                                                classroom.id,
                                            )}
                                        >
                                            <BookCheck className="size-4" />
                                            {t('actions.gradebook')}
                                        </Link>
                                    </Button>
                                ) : null}
                                {can.closeClassroom ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            setActiveDialog('close')
                                        }
                                    >
                                        <Square className="size-4" />
                                        {t('actions.close')}
                                    </Button>
                                ) : null}
                                {can.restoreClassroom ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            setActiveDialog('restore')
                                        }
                                    >
                                        <RotateCcw className="size-4" />
                                        {t('actions.restore')}
                                    </Button>
                                ) : null}
                                {can.archiveClassroom ? (
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        onClick={() =>
                                            setActiveDialog('archive')
                                        }
                                    >
                                        <Archive className="size-4" />
                                        {t('actions.archive')}
                                    </Button>
                                ) : null}
                            </div>
                        </Panel>
                    </aside>
                </div>
            </div>

            {activeDialog ? (
                <LmsConfirmDialog
                    open={Boolean(activeDialog)}
                    destructive={activeDialog === 'archive'}
                    title={t(`dialogs.${activeDialog}_title`)}
                    description={t(`dialogs.${activeDialog}_description`)}
                    confirmLabel={t(`dialogs.${activeDialog}_confirm`)}
                    onConfirm={() => transitionClassroom(activeDialog)}
                    onOpenChange={(open) =>
                        setActiveDialog(open ? activeDialog : null)
                    }
                />
            ) : null}
        </>
    );
}

function scheduleLabel(
    startsAt: string | null,
    endsAt: string | null,
    fallback: string,
    formatRange: (
        startsAt: string | null,
        endsAt: string | null,
        fallback?: string,
    ) => string,
): string {
    if (!startsAt && !endsAt) {
        return fallback;
    }

    return formatRange(startsAt, endsAt);
}

function positionLabel(
    position: string,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    return t(`positions.${position}`, {
        fallback: humanizeValue(position),
    });
}

function statusLabel(
    status: string,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    return t(`statuses.${status}`, {
        fallback: humanizeValue(status),
    });
}

function humanizeValue(value: string): string {
    return value
        .split(/[-_]/)
        .filter(Boolean)
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}

function HeaderPill({ icon, label }: { icon: ReactNode; label: string }) {
    return (
        <span className="inline-flex items-center gap-2 rounded-md border bg-background px-2.5 py-1">
            {icon}
            <span>{label}</span>
        </span>
    );
}

function Metric({
    href,
    icon,
    label,
    value,
}: {
    href: ComponentProps<typeof Link>['href'];
    icon: ReactNode;
    label: string;
    value: number;
}) {
    return (
        <Link
            href={href}
            className="group flex items-center justify-between gap-3 rounded-lg border bg-background px-4 py-3 transition-colors hover:bg-muted/50"
        >
            <div className="flex min-w-0 items-center gap-3">
                <span className="flex size-9 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                    {icon}
                </span>
                <span className="truncate text-sm text-muted-foreground">
                    {label}
                </span>
            </div>
            <div className="flex items-center gap-2">
                <span className="text-xl font-semibold">{value}</span>
                <ArrowRight className="size-4 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100" />
            </div>
        </Link>
    );
}

function Panel({
    action,
    children,
    description,
    title,
}: {
    action?: ReactNode;
    children: ReactNode;
    description?: string;
    title: string;
}) {
    return (
        <section className="rounded-lg border bg-background">
            <div className="flex items-start justify-between gap-3 border-b px-4 py-3">
                <div className="min-w-0 space-y-1">
                    <h2 className="font-medium">{title}</h2>
                    {description ? (
                        <p className="text-sm leading-5 text-muted-foreground">
                            {description}
                        </p>
                    ) : null}
                </div>
                {action ? <div className="shrink-0">{action}</div> : null}
            </div>
            <div className="p-4">{children}</div>
        </section>
    );
}

function PreviewRow({
    badge,
    icon,
    meta,
    title,
}: {
    badge: string;
    icon: ReactNode;
    meta: string;
    title: string;
}) {
    return (
        <div className="flex items-center justify-between gap-3 rounded-md border px-3 py-2.5">
            <div className="flex min-w-0 items-center gap-3">
                <span className="flex size-8 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                    {icon}
                </span>
                <div className="min-w-0">
                    <div className="truncate text-sm font-medium">{title}</div>
                    <div className="truncate text-xs text-muted-foreground">
                        {meta}
                    </div>
                </div>
            </div>
            <Badge variant="outline" className="shrink-0 rounded-md">
                {badge}
            </Badge>
        </div>
    );
}

function ReadinessStep({
    done,
    href,
    icon,
    title,
}: {
    done: boolean;
    href: ComponentProps<typeof Link>['href'];
    icon: ReactNode;
    title: string;
}) {
    return (
        <Link
            href={href}
            className="flex items-center justify-between gap-3 rounded-md border px-3 py-2.5 transition-colors hover:bg-muted/50"
        >
            <div className="flex min-w-0 items-center gap-3">
                <span className="flex size-8 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                    {icon}
                </span>
                <span className="truncate text-sm font-medium">{title}</span>
            </div>
            {done ? (
                <CheckCircle2 className="size-4 shrink-0 text-emerald-600" />
            ) : (
                <ArrowRight className="size-4 shrink-0 text-muted-foreground" />
            )}
        </Link>
    );
}

function MemberRow({
    email,
    name,
    position,
    status,
}: {
    email: string | null;
    name: string;
    position: string;
    status: string;
}) {
    const initials = name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');

    return (
        <div className="flex items-center justify-between gap-3 rounded-md border px-3 py-2.5">
            <div className="flex min-w-0 items-center gap-3">
                <span className="flex size-9 shrink-0 items-center justify-center rounded-full border bg-muted text-xs font-semibold text-muted-foreground">
                    {initials || '?'}
                </span>
                <div className="min-w-0">
                    <div className="truncate text-sm font-medium">{name}</div>
                    <div className="truncate text-xs text-muted-foreground">
                        {email ?? position}
                    </div>
                </div>
            </div>
            <div className="flex shrink-0 flex-col items-end gap-1 text-xs">
                <span className="text-muted-foreground">{position}</span>
                <Badge variant="outline" className="rounded-md">
                    {status}
                </Badge>
            </div>
        </div>
    );
}

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid gap-1">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="break-words">{value}</dd>
        </div>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
    {
        title: 'Classrooms',
        href: classroomsIndex(),
    },
];

ClassroomShow.layout = {
    breadcrumbs,
};
