import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarClock,
    Eye,
    FilePlus2,
    Pencil,
    Plus,
    ShieldCheck,
    Trash2,
    UserRound,
} from 'lucide-react';
import { useState } from 'react';
import { SampleEmptyState } from '@/modules/core/components/sample/sample-empty-state';
import { SampleFilterToolbar } from '@/modules/core/components/sample/sample-filter-toolbar';
import { SampleForm } from '@/modules/core/components/sample/sample-form';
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
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/shared/components/ui/dialog';
import { Separator } from '@/shared/components/ui/separator';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    destroy as sampleDestroy,
    index as sampleIndex,
    show as sampleShow,
    workbench as sampleWorkbench,
} from '@/routes/sample';
import type {
    SampleFilters,
    SampleFormDefaults,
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
    selectedItem: SampleItem | null;
    defaults: SampleFormDefaults;
};

export default function SampleWorkbench({
    items,
    filters,
    options,
    stats,
    selectedItem,
    defaults,
}: Props) {
    const { locale, t } = useTranslation({ namespace: 'core.sample' });
    const [createOpen, setCreateOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<SampleItem | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<SampleItem | null>(null);

    function visit(nextFilters: SampleFilters, selected?: string) {
        router.get(
            sampleWorkbench.url({
                query: {
                    ...nextFilters,
                    ...(selected ? { selected } : {}),
                },
            }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    }

    function selectItem(item: SampleItem) {
        visit(filters, item.sampleCode);
    }

    function deleteItem() {
        if (!deleteTarget) {
            return;
        }

        router.delete(sampleDestroy(deleteTarget.sampleCode).url, {
            data: {
                return_to: 'workbench',
            },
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
            <Head title={t('workbench.head_title')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <SamplePageHeader
                    eyebrow={t('title')}
                    title={t('workbench.title')}
                    description={t('workbench.description')}
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={sampleIndex()}>
                                    <Eye className="size-4" />
                                    {t('actions.open_list')}
                                </Link>
                            </Button>
                            <Button
                                type="button"
                                onClick={() => setCreateOpen(true)}
                            >
                                <Plus className="size-4" />
                                {t('actions.new')}
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-2 md:grid-cols-3 xl:grid-cols-6">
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
                    showViewToggle={false}
                    onApply={(nextFilters) => visit(nextFilters)}
                />

                {items.data.length === 0 ? (
                    <SampleEmptyState
                        title={t('list.empty_title')}
                        description={t('list.empty_description')}
                        actionLabel={t('actions.new')}
                        onAction={() => setCreateOpen(true)}
                    />
                ) : (
                    <div className="grid min-h-[34rem] gap-4 xl:grid-cols-[minmax(22rem,28rem)_minmax(0,1fr)]">
                        <section className="overflow-hidden rounded-lg border bg-card">
                            <div className="border-b px-4 py-3">
                                <h2 className="text-sm font-medium">
                                    {t('workbench.records')}
                                </h2>
                            </div>
                            <div className="max-h-[38rem] overflow-y-auto">
                                {items.data.map((item) => (
                                    <button
                                        key={item.id}
                                        type="button"
                                        className="grid w-full gap-2 border-b px-4 py-3 text-left transition-colors last:border-b-0 hover:bg-muted/40 data-[selected=true]:bg-muted/60"
                                        data-selected={
                                            item.sampleCode ===
                                            selectedItem?.sampleCode
                                        }
                                        onClick={() => selectItem(item)}
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                                    {item.sampleCode}
                                                </div>
                                                <div className="truncate text-sm font-medium">
                                                    {item.title}
                                                </div>
                                            </div>
                                            <SampleStatusBadge
                                                value={item.status}
                                                label={optionLabel(
                                                    options,
                                                    'statuses',
                                                    item.status,
                                                )}
                                            />
                                        </div>
                                        <div className="flex flex-wrap gap-1.5">
                                            <SampleStatusBadge
                                                tone="priority"
                                                value={item.priority}
                                                label={optionLabel(
                                                    options,
                                                    'priorities',
                                                    item.priority,
                                                )}
                                            />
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
                                        </div>
                                    </button>
                                ))}
                            </div>
                        </section>

                        <SampleDetailPanel
                            item={selectedItem}
                            options={options}
                            locale={locale}
                            labels={{
                                emptyTitle: t('detail.empty_title'),
                                emptyDescription: t(
                                    'workbench.empty_selection',
                                ),
                                edit: t('actions.edit'),
                                delete: t('actions.delete'),
                                detail: t('actions.detail'),
                                metadata: t('detail.metadata'),
                                category: t('fields.category'),
                                owner: t('fields.owner_name'),
                                dueDate: t('fields.due_date'),
                                estimateHours: t('fields.estimate_hours'),
                                createdBy: t('fields.created_by'),
                                createdAt: t('fields.created_at'),
                                updatedAt: t('fields.updated_at'),
                                public: t('visibility.public'),
                                private: t('visibility.private'),
                                summaryEmpty: t('detail.summary_empty'),
                            }}
                            onEdit={setEditingItem}
                            onDelete={setDeleteTarget}
                        />
                    </div>
                )}
            </div>

            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent className="max-h-[calc(100vh-2rem)] overflow-y-auto rounded-lg sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>{t('form.create_title')}</DialogTitle>
                        <DialogDescription>
                            {t('form.create_description')}
                        </DialogDescription>
                    </DialogHeader>
                    <SampleForm
                        mode="create"
                        defaults={defaults}
                        options={options}
                        redirectTo="workbench"
                        labels={formLabels(t, 'create')}
                        fields={formFields(t)}
                        placeholders={formPlaceholders(t)}
                    />
                </DialogContent>
            </Dialog>

            <Dialog
                open={Boolean(editingItem)}
                onOpenChange={(open) => {
                    if (!open) {
                        setEditingItem(null);
                    }
                }}
            >
                <DialogContent className="max-h-[calc(100vh-2rem)] overflow-y-auto rounded-lg sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>{t('form.update_title')}</DialogTitle>
                        <DialogDescription>
                            {t('form.update_description')}
                        </DialogDescription>
                    </DialogHeader>
                    {editingItem && (
                        <SampleForm
                            key={editingItem.id}
                            mode="update"
                            item={editingItem}
                            options={options}
                            redirectTo="workbench"
                            labels={formLabels(t, 'update')}
                            fields={formFields(t)}
                            placeholders={formPlaceholders(t)}
                        />
                    )}
                </DialogContent>
            </Dialog>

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

function SampleDetailPanel({
    item,
    options,
    locale,
    labels,
    onEdit,
    onDelete,
}: {
    item: SampleItem | null;
    options: SampleOptions;
    locale: string;
    labels: Record<string, string>;
    onEdit: (item: SampleItem) => void;
    onDelete: (item: SampleItem) => void;
}) {
    if (!item) {
        return (
            <section className="flex min-h-80 flex-col items-center justify-center gap-3 rounded-lg border border-dashed bg-muted/20 p-8 text-center">
                <div className="flex size-12 items-center justify-center rounded-lg bg-background ring-1 ring-border">
                    <FilePlus2 className="size-5 text-muted-foreground" />
                </div>
                <div className="max-w-md space-y-1">
                    <h2 className="text-base font-medium">
                        {labels.emptyTitle}
                    </h2>
                    <p className="text-sm leading-6 text-muted-foreground">
                        {labels.emptyDescription}
                    </p>
                </div>
            </section>
        );
    }

    return (
        <section className="rounded-lg border bg-card p-5">
            <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div className="min-w-0 space-y-2">
                    <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        {item.sampleCode}
                    </div>
                    <h2 className="text-xl font-semibold">{item.title}</h2>
                    <div className="flex flex-wrap gap-2">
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
                        <Badge variant="secondary" className="rounded-md">
                            <ShieldCheck className="size-3.5" />
                            {item.isPublic ? labels.public : labels.private}
                        </Badge>
                    </div>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button asChild variant="outline" size="sm">
                        <Link href={sampleShow(item.sampleCode)}>
                            <Eye className="size-4" />
                            {labels.detail}
                        </Link>
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => onEdit(item)}
                    >
                        <Pencil className="size-4" />
                        {labels.edit}
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        onClick={() => onDelete(item)}
                    >
                        <Trash2 className="size-4" />
                        {labels.delete}
                    </Button>
                </div>
            </div>

            <Separator className="my-5" />

            <p className="leading-7 whitespace-pre-wrap text-muted-foreground">
                {item.summary ?? labels.summaryEmpty}
            </p>

            {item.tags.length > 0 && (
                <div className="mt-5 flex flex-wrap gap-2">
                    {item.tags.map((tag) => (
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

            <div className="mt-6 grid gap-3 rounded-lg border bg-muted/20 p-4 md:grid-cols-2">
                <MetadataLine
                    icon={<ShieldCheck className="size-4" />}
                    label={labels.category}
                    value={optionLabel(options, 'categories', item.category)}
                />
                <MetadataLine
                    icon={<UserRound className="size-4" />}
                    label={labels.owner}
                    value={item.ownerName ?? '-'}
                />
                <MetadataLine
                    icon={<CalendarClock className="size-4" />}
                    label={labels.dueDate}
                    value={formatDate(item.dueDate, locale)}
                />
                <MetadataLine
                    icon={<CalendarClock className="size-4" />}
                    label={labels.estimateHours}
                    value={item.estimateHours}
                />
                <MetadataLine
                    icon={<UserRound className="size-4" />}
                    label={labels.createdBy}
                    value={item.creatorName ?? '-'}
                />
                <MetadataLine
                    icon={<CalendarClock className="size-4" />}
                    label={labels.updatedAt}
                    value={formatDateTime(item.updatedAt, locale)}
                />
            </div>
        </section>
    );
}

function MetadataLine({
    icon,
    label,
    value,
}: {
    icon: ReactNode;
    label: string;
    value: string;
}) {
    return (
        <div className="flex items-start gap-3 text-sm">
            <span className="mt-0.5 text-muted-foreground">{icon}</span>
            <div className="min-w-0">
                <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                    {label}
                </div>
                <div className="break-words">{value}</div>
            </div>
        </div>
    );
}

function formLabels(
    t: ReturnType<typeof useTranslation>['t'],
    mode: 'create' | 'update',
) {
    return {
        validationTitle: t('form.validation_title'),
        submit: mode === 'create' ? t('actions.create') : t('actions.save'),
        submitting:
            mode === 'create'
                ? t('form.submitting_create')
                : t('form.submitting_update'),
        reset: t('common.actions.reset'),
        detailsSection: t('form.details_section'),
        planningSection: t('form.planning_section'),
        visibilitySection: t('form.visibility_section'),
    };
}

function formFields(t: ReturnType<typeof useTranslation>['t']) {
    return {
        sample_code: t('fields.sample_code'),
        title: t('fields.title'),
        summary: t('fields.summary'),
        status: t('fields.status'),
        priority: t('fields.priority'),
        category: t('fields.category'),
        owner_name: t('fields.owner_name'),
        due_date: t('fields.due_date'),
        estimate_hours: t('fields.estimate_hours'),
        is_public: t('fields.is_public'),
        tag_list: t('fields.tag_list'),
    };
}

function formPlaceholders(t: ReturnType<typeof useTranslation>['t']) {
    return {
        sample_code: t('placeholders.sample_code'),
        title: t('placeholders.title'),
        summary: t('placeholders.summary'),
        owner_name: t('placeholders.owner_name'),
        tag_list: t('placeholders.tag_list'),
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sample Workbench',
        href: sampleWorkbench(),
    },
];

SampleWorkbench.layout = {
    breadcrumbs,
};
