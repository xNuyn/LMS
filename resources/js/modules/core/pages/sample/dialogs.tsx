import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Eye, FilePlus2, RotateCcw, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { SampleEmptyState } from '@/modules/core/components/sample/sample-empty-state';
import { SampleForm } from '@/modules/core/components/sample/sample-form';
import { SamplePageHeader } from '@/modules/core/components/sample/sample-page-header';
import { SampleStatusBadge } from '@/modules/core/components/sample/sample-status-badge';
import { optionLabel } from '@/modules/core/components/sample/sample-utils';
import { ConfirmDialog } from '@/shared/components/confirm-dialog';
import { Button } from '@/shared/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/shared/components/ui/dialog';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    destroy as sampleDestroy,
    dialogs as sampleDialogs,
    index as sampleIndex,
} from '@/routes/sample';
import type {
    SampleFormDefaults,
    SampleItem,
    SampleOptions,
} from '@/modules/core/types/sample';
import type { BreadcrumbItem } from '@/shared/types';
import type { ReactNode } from 'react';

type Props = {
    item: SampleItem | null;
    defaults: SampleFormDefaults;
    options: SampleOptions;
};

export default function SampleDialogs({ item, defaults, options }: Props) {
    const { t } = useTranslation({ namespace: 'core.sample' });
    const [createOpen, setCreateOpen] = useState(false);
    const [detailOpen, setDetailOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [discardOpen, setDiscardOpen] = useState(false);

    function deleteItem() {
        if (!item) {
            return;
        }

        router.delete(sampleDestroy(item.sampleCode).url, {
            preserveScroll: true,
            onFinish: () => setDeleteOpen(false),
        });
    }

    return (
        <>
            <Head title={t('dialogs.head_title')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <SamplePageHeader
                    eyebrow={t('title')}
                    title={t('dialogs.title')}
                    description={t('dialogs.description')}
                    actions={
                        <Button asChild variant="outline">
                            <Link href={sampleIndex()}>
                                <ArrowLeft className="size-4" />
                                {t('actions.open_list')}
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <DialogPattern
                        title={t('dialogs.create_title')}
                        description={t('dialogs.create_description')}
                        icon={<FilePlus2 className="size-4" />}
                        actionLabel={t('dialogs.open_create')}
                        onOpen={() => setCreateOpen(true)}
                    />
                    <DialogPattern
                        title={t('dialogs.detail_title')}
                        description={t('dialogs.detail_description')}
                        icon={<Eye className="size-4" />}
                        actionLabel={t('dialogs.open_detail')}
                        disabled={!item}
                        disabledMessage={t('dialogs.requires_record')}
                        onOpen={() => setDetailOpen(true)}
                    />
                    <DialogPattern
                        title={t('dialogs.delete_title')}
                        description={t('dialogs.delete_description')}
                        icon={<Trash2 className="size-4" />}
                        actionLabel={t('dialogs.open_delete')}
                        disabled={!item}
                        disabledMessage={t('dialogs.requires_record')}
                        onOpen={() => setDeleteOpen(true)}
                    />
                    <DialogPattern
                        title={t('dialogs.discard_title')}
                        description={t('dialogs.discard_description')}
                        icon={<RotateCcw className="size-4" />}
                        actionLabel={t('dialogs.open_discard')}
                        onOpen={() => setDiscardOpen(true)}
                    />
                </div>

                {!item && (
                    <SampleEmptyState
                        title={t('list.empty_title')}
                        description={t('list.empty_description')}
                        actionLabel={t('actions.new')}
                    />
                )}
            </div>

            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent className="max-h-[calc(100vh-2rem)] overflow-y-auto rounded-lg sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>{t('dialogs.create_title')}</DialogTitle>
                        <DialogDescription>
                            {t('dialogs.create_description')}
                        </DialogDescription>
                    </DialogHeader>
                    <SampleForm
                        mode="create"
                        defaults={defaults}
                        options={options}
                        labels={{
                            validationTitle: t('form.validation_title'),
                            submit: t('actions.create'),
                            submitting: t('form.submitting_create'),
                            reset: t('common.actions.reset'),
                            detailsSection: t('form.details_section'),
                            planningSection: t('form.planning_section'),
                            visibilitySection: t('form.visibility_section'),
                        }}
                        fields={{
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
                        }}
                        placeholders={{
                            sample_code: t('placeholders.sample_code'),
                            title: t('placeholders.title'),
                            summary: t('placeholders.summary'),
                            owner_name: t('placeholders.owner_name'),
                            tag_list: t('placeholders.tag_list'),
                        }}
                    />
                </DialogContent>
            </Dialog>

            <Dialog open={detailOpen} onOpenChange={setDetailOpen}>
                <DialogContent className="rounded-lg sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>{t('dialogs.detail_title')}</DialogTitle>
                        <DialogDescription>
                            {t('dialogs.detail_description')}
                        </DialogDescription>
                    </DialogHeader>
                    {item && (
                        <div className="grid gap-4">
                            <div>
                                <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                    {item.sampleCode}
                                </div>
                                <h2 className="mt-1 text-lg font-semibold">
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
                            <p className="text-sm leading-6 text-muted-foreground">
                                {item.summary ?? t('detail.summary_empty')}
                            </p>
                        </div>
                    )}
                </DialogContent>
            </Dialog>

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

            <ConfirmDialog
                open={discardOpen}
                title={t('confirm_discard.title')}
                description={t('confirm_discard.description')}
                confirmLabel={t('confirm_discard.confirm')}
                cancelLabel={t('common.actions.cancel')}
                onConfirm={() => setDiscardOpen(false)}
                onOpenChange={setDiscardOpen}
            />
        </>
    );
}

function DialogPattern({
    title,
    description,
    icon,
    actionLabel,
    disabled = false,
    disabledMessage,
    onOpen,
}: {
    title: string;
    description: string;
    icon: ReactNode;
    actionLabel: string;
    disabled?: boolean;
    disabledMessage?: string;
    onOpen: () => void;
}) {
    return (
        <section className="grid gap-4 rounded-lg border bg-card p-4">
            <div className="flex size-9 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                {icon}
            </div>
            <div className="space-y-1">
                <h2 className="text-base font-medium">{title}</h2>
                <p className="text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
            </div>
            {disabled && disabledMessage && (
                <p className="text-xs text-muted-foreground">
                    {disabledMessage}
                </p>
            )}
            <Button
                type="button"
                variant="outline"
                disabled={disabled}
                onClick={onOpen}
            >
                {icon}
                {actionLabel}
            </Button>
        </section>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sample List',
        href: sampleIndex(),
    },
    {
        title: 'Sample Dialogs',
        href: sampleDialogs(),
    },
];

SampleDialogs.layout = {
    breadcrumbs,
};
