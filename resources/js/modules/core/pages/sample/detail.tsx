import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SampleEmptyState } from '@/modules/core/components/sample/sample-empty-state';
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
import { Separator } from '@/shared/components/ui/separator';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    destroy as sampleDestroy,
    detail as sampleDetail,
    edit as sampleEdit,
    index as sampleIndex,
    show as sampleShow,
} from '@/routes/sample';
import type { SampleItem, SampleOptions } from '@/modules/core/types/sample';
import type { BreadcrumbItem } from '@/shared/types';

type Props = {
    item: SampleItem | null;
    options: SampleOptions;
};

export default function SampleDetail({ item, options }: Props) {
    const { locale, t } = useTranslation({ namespace: 'core.sample' });
    const [deleteOpen, setDeleteOpen] = useState(false);

    function deleteItem() {
        if (!item) {
            return;
        }

        router.delete(sampleDestroy(item.sampleCode).url, {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title={t('detail.head_title')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <SamplePageHeader
                    eyebrow={t('title')}
                    title={t('detail.title')}
                    description={t('detail.description')}
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={sampleIndex()}>
                                    <ArrowLeft className="size-4" />
                                    {t('actions.open_list')}
                                </Link>
                            </Button>
                            {item && (
                                <>
                                    <Button asChild variant="outline">
                                        <Link
                                            href={sampleEdit(item.sampleCode)}
                                        >
                                            <Pencil className="size-4" />
                                            {t('actions.edit')}
                                        </Link>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        onClick={() => setDeleteOpen(true)}
                                    >
                                        <Trash2 className="size-4" />
                                        {t('actions.delete')}
                                    </Button>
                                </>
                            )}
                        </>
                    }
                />
                {item ? (
                    <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
                        <section className="rounded-lg border bg-card p-5">
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div className="space-y-2">
                                    <div className="text-sm font-medium text-muted-foreground">
                                        {item.sampleCode}
                                    </div>
                                    <h2 className="text-xl font-semibold">
                                        {item.title}
                                    </h2>
                                </div>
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
                                </div>
                            </div>
                            <Separator className="my-5" />
                            <p className="leading-7 whitespace-pre-wrap text-muted-foreground">
                                {item.summary ?? t('detail.summary_empty')}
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
                        </section>
                        <aside className="rounded-lg border bg-card p-5">
                            <h2 className="text-base font-medium">
                                {t('detail.metadata')}
                            </h2>
                            <dl className="mt-4 grid gap-4 text-sm">
                                <MetadataRow
                                    label={t('fields.category')}
                                    value={optionLabel(
                                        options,
                                        'categories',
                                        item.category,
                                    )}
                                />
                                <MetadataRow
                                    label={t('fields.owner_name')}
                                    value={item.ownerName ?? '-'}
                                />
                                <MetadataRow
                                    label={t('fields.due_date')}
                                    value={formatDate(item.dueDate, locale)}
                                />
                                <MetadataRow
                                    label={t('fields.estimate_hours')}
                                    value={item.estimateHours}
                                />
                                <MetadataRow
                                    label={t('fields.created_by')}
                                    value={item.creatorName ?? '-'}
                                />
                                <MetadataRow
                                    label={t('fields.created_at')}
                                    value={formatDateTime(
                                        item.createdAt,
                                        locale,
                                    )}
                                />
                                <MetadataRow
                                    label={t('fields.updated_at')}
                                    value={formatDateTime(
                                        item.updatedAt,
                                        locale,
                                    )}
                                />
                            </dl>
                        </aside>
                    </div>
                ) : (
                    <SampleEmptyState
                        title={t('detail.empty_title')}
                        description={t('detail.empty_description')}
                        actionLabel={t('actions.new')}
                    />
                )}
            </div>
            {item && (
                <ConfirmDialog
                    open={deleteOpen}
                    destructive
                    title={t('confirm_delete.title')}
                    description={t('confirm_delete.description', {
                        name: item.title,
                    })}
                    confirmLabel={t('confirm_delete.confirm')}
                    cancelLabel={t('common.actions.cancel')}
                    onConfirm={deleteItem}
                    onOpenChange={setDeleteOpen}
                />
            )}
        </>
    );
}

function MetadataRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid gap-1">
            <dt className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </dt>
            <dd className="break-words text-foreground">{value}</dd>
        </div>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sample List',
        href: sampleIndex(),
    },
    {
        title: 'Sample Detail',
        href: sampleDetail(),
    },
];

SampleDetail.layout = ({ item }: Props) => ({
    breadcrumbs: item
        ? [
              breadcrumbs[0],
              {
                  title: item.sampleCode,
                  href: sampleShow(item.sampleCode),
              },
          ]
        : breadcrumbs,
});
