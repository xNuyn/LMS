import { Head, Link, router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Filter,
    MoreHorizontal,
    Plus,
    RotateCcw,
    Search,
    UserRoundCog,
} from 'lucide-react';
import { useState } from 'react';
import { UserStatusBadge } from '@/modules/core/components/admin/user-status-badge';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Checkbox } from '@/shared/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/shared/components/ui/dropdown-menu';
import { Input } from '@/shared/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import { EmptyState } from '@/shared/components/ui/state';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { dashboard } from '@/routes';
import {
    create as userCreate,
    index as usersIndex,
    show as userShow,
} from '@/routes/admin/users';
import type {
    UserManagementCan,
    UserManagementFilters,
    UserManagementItem,
    UserManagementOptions,
    UserManagementPaginator,
    UserManagementStats,
} from '@/modules/core/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { FormEvent } from 'react';

type Props = {
    users: UserManagementPaginator;
    filters: UserManagementFilters;
    options: UserManagementOptions;
    stats: UserManagementStats;
    can: UserManagementCan;
};

export default function UserIndex({
    can,
    filters,
    options,
    stats,
    users,
}: Props) {
    const { locale, t } = useTranslation({ namespace: 'core.admin.users' });
    const [draftFilters, setDraftFilters] = useState(filters);
    const [selectedUserIds, setSelectedUserIds] = useState<string[]>([]);

    const hasActiveFilters =
        filters.q !== '' ||
        filters.status !== 'all' ||
        filters.role !== 'all' ||
        filters.locale !== 'all';
    const selectedCount = selectedUserIds.length;
    const allVisibleSelected =
        users.data.length > 0 &&
        users.data.every((user) => selectedUserIds.includes(user.id));
    const someVisibleSelected =
        selectedCount > 0 &&
        users.data.some((user) => selectedUserIds.includes(user.id));
    const resultLabel =
        users.meta.total > 0
            ? t('list.results', {
                  from: users.meta.from ?? 0,
                  to: users.meta.to ?? 0,
                  total: users.meta.total,
              })
            : t('list.empty_title');

    function applyFilters(nextFilters: UserManagementFilters) {
        router.get(
            usersIndex.url({ query: nextFilters }),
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
        const nextFilters: UserManagementFilters = {
            q: '',
            status: 'all',
            role: 'all',
            locale: 'all',
        };

        setDraftFilters(nextFilters);
        applyFilters(nextFilters);
    }

    function toggleAllVisible(checked: boolean) {
        const visibleIds = users.data.map((user) => user.id);

        setSelectedUserIds((current) => {
            if (!checked) {
                return current.filter((id) => !visibleIds.includes(id));
            }

            return Array.from(new Set([...current, ...visibleIds]));
        });
    }

    function toggleUser(userId: string, checked: boolean) {
        setSelectedUserIds((current) => {
            if (!checked) {
                return current.filter((id) => id !== userId);
            }

            return Array.from(new Set([...current, userId]));
        });
    }

    return (
        <>
            <Head title={t('list.head_title')} />
            <div className="@container/main flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <Badge variant="outline" className="rounded-md">
                            {t('title')}
                        </Badge>
                        <h1 className="text-2xl font-semibold tracking-normal text-foreground">
                            {t('page.title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('page.description')}
                        </p>
                    </div>
                    {can.createUser && (
                        <Button asChild type="button">
                            <Link href={userCreate()}>
                                <Plus className="size-4" />
                                {t('actions.create')}
                            </Link>
                        </Button>
                    )}
                </div>

                <div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                    {(['total', 'active', 'suspended', 'invited'] as const).map(
                        (key) => (
                            <div
                                key={key}
                                className="flex items-center justify-between gap-3 rounded-lg border bg-card/70 px-3 py-2"
                            >
                                <div className="truncate text-xs text-muted-foreground">
                                    {t(`stats.${key}`)}
                                </div>
                                <div className="text-base font-semibold">
                                    {stats[key]}
                                </div>
                            </div>
                        ),
                    )}
                </div>

                <form
                    onSubmit={submitFilters}
                    className="rounded-lg border bg-card/70 p-3"
                >
                    <div className="flex flex-col gap-3 xl:flex-row xl:items-center">
                        <div className="relative min-w-0 flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={draftFilters.q}
                                onChange={(event) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        q: event.target.value,
                                    }))
                                }
                                className="h-9 pl-9"
                                placeholder={t('list.search_placeholder')}
                                aria-label={t('list.search_label')}
                            />
                        </div>

                        <div className="grid grid-cols-2 gap-2 xl:flex xl:items-center">
                            <ToolbarSelect
                                value={draftFilters.status}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('list.all_statuses'),
                                    },
                                    ...options.statuses,
                                ]}
                                onValueChange={(status) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        status,
                                    }))
                                }
                            />
                            <ToolbarSelect
                                value={draftFilters.role}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('list.all_roles'),
                                    },
                                    ...options.roleFilters,
                                ]}
                                onValueChange={(role) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        role,
                                    }))
                                }
                            />
                            <ToolbarSelect
                                value={draftFilters.locale}
                                options={[
                                    {
                                        value: 'all',
                                        label: t('list.all_locales'),
                                    },
                                    ...options.locales,
                                ]}
                                onValueChange={(locale) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        locale,
                                    }))
                                }
                            />
                        </div>

                        <div className="flex flex-wrap items-center gap-2 xl:justify-end">
                            <Button type="submit" size="sm">
                                <Filter className="size-4" />
                                {t('actions.apply')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={resetFilters}
                            >
                                <RotateCcw className="size-4" />
                                {t('actions.reset')}
                            </Button>
                        </div>
                    </div>
                    <div className="mt-2 text-xs text-muted-foreground">
                        {resultLabel} · {t('page.restricted_note')}
                    </div>
                </form>

                {users.data.length === 0 ? (
                    <EmptyState
                        title={
                            hasActiveFilters
                                ? t('list.no_results_title')
                                : t('list.empty_title')
                        }
                        description={
                            hasActiveFilters
                                ? t('list.no_results_description')
                                : t('list.empty_description')
                        }
                    />
                ) : (
                    <UserTable
                        allVisibleSelected={allVisibleSelected}
                        locale={locale}
                        onToggleAllVisible={toggleAllVisible}
                        onToggleUser={toggleUser}
                        selectedUserIds={selectedUserIds}
                        someVisibleSelected={someVisibleSelected}
                        t={t}
                        users={users.data}
                    />
                )}

                <UserTableFooter
                    selectedCount={selectedCount}
                    t={t}
                    total={users.meta.total}
                    currentPage={users.meta.currentPage}
                    lastPage={users.meta.lastPage}
                    previous={users.links.previous}
                    next={users.links.next}
                />
            </div>
        </>
    );
}

