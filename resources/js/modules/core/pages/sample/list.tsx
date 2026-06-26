import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarClock,
    Clock3,
    Eye,
    MoreHorizontal,
    Pencil,
    Plus,
    ShieldCheck,
    Tags,
    Trash2,
    UserRound,
} from 'lucide-react';
import { useState } from 'react';
import { SampleEmptyState } from '@/modules/core/components/sample/sample-empty-state';
import { SampleFilterToolbar } from '@/modules/core/components/sample/sample-filter-toolbar';
import { SamplePageHeader } from '@/modules/core/components/sample/sample-page-header';
import { SampleStatusBadge } from '@/modules/core/components/sample/sample-status-badge';
import {
    formatDate,
    formatDateTime,
    optionLabel,
} from '@/modules/core/components/sample/sample-utils';
import { ConfirmDialog } from '@/shared/components/confirm-dialog';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/shared/components/ui/dropdown-menu';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    create as sampleCreate,
    destroy as sampleDestroy,
    edit as sampleEdit,
    index as sampleIndex,
    show as sampleShow,
} from '@/routes/sample';
import type {
    SampleFilters,
    SampleItem,
    SampleOptions,
    SamplePaginator,
    SampleStats,
} from '@/modules/core/types/sample';
import type { BreadcrumbItem } from '@/shared/types';
import type { ReactNode } from 'react';

type Props = {
    items: SamplePaginator;
    filters: SampleFilters;
    options: SampleOptions;
    stats: SampleStats;
};

