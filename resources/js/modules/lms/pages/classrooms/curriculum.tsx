import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    CheckCircle2,
    ClipboardList,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import {
    LmsEmptyState,
    LmsStatusBadge,
} from '@/modules/lms/components/common';
import {
    AsyncOptionCombobox,
    type AsyncOption,
} from '@/shared/components/forms/async-option-combobox';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import { useTranslation } from '@/shared/hooks/use-translation';
import { cn } from '@/shared/lib/utils';
import { dashboard as lmsDashboard } from '@/routes/lms';
import { show as classroomsShow } from '@/routes/lms/classrooms';
import {
    remove as curriculumRemove,
    store as curriculumStore,
    upgrade as curriculumUpgrade,
    update as curriculumUpdate,
} from '@/routes/lms/classrooms/curriculum';
import type {
    ClassroomCurriculumOptions,
    ClassroomCurriculumRow,
    ClassroomSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import { useCallback, useMemo } from 'react';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    classroom: Pick<ClassroomSummary, 'id' | 'name' | 'code' | 'status'>;
    curriculum: ClassroomCurriculumRow[];
    options: ClassroomCurriculumOptions;
};

export default function ClassroomCurriculum({
    classroom,
    curriculum,
    options,
}: Props) {
    const { t } = useTranslation();
    const attachForm = useForm({
        course_revision_id: '',
        starts_at: '',
        ends_at: '',
    });
    const selectedRevision = options.revisions.find(
        (revision) => revision.id === attachForm.data.course_revision_id,
    );
    const revisionOptions = useMemo(
        () =>
            options.revisions.map(
                (revision): AsyncOption => ({
                    value: revision.id,
                    label: revision.label,
                }),
            ),
        [options.revisions],
    );
    const loadRevisionOptions = useCallback(
        (query: string) => loadLocalRevisionOptions(revisionOptions, query),
        [revisionOptions],
    );
    const activeItems = curriculum.filter((item) => item.status === 'active');
    const updateItems = curriculum.filter((item) => item.hasNewerRevision);
    const attachDateError =
        attachForm.data.starts_at &&
        attachForm.data.ends_at &&
        attachForm.data.ends_at < attachForm.data.starts_at
            ? t('validation.date_order')
            : null;

    function attach(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (attachDateError) {
            return;
        }

        attachForm.post(curriculumStore(classroom.id).url, {
            preserveScroll: true,
            onSuccess: () => attachForm.reset(),
        });
    }

    return (
        <>
            <Head title={t('head', { name: classroom.name })} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="space-y-5 border-b pb-5">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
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
                                    {t('title')}
                                </h1>
                                <p className="max-w-3xl text-sm leading-6 text-muted-foreground">
                                    {t('description', {
                                        name: classroom.name,
                                    })}
                                </p>
                            </div>
                        </div>
                        <Button asChild variant="outline">
                            <Link href={classroomsShow(classroom.id)}>
                                <ArrowLeft className="size-4" />
                                {t('actions.back')}
                            </Link>
                        </Button>
                    </div>

                    <div className="grid gap-2 md:grid-cols-3">
                        <SummaryMetric
                            icon={<BookOpen className="size-4" />}
                            label={t('metrics.attached')}
                            value={curriculum.length}
                        />
                        <SummaryMetric
                            icon={<CheckCircle2 className="size-4" />}
                            label={t('metrics.active')}
                            value={activeItems.length}
                        />
                        <SummaryMetric
                            icon={<RefreshCw className="size-4" />}
                            label={t('metrics.updates')}
                            value={updateItems.length}
                        />
                    </div>
                </div>

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <section className="space-y-4">
                        <Panel
                            title={t('forms.attach_title')}
                            description={t('forms.attach_description')}
                        >
                            <form
                                onSubmit={attach}
                                className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_12rem_12rem_auto]"
                            >
                                <Field
                                    label={t('forms.revision')}
                                    error={attachForm.errors.course_revision_id}
                                >
                                    <AsyncOptionCombobox
                                        value={
                                            attachForm.data.course_revision_id
                                        }
                                        onValueChange={(value) =>
                                            attachForm.setData(
                                                'course_revision_id',
                                                value,
                                            )
                                        }
                                        initialOptions={revisionOptions}
                                        loadOptions={loadRevisionOptions}
                                        placeholder={t(
                                            'forms.revision_placeholder',
                                        )}
                                        searchPlaceholder={t(
                                            'forms.revision_search',
                                        )}
                                        emptyText={t(
                                            'forms.revision_empty',
                                        )}
                                        loadingText={t(
                                            'forms.revision_loading',
                                        )}
                                        clearLabel={t('forms.revision_clear')}
                                        allowClear
                                        invalid={Boolean(
                                            attachForm.errors
                                                .course_revision_id,
                                        )}
                                    />
                                </Field>
                                <Field
                                    label={t('forms.starts_at')}
                                    error={attachForm.errors.starts_at}
                                >
                                    <Input
                                        type="date"
                                        value={attachForm.data.starts_at}
                                        onChange={(event) =>
                                            attachForm.setData(
                                                'starts_at',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label={t('forms.ends_at')}
                                    error={
                                        attachDateError ??
                                        attachForm.errors.ends_at
                                    }
                                >
                                    <Input
                                        type="date"
                                        value={attachForm.data.ends_at}
                                        onChange={(event) =>
                                            attachForm.setData(
                                                'ends_at',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <div className="flex items-end">
                                    <Button
                                        type="submit"
                                        disabled={
                                            attachForm.processing ||
                                            Boolean(attachDateError)
                                        }
                                        className="w-full lg:w-auto"
                                    >
                                        <BookOpen className="size-4" />
                                        {t('actions.attach')}
                                    </Button>
                                </div>
                            </form>
                            {selectedRevision ? (
                                <div className="mt-4 rounded-lg border bg-muted/30 px-3 py-2 text-sm">
                                    <div className="font-medium">
                                        {selectedRevision.label}
                                    </div>
                                    <div className="text-muted-foreground">
                                        {t('forms.selected_revision')}
                                    </div>
                                </div>
                            ) : null}
                        </Panel>

                        <Panel
                            title={t('panels.curriculum')}
                            description={t('panels.curriculum_description')}
                        >
                            {curriculum.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('empty.curriculum')}
                                    description={t('empty.curriculum_help')}
                                />
                            ) : (
                                <div className="grid gap-3">
                                    {curriculum.map((item, index) => (
                                        <CurriculumCard
                                            key={item.id}
                                            classroom={classroom}
                                            index={index}
                                            item={item}
                                            options={options}
                                            t={t}
                                        />
                                    ))}
                                </div>
                            )}
                        </Panel>
                    </section>

                    <aside className="space-y-4">
                        <Panel title={t('panels.health')}>
                            <div className="grid gap-2">
                                <HealthRow
                                    done={curriculum.length > 0}
                                    label={t('health.has_curriculum')}
                                />
                                <HealthRow
                                    done={activeItems.length > 0}
                                    label={t('health.has_active')}
                                />
                                <HealthRow
                                    done={updateItems.length === 0}
                                    label={t('health.no_updates')}
                                />
                            </div>
                        </Panel>

                        <Panel title={t('panels.updates')}>
                            {updateItems.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('empty.updates')}
                                />
                            ) : (
                                <div className="grid gap-2">
                                    {updateItems.map((item) => (
                                        <button
                                            key={item.id}
                                            type="button"
                                            className="flex items-center justify-between gap-3 rounded-md border px-3 py-2 text-left text-sm transition-colors hover:bg-muted/50"
                                            onClick={() =>
                                                upgradeItem(classroom, item, t)
                                            }
                                        >
                                            <span className="min-w-0 truncate">
                                                {item.title}
                                            </span>
                                            <Badge
                                                variant="secondary"
                                                className="shrink-0 rounded-md"
                                            >
                                                {t('values.revision', {
                                                    revision:
                                                        item.latestRevisionNo,
                                                })}
                                            </Badge>
                                        </button>
                                    ))}
                                </div>
                            )}
                        </Panel>
                    </aside>
                </div>
            </div>
        </>
    );
}