function UserTable({
    allVisibleSelected,
    locale,
    onToggleAllVisible,
    onToggleUser,
    selectedUserIds,
    someVisibleSelected,
    t,
    users,
}: {
    allVisibleSelected: boolean;
    locale: string;
    onToggleAllVisible: (checked: boolean) => void;
    onToggleUser: (userId: string, checked: boolean) => void;
    selectedUserIds: string[];
    someVisibleSelected: boolean;
    t: (key: string, replacements?: Record<string, string | number>) => string;
    users: UserManagementItem[];
}) {
    return (
        <div className="relative flex flex-col gap-4 overflow-auto">
            <div className="overflow-hidden rounded-lg border bg-card">
                <div className="overflow-x-auto">
                    <Table>
                        <TableHeader className="sticky top-0 z-10 bg-muted">
                            <TableRow>
                                <TableHead className="w-10">
                                    <div className="flex items-center justify-center">
                                        <Checkbox
                                            checked={allVisibleSelected}
                                            indeterminate={
                                                someVisibleSelected &&
                                                !allVisibleSelected
                                            }
                                            onCheckedChange={(value) =>
                                                onToggleAllVisible(!!value)
                                            }
                                            aria-label="Select all"
                                        />
                                    </div>
                                </TableHead>
                                <TableHead>{t('fields.name')}</TableHead>
                                <TableHead>{t('fields.roles')}</TableHead>
                                <TableHead>{t('fields.status')}</TableHead>
                                <TableHead>
                                    {t('fields.preferred_locale')}
                                </TableHead>
                                <TableHead>
                                    {t('fields.last_login_at')}
                                </TableHead>
                                <TableHead>{t('fields.created_at')}</TableHead>
                                <TableHead className="text-right">
                                    {t('actions.actions')}
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody className="**:data-[slot=table-cell]:first:w-10">
                            {users.map((user) => (
                                <TableRow
                                    key={user.id}
                                    data-state={
                                        selectedUserIds.includes(user.id) &&
                                        'selected'
                                    }
                                >
                                    <TableCell>
                                        <div className="flex items-center justify-center">
                                            <Checkbox
                                                checked={selectedUserIds.includes(
                                                    user.id,
                                                )}
                                                onCheckedChange={(value) =>
                                                    onToggleUser(
                                                        user.id,
                                                        !!value,
                                                    )
                                                }
                                                aria-label="Select row"
                                            />
                                        </div>
                                    </TableCell>
                                    <TableCell className="min-w-72">
                                        <div className="space-y-1">
                                            <Link
                                                href={userShow(user.id)}
                                                className="line-clamp-1 font-medium hover:underline"
                                            >
                                                {user.name}
                                            </Link>
                                            <div className="line-clamp-1 text-xs text-muted-foreground">
                                                {user.email}
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell className="min-w-48">
                                        <div className="flex flex-wrap gap-1.5">
                                            {user.roles.length > 0 ? (
                                                user.roles.map((role) => (
                                                    <Badge
                                                        key={role.value}
                                                        variant="secondary"
                                                        className="rounded-md"
                                                    >
                                                        {role.label}
                                                    </Badge>
                                                ))
                                            ) : (
                                                <span className="text-sm text-muted-foreground">
                                                    -
                                                </span>
                                            )}
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <UserStatusBadge
                                            value={user.status}
                                            label={t(`status.${user.status}`)}
                                        />
                                    </TableCell>
                                    <TableCell className="min-w-36">
                                        {user.preferredLocale}
                                    </TableCell>
                                    <TableCell className="min-w-40">
                                        {formatDateTime(
                                            user.lastLoginAt,
                                            locale,
                                        )}
                                    </TableCell>
                                    <TableCell className="min-w-40">
                                        {formatDateTime(user.createdAt, locale)}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex justify-end">
                                            <UserActionsMenu
                                                user={user}
                                                t={t}
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </div>
    );
}

function UserActionsMenu({
    t,
    user,
}: {
    t: (key: string) => string;
    user: UserManagementItem;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button type="button" variant="outline" size="icon-sm">
                    <MoreHorizontal className="size-4" />
                    <span className="sr-only">{t('actions.actions')}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem asChild>
                    <Link href={userShow(user.id)}>
                        <UserRoundCog className="size-4" />
                        {t('actions.view_edit')}
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function UserTableFooter({
    currentPage,
    lastPage,
    next,
    previous,
    selectedCount,
    t,
    total,
}: {
    currentPage: number;
    lastPage: number;
    next: string | null;
    previous: string | null;
    selectedCount: number;
    t: (key: string, replacements?: Record<string, string | number>) => string;
    total: number;
}) {
    if (total === 0) {
        return null;
    }

    return (
        <div className="flex items-center justify-between px-4">
            <div className="hidden flex-1 text-sm text-muted-foreground lg:flex">
                {t('list.selected_rows', {
                    selected: selectedCount,
                    total,
                })}
            </div>
            <div className="flex w-full items-center gap-8 lg:w-fit">
                <div className="flex w-fit items-center justify-center text-sm font-medium">
                    {t('list.page_indicator', {
                        current: currentPage,
                        last: lastPage,
                    })}
                </div>
                <div className="ml-auto flex items-center gap-2 lg:ml-0">
                    <Button
                        asChild={currentPage > 1}
                        variant="outline"
                        className="hidden h-8 w-8 p-0 lg:flex"
                        disabled={currentPage <= 1}
                    >
                        {currentPage > 1 ? (
                            <Link href={usersIndex.url({ query: { page: 1 } })}>
                                <span className="sr-only">
                                    {t('actions.previous')}
                                </span>
                                <ChevronsLeft className="size-4" />
                            </Link>
                        ) : (
                            <span>
                                <ChevronsLeft className="size-4" />
                            </span>
                        )}
                    </Button>
                    <Button
                        asChild={Boolean(previous)}
                        variant="outline"
                        className="size-8"
                        size="icon"
                        disabled={!previous}
                    >
                        {previous ? (
                            <Link href={previous}>
                                <span className="sr-only">
                                    {t('actions.previous')}
                                </span>
                                <ChevronLeft className="size-4" />
                            </Link>
                        ) : (
                            <span>
                                <ChevronLeft className="size-4" />
                            </span>
                        )}
                    </Button>
                    <Button
                        asChild={Boolean(next)}
                        variant="outline"
                        className="size-8"
                        size="icon"
                        disabled={!next}
                    >
                        {next ? (
                            <Link href={next}>
                                <span className="sr-only">
                                    {t('actions.next')}
                                </span>
                                <ChevronRight className="size-4" />
                            </Link>
                        ) : (
                            <span>
                                <ChevronRight className="size-4" />
                            </span>
                        )}
                    </Button>
                    <Button
                        asChild={currentPage < lastPage}
                        variant="outline"
                        className="hidden size-8 lg:flex"
                        size="icon"
                        disabled={currentPage >= lastPage}
                    >
                        {currentPage < lastPage ? (
                            <Link
                                href={usersIndex.url({
                                    query: { page: lastPage },
                                })}
                            >
                                <span className="sr-only">
                                    {t('actions.next')}
                                </span>
                                <ChevronsRight className="size-4" />
                            </Link>
                        ) : (
                            <span>
                                <ChevronsRight className="size-4" />
                            </span>
                        )}
                    </Button>
                </div>
            </div>
        </div>
    );
}

function ToolbarSelect({
    onValueChange,
    options,
    value,
}: {
    onValueChange: (value: string) => void;
    options: Array<{ value: string; label: string }>;
    value: string;
}) {
    return (
        <Select
            value={value}
            onValueChange={(nextValue) => {
                if (nextValue !== null) {
                    onValueChange(nextValue);
                }
            }}
        >
            <SelectTrigger className="h-9 w-full xl:w-44">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
    },
    {
        title: 'Users',
        href: usersIndex(),
    },
];

UserIndex.layout = {
    breadcrumbs,
};