export default function SampleList({ items, filters, options, stats }: Props) {
    const { locale, t } = useTranslation({ namespace: 'core.sample' });
    const [deleteTarget, setDeleteTarget] = useState<SampleItem | null>(null);

    function visit(nextFilters: SampleFilters) {
        router.get(
            sampleIndex.url({ query: nextFilters }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    }

    function deleteItem() {
        if (!deleteTarget) {
            return;
        }

        router.delete(sampleDestroy(deleteTarget.sampleCode).url, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    }

    const resultLabel =
        items.meta.total > 0
            ? t('list.results', {
                  from: items.meta.from ?? 0,
                  to: items.meta.to ?? 0,
                  total: items.meta.total,
              })
            : t('list.empty_title');

    return (
        <>
            <Head title={t('list.head_title')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <SamplePageHeader
                    eyebrow={t('title')}
                    title={t('list.title')}
                    description={t('list.description')}
                    actions={
                        <Button asChild>
                            <Link href={sampleCreate()}>
                                <Plus className="size-4" />
                                {t('actions.new')}
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-2 sm:grid-cols-3 xl:grid-cols-6">
                    {(
                        [
                            'total',
                            'active',
                            'blocked',
                            'dueSoon',
                            'public',
                            'archived',
                        ] as const
                    ).map((key) => (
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
                    ))}
                </div>

                <SampleFilterToolbar
                    filters={filters}
                    options={options}
                    resultLabel={resultLabel}
                    onApply={visit}
                />

                {items.data.length === 0 ? (
                    <SampleEmptyState
                        title={t('list.empty_title')}
                        description={t('list.empty_description')}
                        actionLabel={t('actions.new')}
                    />
                ) : filters.view === 'cards' ? (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {items.data.map((item) => (
                            <SampleCard
                                key={item.id}
                                item={item}
                                options={options}
                                locale={locale}
                                labels={{
                                    detail: t('actions.detail'),
                                    edit: t('actions.edit'),
                                    delete: t('actions.delete'),
                                    actions: t('table.actions'),
                                    owner: t('fields.owner_name'),
                                    dueDate: t('fields.due_date'),
                                    estimateHours: t('fields.estimate_hours'),
                                    public: t('visibility.public'),
                                    private: t('visibility.private'),
                                }}
                                onDelete={() => setDeleteTarget(item)}
                            />
                        ))}
                    </div>
                ) : (
                    <SampleTable
                        items={items.data}
                        options={options}
                        locale={locale}
                        labels={{
                            record: t('table.record'),
                            state: t('table.state'),
                            owner: t('table.owner'),
                            plan: t('table.plan'),
                            visibility: t('table.visibility'),
                            updated: t('table.updated'),
                            actions: t('table.actions'),
                            detail: t('actions.detail'),
                            edit: t('actions.edit'),
                            delete: t('actions.delete'),
                            public: t('visibility.public'),
                            private: t('visibility.private'),
                            tags: t('fields.tag_list'),
                            estimateHours: t('fields.estimate_hours'),
                        }}
                        onDelete={setDeleteTarget}
                    />
                )}

                {items.meta.lastPage > 1 && (
                    <div className="flex items-center justify-end gap-2">
                        <Button
                            asChild={Boolean(items.links.previous)}
                            variant="outline"
                            disabled={!items.links.previous}
                        >
                            {items.links.previous ? (
                                <Link href={items.links.previous}>
                                    {t('actions.previous')}
                                </Link>
                            ) : (
                                <span>{t('actions.previous')}</span>
                            )}
                        </Button>
                        <div className="text-sm text-muted-foreground">
                            {items.meta.currentPage} / {items.meta.lastPage}
                        </div>
                        <Button
                            asChild={Boolean(items.links.next)}
                            variant="outline"
                            disabled={!items.links.next}
                        >
                            {items.links.next ? (
                                <Link href={items.links.next}>
                                    {t('actions.next')}
                                </Link>
                            ) : (
                                <span>{t('actions.next')}</span>
                            )}
                        </Button>
                    </div>
                )}
            </div>
            {deleteTarget && (
                <ConfirmDialog
                    open={Boolean(deleteTarget)}
                    destructive
                    title={t('confirm_delete.title')}
                    description={t('confirm_delete.description', {
                        name: deleteTarget.title,
                    })}
                    confirmLabel={t('confirm_delete.confirm')}
                    cancelLabel={t('common.actions.cancel')}
                    onConfirm={deleteItem}
                    onOpenChange={(open) => {
                        if (!open) {
                            setDeleteTarget(null);
                        }
                    }}
                />
            )}
        </>
    );
}

function SampleCard({
    item,
    options,
    locale,
    labels,
    onDelete,
}: {
    item: SampleItem;
    options: SampleOptions;
    locale: string;
    labels: Record<string, string>;
    onDelete: () => void;
}) {
    return (
        <article className="grid gap-4 rounded-lg border bg-card p-4 transition-colors hover:border-foreground/20">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0 space-y-1">
                    <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        {item.sampleCode}
                    </div>
                    <Link
                        href={sampleShow(item.sampleCode)}
                        className="line-clamp-2 text-base font-medium text-foreground hover:underline"
                    >
                        {item.title}
                    </Link>
                </div>
                <SampleActionsMenu
                    item={item}
                    labels={labels}
                    onDelete={onDelete}
                />
            </div>

            <p className="line-clamp-3 min-h-16 text-sm leading-6 text-muted-foreground">
                {item.summary ?? ''}
            </p>

            <div className="flex flex-wrap gap-2">
                <SampleStatusBadge
                    value={item.status}
                    label={optionLabel(options, 'statuses', item.status)}
                />
                <SampleStatusBadge
                    tone="priority"
                    value={item.priority}
                    label={optionLabel(options, 'priorities', item.priority)}
                />
                <Badge variant="outline" className="rounded-md">
                    {optionLabel(options, 'categories', item.category)}
                </Badge>
                <Badge variant="secondary" className="rounded-md">
                    <ShieldCheck className="size-3.5" />
                    {item.isPublic ? labels.public : labels.private}
                </Badge>
            </div>

            <div className="grid gap-2 rounded-md bg-muted/30 p-3 text-sm">
                <MetaLine
                    icon={<UserRound className="size-4" />}
                    label={labels.owner}
                    value={item.ownerName ?? '-'}
                />
                <MetaLine
                    icon={<CalendarClock className="size-4" />}
                    label={labels.dueDate}
                    value={formatDate(item.dueDate, locale)}
                />
                <MetaLine
                    icon={<Clock3 className="size-4" />}
                    label={labels.estimateHours}
                    value={item.estimateHours}
                />
            </div>

            <div className="text-xs text-muted-foreground">
                {formatDateTime(item.updatedAt, locale)}
            </div>

            {item.tags.length > 0 && (
                <div className="flex flex-wrap gap-2">
                    {item.tags.slice(0, 4).map((tag) => (
                        <Badge
                            key={tag}
                            variant="secondary"
                            className="rounded-md"
                        >
                            {tag}
                        </Badge>
                    ))}
                </div>
            )}
        </article>
    );
}

function SampleTable({
    items,
    options,
    locale,
    labels,
    onDelete,
}: {
    items: SampleItem[];
    options: SampleOptions;
    locale: string;
    labels: Record<string, string>;
    onDelete: (item: SampleItem) => void;
}) {
    return (
        <div className="overflow-hidden rounded-lg border bg-card">
            <div className="overflow-x-auto">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{labels.record}</TableHead>
                            <TableHead>{labels.state}</TableHead>
                            <TableHead>{labels.owner}</TableHead>
                            <TableHead>{labels.plan}</TableHead>
                            <TableHead>{labels.visibility}</TableHead>
                            <TableHead>{labels.updated}</TableHead>
                            <TableHead className="text-right">
                                {labels.actions}
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {items.map((item) => (
                            <TableRow key={item.id}>
                                <TableCell className="min-w-72">
                                    <div className="space-y-1">
                                        <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                            {item.sampleCode}
                                        </div>
                                        <Link
                                            href={sampleShow(item.sampleCode)}
                                            className="line-clamp-1 font-medium hover:underline"
                                        >
                                            {item.title}
                                        </Link>
                                        {item.summary && (
                                            <div className="line-clamp-1 max-w-md text-xs text-muted-foreground">
                                                {item.summary}
                                            </div>
                                        )}
                                    </div>
                                </TableCell>
                                <TableCell className="min-w-44">
                                    <div className="flex flex-wrap gap-1.5">
                                        <SampleStatusBadge
                                            value={item.status}
                                            label={optionLabel(
                                                options,
                                                'statuses',
                                                item.status,
                                            )}
                                        />
                                        <SampleStatusBadge
                                            tone="priority"
                                            value={item.priority}
                                            label={optionLabel(
                                                options,
                                                'priorities',
                                                item.priority,
                                            )}
                                        />
                                    </div>
                                </TableCell>
                                <TableCell className="min-w-40">
                                    {item.ownerName ?? '-'}
                                </TableCell>
                                <TableCell className="min-w-48">
                                    <div className="space-y-1 text-sm">
                                        <div>
                                            {formatDate(item.dueDate, locale)}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {labels.estimateHours}:{' '}
                                            {item.estimateHours}
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell className="min-w-56">
                                    <div className="flex flex-wrap gap-1.5">
                                        <Badge
                                            variant="secondary"
                                            className="rounded-md"
                                        >
                                            {item.isPublic
                                                ? labels.public
                                                : labels.private}
                                        </Badge>
                                        <Badge
                                            variant="outline"
                                            className="rounded-md"
                                        >
                                            {optionLabel(
                                                options,
                                                'categories',
                                                item.category,
                                            )}
                                        </Badge>
                                        {item.tags.slice(0, 2).map((tag) => (
                                            <Badge
                                                key={tag}
                                                variant="secondary"
                                                className="rounded-md"
                                            >
                                                <Tags className="size-3.5" />
                                                {tag}
                                            </Badge>
                                        ))}
                                    </div>
                                </TableCell>
                                <TableCell className="min-w-40">
                                    {formatDateTime(item.updatedAt, locale)}
                                </TableCell>
                                <TableCell>
                                    <div className="flex justify-end">
                                        <SampleActionsMenu
                                            item={item}
                                            labels={labels}
                                            onDelete={() => onDelete(item)}
                                        />
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </div>
    );
}

function SampleActionsMenu({
    item,
    labels,
    onDelete,
}: {
    item: SampleItem;
    labels: Record<string, string>;
    onDelete: () => void;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button type="button" variant="outline" size="icon-sm">
                    <MoreHorizontal className="size-4" />
                    <span className="sr-only">{labels.actions}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem asChild>
                    <Link href={sampleShow(item.sampleCode)}>
                        <Eye className="size-4" />
                        {labels.detail}
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                    <Link href={sampleEdit(item.sampleCode)}>
                        <Pencil className="size-4" />
                        {labels.edit}
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem variant="destructive" onClick={onDelete}>
                    <Trash2 className="size-4" />
                    {labels.delete}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function MetaLine({
    icon,
    label,
    value,
}: {
    icon: ReactNode;
    label: string;
    value: string;
}) {
    return (
        <div className="flex items-center justify-between gap-3">
            <span className="flex min-w-0 items-center gap-2 text-muted-foreground">
                {icon}
                <span className="truncate">{label}</span>
            </span>
            <span className="truncate text-right">{value}</span>
        </div>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sample CRUD',
        href: sampleIndex(),
    },
];

SampleList.layout = {
    breadcrumbs,
};