function CurriculumCard({
    classroom,
    index,
    item,
    options,
    t,
}: {
    classroom: Props['classroom'];
    index: number;
    item: ClassroomCurriculumRow;
    options: ClassroomCurriculumOptions;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const form = useForm({
        starts_at: item.startsAt ?? '',
        ends_at: item.endsAt ?? '',
        status: item.status,
    });
    const dateOrderError =
        form.data.starts_at &&
        form.data.ends_at &&
        form.data.ends_at < form.data.starts_at
            ? t('validation.date_order')
            : null;

    function update() {
        if (dateOrderError) {
            return;
        }

        form.patch(curriculumUpdate([classroom.id, item.id]).url, {
            preserveScroll: true,
        });
    }

    function remove() {
        if (!window.confirm(t('confirm.remove'))) {
            return;
        }

        router.post(
            curriculumRemove([classroom.id, item.id]).url,
            {},
            { preserveScroll: true },
        );
    }

    return (
        <article className="rounded-lg border bg-background">
            <div className="flex flex-col gap-3 border-b px-4 py-3 lg:flex-row lg:items-start lg:justify-between">
                <div className="flex min-w-0 gap-3">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-md border bg-muted text-sm font-semibold text-muted-foreground">
                        {index + 1}
                    </span>
                    <div className="min-w-0 space-y-2">
                        <div className="space-y-1">
                            <h2 className="truncate font-medium">
                                {item.title}
                            </h2>
                            <p className="line-clamp-2 text-sm text-muted-foreground">
                                {item.revisionTitle ?? item.courseRevisionId}
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {t('values.revision', {
                                    revision: item.currentRevisionNo,
                                })}
                            </Badge>
                            {item.hasNewerRevision ? (
                                <Badge
                                    variant="secondary"
                                    className="rounded-md"
                                >
                                    {t('badges.newer_revision', {
                                        revision: item.latestRevisionNo,
                                    })}
                                </Badge>
                            ) : null}
                            <LmsStatusBadge
                                status={form.data.status}
                                label={statusLabel(form.data.status, t)}
                            />
                        </div>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2 lg:justify-end">
                    {item.hasNewerRevision && item.upgradeRevisionId ? (
                        <Button
                            type="button"
                            size="sm"
                            variant="secondary"
                            onClick={() => upgradeItem(classroom, item, t)}
                        >
                            <RefreshCw className="size-4" />
                            {t('actions.upgrade')}
                        </Button>
                    ) : null}
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={update}
                        disabled={form.processing || Boolean(dateOrderError)}
                    >
                        {t('actions.save')}
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="destructive"
                        onClick={remove}
                    >
                        <Trash2 className="size-4" />
                        {t('actions.remove')}
                    </Button>
                </div>
            </div>

            <div className="grid gap-4 p-4 lg:grid-cols-[1fr_12rem_12rem]">
                <Field label={t('forms.status')} error={form.errors.status}>
                    <Select
                        value={form.data.status}
                        onValueChange={(value) => {
                            if (value !== null) {
                                form.setData('status', value);
                            }
                        }}
                    >
                        <SelectTrigger>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {options.statuses.map((status) => (
                                <SelectItem
                                    key={status.value}
                                    value={status.value}
                                >
                                    {statusLabel(status.value, t)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </Field>
                <Field
                    label={t('forms.starts_at')}
                    error={form.errors.starts_at}
                >
                    <Input
                        type="date"
                        value={form.data.starts_at}
                        onChange={(event) =>
                            form.setData('starts_at', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label={t('forms.ends_at')}
                    error={dateOrderError ?? form.errors.ends_at}
                >
                    <Input
                        type="date"
                        value={form.data.ends_at}
                        onChange={(event) =>
                            form.setData('ends_at', event.target.value)
                        }
                    />
                </Field>
            </div>
        </article>
    );
}

function upgradeItem(
    classroom: Props['classroom'],
    item: ClassroomCurriculumRow,
    t: ReturnType<typeof useTranslation>['t'],
) {
    if (!item.upgradeRevisionId) {
        return;
    }

    if (
        !window.confirm(
            t('confirm.upgrade', {
                revision: item.latestRevisionNo,
            }),
        )
    ) {
        return;
    }

    router.patch(
        curriculumUpgrade([classroom.id, item.id]).url,
        {
            course_revision_id: item.upgradeRevisionId,
        },
        { preserveScroll: true },
    );
}

function loadLocalRevisionOptions(
    options: AsyncOption[],
    query: string,
): Promise<AsyncOption[]> {
    const normalizedQuery = normalizeSearch(query);

    if (normalizedQuery === '') {
        return Promise.resolve(options);
    }

    return Promise.resolve(
        options.filter((option) =>
            normalizeSearch(option.label).includes(normalizedQuery),
        ),
    );
}

function normalizeSearch(value: string): string {
    return value
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();
}

function SummaryMetric({
    icon,
    label,
    value,
}: {
    icon: ReactNode;
    label: string;
    value: number;
}) {
    return (
        <div className="flex items-center justify-between gap-3 rounded-lg border bg-background px-4 py-3">
            <div className="flex min-w-0 items-center gap-3">
                <span className="flex size-9 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                    {icon}
                </span>
                <span className="truncate text-sm text-muted-foreground">
                    {label}
                </span>
            </div>
            <span className="text-xl font-semibold">{value}</span>
        </div>
    );
}

function HealthRow({ done, label }: { done: boolean; label: string }) {
    return (
        <div className="flex items-center justify-between gap-3 rounded-md border px-3 py-2 text-sm">
            <span className="min-w-0 truncate">{label}</span>
            <CheckCircle2
                className={cn(
                    'size-4 shrink-0',
                    done ? 'text-emerald-600' : 'text-muted-foreground/50',
                )}
            />
        </div>
    );
}

function Panel({
    children,
    description,
    title,
}: {
    children: ReactNode;
    description?: string;
    title: string;
}) {
    return (
        <section className="rounded-lg border bg-background">
            <div className="space-y-1 border-b px-4 py-3">
                <h2 className="font-medium">{title}</h2>
                {description ? (
                    <p className="text-sm leading-5 text-muted-foreground">
                        {description}
                    </p>
                ) : null}
            </div>
            <div className="p-4">{children}</div>
        </section>
    );
}

function Field({
    children,
    error,
    label,
}: {
    children: ReactNode;
    error?: string | null;
    label: string;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            {children}
            {error ? <p className="text-xs text-destructive">{error}</p> : null}
        </div>
    );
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

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
];

ClassroomCurriculum.layout = {
    breadcrumbs,
};
