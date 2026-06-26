import { Head, Link, router } from '@inertiajs/react';
import { Eye, Pencil, Plus, Search, UsersRound } from 'lucide-react';
import { useState } from 'react';
import {
    LmsEmptyState,
    LmsFilterBar,
    LmsStatusBadge,
    LmsTableShell,
} from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as lmsDashboard } from '@/routes/lms';
import {
    create as classroomsCreate,
    edit as classroomsEdit,
    index as classroomsIndex,
    show as classroomsShow,
} from '@/routes/lms/classrooms';
import type {
    ClassroomFilters,
    ClassroomIndexCan,
    ClassroomOptions,
    ClassroomPaginator,
    ClassroomStats,
    ClassroomSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { FormEvent } from 'react';

type Props = {
    classrooms: ClassroomPaginator;
    filters: ClassroomFilters;
    options: ClassroomOptions;
    stats: ClassroomStats;
    can: ClassroomIndexCan;
};

export default function ClassroomIndex({
    can,
    classrooms,
    filters,
    options,
    stats,
}: Props) {
    const { t } = useTranslation();
    const [draftFilters, setDraftFilters] = useState(filters);
    const resultLabel =
        classrooms.meta.total > 0
            ? t('filters.result_count', {
                  from: classrooms.meta.from ?? 0,
                  to: classrooms.meta.to ?? 0,
                  total: classrooms.meta.total,
              })
            : t('filters.no_results');

    function applyFilters(nextFilters: ClassroomFilters) {
        router.get(
            classroomsIndex.url({ query: nextFilters }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    }

    function submitFilters(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        applyFilters(draftFilters);
    }

    function resetFilters() {
        const nextFilters = { q: '', status: 'all' };

        setDraftFilters(nextFilters);
        applyFilters(nextFilters);
    }

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <Badge variant="outline" className="rounded-md">
                            {t('badge')}
                        </Badge>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {t('title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('description')}
                        </p>
                    </div>
                    {can.createClassroom ? (
                        <Button asChild>
                            <Link href={classroomsCreate()}>
                                <Plus className="size-4" />
                                {t('actions.new')}
                            </Link>
                        </Button>
                    ) : null}
                </div>

                <div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                    {(['total', 'draft', 'active', 'closed'] as const).map(
                        (key) => (
                            <div
                                key={key}
                                className="flex items-center justify-between gap-3 rounded-lg border bg-background px-3 py-2"
                            >
                                <span className="truncate text-xs text-muted-foreground">
                                    {t(`stats.${key}`)}
                                </span>
                                <span className="text-base font-semibold">
                                    {stats[key]}
                                </span>
                            </div>
                        ),
                    )}
                </div>

                <form onSubmit={submitFilters}>
                    <LmsFilterBar
                        actions={
                            <>
                                <Button type="submit" variant="outline">
                                    <Search className="size-4" />
                                    {t('actions.filter')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={resetFilters}
                                >
                                    {t('actions.reset')}
                                </Button>
                            </>
                        }
                    >
                        <div className="relative min-w-64 flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={draftFilters.q}
                                onChange={(event) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        q: event.target.value,
                                    }))
                                }
                                className="pl-9"
                                placeholder={t('filters.search')}
                            />
                        </div>
                        <Select
                            value={draftFilters.status}
                            onValueChange={(status) =>
                                setDraftFilters((current) => ({
                                    ...current,
                                    status: status ?? 'all',
                                }))
                            }
                        >
                            <SelectTrigger className="min-w-40">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    {t('filters.all_statuses')}
                                </SelectItem>
                                {options.statuses.map((status) => (
                                    <SelectItem
                                        key={status.value}
                                        value={status.value}
                                    >
                                        {status.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <span className="text-sm text-muted-foreground">
                            {resultLabel}
                        </span>
                    </LmsFilterBar>
                </form>

                {classrooms.data.length === 0 ? (
                    <LmsEmptyState
                        title={t('empty.title')}
                        description={t('empty.description')}
                        action={
                            can.createClassroom ? (
                                <Button asChild>
                                    <Link href={classroomsCreate()}>
                                        <Plus className="size-4" />
                                        {t('actions.new')}
                                    </Link>
                                </Button>
                            ) : null
                        }
                    />
                ) : (
                    <ClassroomTable classrooms={classrooms.data} t={t} />
                )}

                {classrooms.meta.lastPage > 1 ? (
                    <div className="flex items-center justify-end gap-2">
                        <Button
                            asChild={Boolean(classrooms.links.previous)}
                            variant="outline"
                            disabled={!classrooms.links.previous}
                        >
                            {classrooms.links.previous ? (
                                <Link href={classrooms.links.previous}>
                                    {t('actions.previous')}
                                </Link>
                            ) : (
                                <span>{t('actions.previous')}</span>
                            )}
                        </Button>
                        <span className="text-sm text-muted-foreground">
                            {t('pagination.page', {
                                current: classrooms.meta.currentPage,
                                last: classrooms.meta.lastPage,
                            })}
                        </span>
                        <Button
                            asChild={Boolean(classrooms.links.next)}
                            variant="outline"
                            disabled={!classrooms.links.next}
                        >
                            {classrooms.links.next ? (
                                <Link href={classrooms.links.next}>
                                    {t('actions.next')}
                                </Link>
                            ) : (
                                <span>{t('actions.next')}</span>
                            )}
                        </Button>
                    </div>
                ) : null}
            </div>
        </>
    );
}

function ClassroomTable({
    classrooms,
    t,
}: {
    classrooms: ClassroomSummary[];
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const dates = useDateFormatter();

    return (
        <LmsTableShell>
            <TableHeader>
                <TableRow>
                    <TableHead>{t('table.classroom')}</TableHead>
                    <TableHead>{t('table.status')}</TableHead>
                    <TableHead>{t('table.schedule')}</TableHead>
                    <TableHead>{t('table.members')}</TableHead>
                    <TableHead>{t('table.curriculum')}</TableHead>
                    <TableHead>{t('table.assignments')}</TableHead>
                    <TableHead>{t('table.updated')}</TableHead>
                    <TableHead className="w-28 text-right">
                        {t('table.actions')}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {classrooms.map((classroom) => (
                    <TableRow key={classroom.id}>
                        <TableCell>
                            <div className="flex min-w-0 items-start gap-3">
                                <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg border bg-muted text-muted-foreground">
                                    <UsersRound className="size-4" />
                                </span>
                                <div className="min-w-0">
                                    <Link
                                        href={classroomsShow(classroom.id)}
                                        className="block truncate font-medium text-foreground hover:underline"
                                    >
                                        {classroom.name}
                                    </Link>
                                    <div className="truncate text-xs text-muted-foreground">
                                        {classroom.code}
                                    </div>
                                </div>
                            </div>
                        </TableCell>
                        <TableCell>
                            <LmsStatusBadge status={classroom.status} />
                        </TableCell>
                        <TableCell className="text-sm text-muted-foreground">
                            {scheduleLabel(classroom, dates.dateRange)}
                        </TableCell>
                        <TableCell>{classroom.membersCount ?? 0}</TableCell>
                        <TableCell>
                            {classroom.curriculumItemsCount ?? 0}
                        </TableCell>
                        <TableCell>{classroom.assignmentsCount ?? 0}</TableCell>
                        <TableCell className="text-sm text-muted-foreground">
                            {dates.dateTime(classroom.updatedAt)}
                        </TableCell>
                        <TableCell>
                            <div className="flex justify-end gap-1">
                                <Button asChild size="icon" variant="ghost">
                                    <Link href={classroomsShow(classroom.id)}>
                                        <Eye className="size-4" />
                                        <span className="sr-only">
                                            {t('table.view')}
                                        </span>
                                    </Link>
                                </Button>
                                {classroom.can?.update ? (
                                    <Button asChild size="icon" variant="ghost">
                                        <Link
                                            href={classroomsEdit(classroom.id)}
                                        >
                                            <Pencil className="size-4" />
                                            <span className="sr-only">
                                                {t('table.edit')}
                                            </span>
                                        </Link>
                                    </Button>
                                ) : null}
                            </div>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </LmsTableShell>
    );
}

function scheduleLabel(
    classroom: ClassroomSummary,
    formatRange: (
        startsAt: string | null,
        endsAt: string | null,
        fallback?: string,
    ) => string,
): string {
    if (!classroom.startsAt && !classroom.endsAt) {
        return '-';
    }

    return formatRange(classroom.startsAt, classroom.endsAt);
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

ClassroomIndex.layout = {
    breadcrumbs,
};
