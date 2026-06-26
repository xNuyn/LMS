import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    AlertTriangle,
    CalendarClock,
    CheckCircle2,
    CheckSquare,
    ClipboardCheck,
    FileQuestion,
    Filter,
    History,
    Image as ImageIcon,
    Layers3,
    ListChecks,
    LockKeyhole,
    Paperclip,
    Pencil,
    Play,
    Plus,
    RotateCcw,
    Rocket,
    Search,
    Settings2,
    Timer,
    Trash2,
    Video,
    Volume2,
} from 'lucide-react';
import { Fragment, useMemo, useState } from 'react';
import { loadSeriesOptions } from '@/modules/lms/components/assessment/content-series-options';
import { loadTopicOptions } from '@/modules/lms/components/assessment/question-topic-options';
import {
    LmsConfirmDialog,
    LmsEmptyState,
    LmsStatusBadge,
} from '@/modules/lms/components/common';
import { AsyncOptionCombobox } from '@/shared/components/forms/async-option-combobox';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Checkbox } from '@/shared/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/shared/components/ui/dialog';
import { Input } from '@/shared/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import { quizReview as gradebookQuizReview } from '@/routes/lms/classrooms/gradebook';
import {
    edit as quizzesEdit,
    preview as quizzesPreview,
    publish as quizzesPublish,
    show as quizzesShow,
} from '@/routes/lms/quizzes';
import {
    bulkDestroy as quizQuestionsBulkDestroy,
    bulkStore as quizQuestionsBulkStore,
    reorder as quizQuestionsReorder,
} from '@/routes/lms/quizzes/questions';
import {
    reorder as quizSectionsReorder,
    store as quizSectionsStore,
    update as quizSectionsUpdate,
} from '@/routes/lms/quizzes/sections';
import type {
    LmsOption,
    QuizDetail,
    QuizPageCan,
    QuizQuestionPicker,
    QuizQuestionPickerFilters,
    QuizQuestionPickerRow,
} from '@/modules/lms/types';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    quiz: QuizDetail;
    questionPicker: QuizQuestionPicker;
    can: QuizPageCan;
};

type QuizItemGroup = {
    key: string;
    section: QuizDetail['sections'][number] | null;
    items: QuizDetail['items'];
};

export default function QuizShow({ can, questionPicker, quiz }: Props) {
    const { t } = useTranslation();
    const [publishOpen, setPublishOpen] = useState(false);
    const [publishErrors, setPublishErrors] = useState<string[]>([]);

    function publishQuiz() {
        setPublishErrors([]);

        router.post(
            quizzesPublish(quiz.id).url,
            { confirm_publish: true },
            {
                preserveScroll: true,
                onError: (errors) =>
                    setPublishErrors(errorMessagesFrom(errors)),
                onSuccess: () => setPublishErrors([]),
                onFinish: () => setPublishOpen(false),
            },
        );
    }

    return (
        <>
            <Head title={quiz.title} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <Header
                    quiz={quiz}
                    can={can}
                    badge={t('badge')}
                    description={quiz.description ?? t('fallback_description')}
                    onPublish={() => setPublishOpen(true)}
                />
                <ValidationErrorAlert messages={publishErrors} />
                <QuizBody
                    can={can}
                    questionPicker={questionPicker}
                    quiz={quiz}
                />
            </div>

            <LmsConfirmDialog
                open={publishOpen}
                title={t('dialogs.publish_title', {
                    version: quiz.publishState.nextVersionNo,
                })}
                description={t('dialogs.publish_description', {
                    version: quiz.publishState.nextVersionNo,
                })}
                confirmLabel={publishActionLabel(t, quiz)}
                onConfirm={publishQuiz}
                onOpenChange={setPublishOpen}
            />
        </>
    );
}

function ValidationErrorAlert({ messages }: { messages: string[] }) {
    const { t } = useTranslation();

    if (messages.length === 0) {
        return null;
    }

    return (
        <Alert variant="destructive">
            <AlertTriangle className="size-4" />
            <AlertTitle>{t('publish.validation_error_title')}</AlertTitle>
            <AlertDescription>
                <ul className="list-disc space-y-1 pl-4">
                    {messages.map((message, index) => (
                        <li key={`${index}-${message}`}>{message}</li>
                    ))}
                </ul>
            </AlertDescription>
        </Alert>
    );
}

function errorMessagesFrom(
    errors: Record<string, string | string[]>,
): string[] {
    return Object.values(errors).flatMap((message) =>
        Array.isArray(message) ? message : [message],
    );
}

function Header({
    badge,
    can,
    description,
    onPublish,
    quiz,
}: {
    badge: string;
    can: QuizPageCan;
    description: string;
    onPublish: () => void;
    quiz: QuizDetail;
}) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
            <div className="max-w-3xl space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                    <Badge variant="outline" className="rounded-md">
                        {badge}
                    </Badge>
                    <LmsStatusBadge status={quiz.status} />
                </div>
                <h1 className="text-2xl font-semibold tracking-normal">
                    {quiz.title}
                </h1>
                <p className="text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
                <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    <Badge variant="secondary" className="rounded-md">
                        {translateValue(t, 'quiz_types', quiz.quizType)}
                    </Badge>
                    <Badge variant="secondary" className="rounded-md">
                        {translateValue(
                            t,
                            'visibility_options',
                            quiz.visibility,
                        )}
                    </Badge>
                    {quiz.series.length > 0 ? (
                        quiz.series.map((series) => (
                            <Badge
                                key={series.value}
                                variant="outline"
                                className="rounded-md"
                            >
                                {series.label}
                            </Badge>
                        ))
                    ) : (
                        <Badge variant="outline" className="rounded-md">
                            {t('values.no_series')}
                        </Badge>
                    )}
                    <span className="inline-flex items-center gap-1">
                        <CalendarClock className="size-3.5" />
                        {dates.dateTime(quiz.updatedAt, t('values.empty'))}
                    </span>
                </div>
            </div>
            <div className="flex flex-wrap gap-2">
                <Button asChild variant="outline">
                    <Link href={quizzesPreview(quiz.id)}>
                        <Play className="size-4" />
                        {t('actions.preview')}
                    </Link>
                </Button>
                {can.updateThisQuiz ? (
                    <Button asChild variant="outline">
                        <Link href={quizzesEdit(quiz.id)}>
                            <Pencil className="size-4" />
                            {t('actions.edit')}
                        </Link>
                    </Button>
                ) : null}
                {can.publishThisQuiz ? (
                    <Button
                        type="button"
                        disabled={!quiz.publishState.canPublishNow}
                        onClick={onPublish}
                    >
                        <Rocket className="size-4" />
                        {publishActionLabel(t, quiz)}
                    </Button>
                ) : null}
            </div>
        </div>
    );
}

function QuizBody({
    can,
    questionPicker,
    quiz,
}: {
    can: QuizPageCan;
    questionPicker: QuizQuestionPicker;
    quiz: QuizDetail;
}) {
    const { t } = useTranslation();
    const canEditBuilder = Boolean(
        can.updateThisQuiz && quiz.builderState.canEdit,
    );
    const [sectionDialogOpen, setSectionDialogOpen] = useState(false);
    const [editingSection, setEditingSection] = useState<
        QuizDetail['sections'][number] | null
    >(null);
    const [questionPickerOpen, setQuestionPickerOpen] = useState(false);
    const [selectedItemIds, setSelectedItemIds] = useState<string[]>([]);
    const [deleteItemIds, setDeleteItemIds] = useState<string[]>([]);
    const [deleteProcessing, setDeleteProcessing] = useState(false);
    const orderedSections = useMemo(
        () => sortQuizSections(quiz.sections),
        [quiz.sections],
    );
    const sectionOptions = orderedSections.map((section) => ({
        value: section.id,
        label: section.title,
    }));
    const orderedItems = useMemo(
        () => sortQuizItems(quiz.items, quiz.sections),
        [quiz.items, quiz.sections],
    );
    const itemGroups = useMemo(
        () => groupQuizItems(orderedItems, quiz.sections),
        [orderedItems, quiz.sections],
    );
    const visibleItemIds = useMemo(
        () => orderedItems.map((item) => item.id),
        [orderedItems],
    );
    const selectedVisibleIds = selectedItemIds.filter((itemId) =>
        visibleItemIds.includes(itemId),
    );
    const selectedItemSet = useMemo(
        () => new Set(selectedVisibleIds),
        [selectedVisibleIds],
    );
    const allItemsSelected =
        visibleItemIds.length > 0 &&
        selectedVisibleIds.length === visibleItemIds.length;
    const tableColumnCount = canEditBuilder ? 11 : 9;

    function submitReorder(items: QuizDetail['items']) {
        const sortedItems = sortQuizItems(items, quiz.sections);

        router.patch(
            quizQuestionsReorder(quiz.id).url,
            { items: reorderPayload(sortedItems) },
            { preserveScroll: true },
        );
    }

    function submitSectionReorder(sections: QuizDetail['sections']) {
        router.patch(
            quizSectionsReorder(quiz.id).url,
            {
                sections: sections.map((section, index) => ({
                    id: section.id,
                    display_order: index + 1,
                })),
            },
            { preserveScroll: true },
        );
    }

    function moveSection(sectionId: string, direction: 'up' | 'down') {
        const currentIndex = orderedSections.findIndex(
            (section) => section.id === sectionId,
        );
        const targetIndex =
            direction === 'up' ? currentIndex - 1 : currentIndex + 1;

        if (
            currentIndex < 0 ||
            targetIndex < 0 ||
            targetIndex >= orderedSections.length
        ) {
            return;
        }

        const nextSections = [...orderedSections];
        [nextSections[currentIndex], nextSections[targetIndex]] = [
            nextSections[targetIndex],
            nextSections[currentIndex],
        ];

        submitSectionReorder(nextSections);
    }

    function moveItem(itemId: string, direction: 'up' | 'down') {
        const item = orderedItems.find((current) => current.id === itemId);

        if (!item) {
            return;
        }

        const sectionItems = orderedItems.filter(
            (current) => current.sectionId === item.sectionId,
        );
        const currentIndex = sectionItems.findIndex(
            (current) => current.id === itemId,
        );
        const targetIndex =
            direction === 'up' ? currentIndex - 1 : currentIndex + 1;

        if (targetIndex < 0 || targetIndex >= sectionItems.length) {
            return;
        }

        const nextSectionItems = [...sectionItems];
        [nextSectionItems[currentIndex], nextSectionItems[targetIndex]] = [
            nextSectionItems[targetIndex],
            nextSectionItems[currentIndex],
        ];

        const remapped = new Map(
            nextSectionItems.map((nextItem, index) => [
                nextItem.id,
                { ...nextItem, displayOrder: index + 1 },
            ]),
        );

        submitReorder(
            orderedItems.map((current) => remapped.get(current.id) ?? current),
        );
    }

    function moveItemToSection(itemId: string, sectionId: string) {
        const targetSectionId = sectionId === 'none' ? null : sectionId;

        submitReorder(
            orderedItems.map((item) =>
                item.id === itemId
                    ? {
                          ...item,
                          sectionId: targetSectionId,
                          displayOrder:
                              orderedItems.filter(
                                  (current) =>
                                      current.sectionId === targetSectionId,
                              ).length + 1,
                      }
                    : item,
            ),
        );
    }

    function toggleItemSelection(itemId: string, checked: boolean) {
        setSelectedItemIds((current) =>
            checked
                ? Array.from(new Set([...current, itemId]))
                : current.filter((currentId) => currentId !== itemId),
        );
    }

    function toggleAllItems(checked: boolean) {
        setSelectedItemIds((current) =>
            checked
                ? Array.from(new Set([...current, ...visibleItemIds]))
                : current.filter((itemId) => !visibleItemIds.includes(itemId)),
        );
    }

    function openDeleteItems(itemIds: string[]) {
        if (itemIds.length === 0) {
            return;
        }

        setDeleteItemIds(itemIds);
    }

    function deleteItems() {
        if (deleteItemIds.length === 0) {
            return;
        }

        const itemIds = deleteItemIds;

        router.delete(quizQuestionsBulkDestroy(quiz.id).url, {
            data: { item_ids: itemIds },
            preserveScroll: true,
            onStart: () => setDeleteProcessing(true),
            onFinish: () => setDeleteProcessing(false),
            onSuccess: () => {
                setSelectedItemIds((current) =>
                    current.filter((itemId) => !itemIds.includes(itemId)),
                );
                setDeleteItemIds([]);
            },
        });
    }

    function openCreateSectionDialog() {
        setEditingSection(null);
        setSectionDialogOpen(true);
    }

    function openEditSectionDialog(section: QuizDetail['sections'][number]) {
        setEditingSection(section);
        setSectionDialogOpen(true);
    }

    function updateSectionDialogOpen(open: boolean) {
        setSectionDialogOpen(open);

        if (!open) {
            setEditingSection(null);
        }
    }

    return (
        <>
            <div className="grid gap-4 xl:grid-cols-2">
                <BuilderStatePanel can={can} quiz={quiz} />
                <PublishStatePanel quiz={quiz} />
            </div>
            <div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                <Metric
                    label={t('metrics.sections')}
                    value={quiz.sectionsCount}
                    icon={<Layers3 className="size-4" />}
                />
                <Metric
                    label={t('metrics.items')}
                    value={quiz.itemsCount}
                    icon={<ListChecks className="size-4" />}
                />
                <Metric
                    label={t('metrics.versions')}
                    value={quiz.versionsCount}
                    icon={<Rocket className="size-4" />}
                />
                <Metric
                    label={t('metrics.attempts')}
                    value={quiz.attemptState.summary.total}
                    icon={<ClipboardCheck className="size-4" />}
                />
            </div>
            <AttemptMonitoringPanel quiz={quiz} />
            <div className="space-y-5">
                <Panel title={t('panels.sections')}>
                    {canEditBuilder ? (
                        <div className="mb-3 flex justify-end">
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={openCreateSectionDialog}
                            >
                                <Plus className="size-4" />
                                {t('actions.add_section')}
                            </Button>
                        </div>
                    ) : null}
                    {quiz.sections.length === 0 ? (
                        <LmsEmptyState
                            size="compact"
                            title={t('empty.sections')}
                        />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('labels.order')}</TableHead>
                                    <TableHead>
                                        {t('labels.section_title')}
                                    </TableHead>
                                    {canEditBuilder ? (
                                        <TableHead className="text-right">
                                            {t('labels.actions')}
                                        </TableHead>
                                    ) : null}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {orderedSections.map((section, index) => {
                                    const isFirst = index === 0;
                                    const isLast =
                                        index === orderedSections.length - 1;

                                    return (
                                        <TableRow key={section.id}>
                                            <TableCell>
                                                {section.displayOrder}
                                            </TableCell>
                                            <TableCell>
                                                {section.title}
                                            </TableCell>
                                            {canEditBuilder ? (
                                                <TableCell>
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="icon-sm"
                                                            title={t(
                                                                'actions.edit',
                                                            )}
                                                            onClick={() =>
                                                                openEditSectionDialog(
                                                                    section,
                                                                )
                                                            }
                                                        >
                                                            <Pencil className="size-4" />
                                                            <span className="sr-only">
                                                                {t(
                                                                    'actions.edit',
                                                                )}
                                                            </span>
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="icon-sm"
                                                            disabled={isFirst}
                                                            title={t(
                                                                'actions.move_up',
                                                            )}
                                                            onClick={() =>
                                                                moveSection(
                                                                    section.id,
                                                                    'up',
                                                                )
                                                            }
                                                        >
                                                            <ArrowUp className="size-4" />
                                                            <span className="sr-only">
                                                                {t(
                                                                    'actions.move_up',
                                                                )}
                                                            </span>
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="icon-sm"
                                                            disabled={isLast}
                                                            title={t(
                                                                'actions.move_down',
                                                            )}
                                                            onClick={() =>
                                                                moveSection(
                                                                    section.id,
                                                                    'down',
                                                                )
                                                            }
                                                        >
                                                            <ArrowDown className="size-4" />
                                                            <span className="sr-only">
                                                                {t(
                                                                    'actions.move_down',
                                                                )}
                                                            </span>
                                                        </Button>
                                                    </div>
                                                </TableCell>
                                            ) : null}
                                        </TableRow>
                                    );
                                })}
                            </TableBody>
                        </Table>
                    )}
                </Panel>
                <Panel title={t('panels.items')}>
                    {canEditBuilder ? (
                        <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div className="text-xs text-muted-foreground">
                                {quiz.sections.length === 0
                                    ? t('picker.auto_section_hint')
                                    : t('picker.target_hint')}
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                {selectedVisibleIds.length > 0 ? (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="destructive"
                                        onClick={() =>
                                            openDeleteItems(selectedVisibleIds)
                                        }
                                    >
                                        <Trash2 className="size-4" />
                                        {t('actions.delete_selected', {
                                            count: selectedVisibleIds.length,
                                        })}
                                    </Button>
                                ) : null}
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() => setQuestionPickerOpen(true)}
                                >
                                    <CheckSquare className="size-4" />
                                    {t('actions.add_questions')}
                                </Button>
                            </div>
                        </div>
                    ) : null}
                    {orderedItems.length === 0 ? (
                        <LmsEmptyState
                            size="compact"
                            title={t('empty.items')}
                        />
                    ) : (
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        {canEditBuilder ? (
                                            <TableHead className="w-10">
                                                <Checkbox
                                                    checked={allItemsSelected}
                                                    aria-label={t(
                                                        'labels.select',
                                                    )}
                                                    onCheckedChange={(value) =>
                                                        toggleAllItems(
                                                            value === true,
                                                        )
                                                    }
                                                />
                                            </TableHead>
                                        ) : null}
                                        <TableHead>
                                            {t('labels.order')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.section')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.type')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.media')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.question')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.grading')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.points')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.status')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.required')}
                                        </TableHead>
                                        {canEditBuilder ? (
                                            <TableHead className="text-right">
                                                {t('labels.actions')}
                                            </TableHead>
                                        ) : null}
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {itemGroups.map((group) => (
                                        <Fragment key={group.key}>
                                            <TableRow className="border-y bg-muted/60 hover:bg-muted/60">
                                                <TableCell
                                                    colSpan={tableColumnCount}
                                                    className="py-2"
                                                >
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <Badge
                                                            variant="secondary"
                                                            className="rounded-md"
                                                        >
                                                            {group.section
                                                                ? group.section
                                                                      .title
                                                                : t(
                                                                      'values.no_section',
                                                                  )}
                                                        </Badge>
                                                        <span className="text-xs text-muted-foreground">
                                                            {t(
                                                                'values.items_count',
                                                                {
                                                                    count: group
                                                                        .items
                                                                        .length,
                                                                },
                                                            )}
                                                        </span>
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                            {group.items.map(
                                                (item, sectionIndex) => {
                                                    const isFirstInSection =
                                                        sectionIndex === 0;
                                                    const isLastInSection =
                                                        sectionIndex ===
                                                        group.items.length - 1;

                                                    return (
                                                        <TableRow key={item.id}>
                                                            {canEditBuilder ? (
                                                                <TableCell>
                                                                    <Checkbox
                                                                        checked={selectedItemSet.has(
                                                                            item.id,
                                                                        )}
                                                                        aria-label={t(
                                                                            'labels.select',
                                                                        )}
                                                                        onCheckedChange={(
                                                                            value,
                                                                        ) =>
                                                                            toggleItemSelection(
                                                                                item.id,
                                                                                value ===
                                                                                    true,
                                                                            )
                                                                        }
                                                                    />
                                                                </TableCell>
                                                            ) : null}
                                                            <TableCell>
                                                                <Badge
                                                                    variant="outline"
                                                                    className="rounded-md"
                                                                >
                                                                    {questionOrderLabel(
                                                                        group.section,
                                                                        item,
                                                                        sectionIndex,
                                                                    )}
                                                                </Badge>
                                                            </TableCell>
                                                            <TableCell className="min-w-44">
                                                                {canEditBuilder &&
                                                                sectionOptions.length >
                                                                    0 ? (
                                                                    <Select
                                                                        value={
                                                                            item.sectionId ??
                                                                            'none'
                                                                        }
                                                                        onValueChange={(
                                                                            sectionId,
                                                                        ) =>
                                                                            moveItemToSection(
                                                                                item.id,
                                                                                sectionId ??
                                                                                    'none',
                                                                            )
                                                                        }
                                                                    >
                                                                        <SelectTrigger className="h-8 w-44">
                                                                            <SelectValue />
                                                                        </SelectTrigger>
                                                                        <SelectContent>
                                                                            {sectionOptions.map(
                                                                                (
                                                                                    section,
                                                                                ) => (
                                                                                    <SelectItem
                                                                                        key={
                                                                                            section.value
                                                                                        }
                                                                                        value={
                                                                                            section.value
                                                                                        }
                                                                                    >
                                                                                        {
                                                                                            section.label
                                                                                        }
                                                                                    </SelectItem>
                                                                                ),
                                                                            )}
                                                                        </SelectContent>
                                                                    </Select>
                                                                ) : (
                                                                    sectionLabel(
                                                                        item.sectionId,
                                                                        quiz.sections,
                                                                        t(
                                                                            'values.empty',
                                                                        ),
                                                                    )
                                                                )}
                                                            </TableCell>
                                                            <TableCell>
                                                                {translateValue(
                                                                    t,
                                                                    'item_types',
                                                                    item.itemType,
                                                                )}
                                                            </TableCell>
                                                            <TableCell className="min-w-44">
                                                                <MediaSummaryCell
                                                                    summary={
                                                                        item.mediaSummary
                                                                    }
                                                                />
                                                            </TableCell>
                                                            <TableCell className="min-w-72">
                                                                <div className="max-w-2xl">
                                                                    <div className="font-medium">
                                                                        {item.questionPrompt ??
                                                                            item.questionId ??
                                                                            t(
                                                                                'values.empty',
                                                                            )}
                                                                    </div>
                                                                    <div className="text-xs text-muted-foreground">
                                                                        {item.questionType
                                                                            ? translateValue(
                                                                                  t,
                                                                                  'question_types',
                                                                                  item.questionType,
                                                                              )
                                                                            : t(
                                                                                  'values.empty',
                                                                              )}
                                                                    </div>
                                                                </div>
                                                            </TableCell>
                                                            <TableCell>
                                                                {item.gradingMethod
                                                                    ? translateValue(
                                                                          t,
                                                                          'grading_mode_options',
                                                                          item.gradingMethod,
                                                                      )
                                                                    : t(
                                                                          'values.empty',
                                                                      )}
                                                            </TableCell>
                                                            <TableCell>
                                                                {item.points ??
                                                                    t(
                                                                        'values.empty',
                                                                    )}
                                                            </TableCell>
                                                            <TableCell>
                                                                {item.questionStatus ? (
                                                                    <LmsStatusBadge
                                                                        status={
                                                                            item.questionStatus
                                                                        }
                                                                    />
                                                                ) : (
                                                                    t(
                                                                        'values.empty',
                                                                    )
                                                                )}
                                                            </TableCell>
                                                            <TableCell>
                                                                <Badge
                                                                    variant={
                                                                        item.isRequired
                                                                            ? 'secondary'
                                                                            : 'outline'
                                                                    }
                                                                    className="rounded-md"
                                                                >
                                                                    {item.isRequired
                                                                        ? t(
                                                                              'values.yes',
                                                                          )
                                                                        : t(
                                                                              'values.no',
                                                                          )}
                                                                </Badge>
                                                            </TableCell>
                                                            {canEditBuilder ? (
                                                                <TableCell>
                                                                    <div className="flex justify-end gap-1">
                                                                        <Button
                                                                            type="button"
                                                                            variant="outline"
                                                                            size="icon-sm"
                                                                            disabled={
                                                                                isFirstInSection
                                                                            }
                                                                            title={t(
                                                                                'actions.move_up',
                                                                            )}
                                                                            onClick={() =>
                                                                                moveItem(
                                                                                    item.id,
                                                                                    'up',
                                                                                )
                                                                            }
                                                                        >
                                                                            <ArrowUp className="size-4" />
                                                                            <span className="sr-only">
                                                                                {t(
                                                                                    'actions.move_up',
                                                                                )}
                                                                            </span>
                                                                        </Button>
                                                                        <Button
                                                                            type="button"
                                                                            variant="outline"
                                                                            size="icon-sm"
                                                                            disabled={
                                                                                isLastInSection
                                                                            }
                                                                            title={t(
                                                                                'actions.move_down',
                                                                            )}
                                                                            onClick={() =>
                                                                                moveItem(
                                                                                    item.id,
                                                                                    'down',
                                                                                )
                                                                            }
                                                                        >
                                                                            <ArrowDown className="size-4" />
                                                                            <span className="sr-only">
                                                                                {t(
                                                                                    'actions.move_down',
                                                                                )}
                                                                            </span>
                                                                        </Button>
                                                                        <Button
                                                                            type="button"
                                                                            variant="destructive"
                                                                            size="icon-sm"
                                                                            title={t(
                                                                                'actions.delete_item',
                                                                            )}
                                                                            onClick={() =>
                                                                                openDeleteItems(
                                                                                    [
                                                                                        item.id,
                                                                                    ],
                                                                                )
                                                                            }
                                                                        >
                                                                            <Trash2 className="size-4" />
                                                                            <span className="sr-only">
                                                                                {t(
                                                                                    'actions.delete_item',
                                                                                )}
                                                                            </span>
                                                                        </Button>
                                                                    </div>
                                                                </TableCell>
                                                            ) : null}
                                                        </TableRow>
                                                    );
                                                },
                                            )}
                                        </Fragment>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </Panel>
                <AddSectionDialog
                    key={editingSection?.id ?? 'create'}
                    open={sectionDialogOpen}
                    section={editingSection}
                    quiz={quiz}
                    onOpenChange={updateSectionDialogOpen}
                />
                <QuestionPickerDialog
                    open={questionPickerOpen}
                    picker={questionPicker}
                    quiz={quiz}
                    onOpenChange={setQuestionPickerOpen}
                />
                <LmsConfirmDialog
                    open={deleteItemIds.length > 0}
                    title={t('dialogs.delete_items_title')}
                    description={t('dialogs.delete_items_description', {
                        count: deleteItemIds.length,
                    })}
                    confirmLabel={t('dialogs.delete_items_confirm')}
                    destructive
                    processing={deleteProcessing}
                    onConfirm={deleteItems}
                    onOpenChange={(open) => {
                        if (!open) {
                            setDeleteItemIds([]);
                        }
                    }}
                />
                <div className="grid gap-5 xl:grid-cols-2">
                    <SettingsPanel quiz={quiz} />
                    <VersionHistoryPanel quiz={quiz} />
                </div>
            </div>
        </>
    );
}

function MediaSummaryCell({
    summary,
}: {
    summary: QuizDetail['items'][number]['mediaSummary'];
}) {
    const { t } = useTranslation();

    if (summary.total === 0) {
        return (
            <span className="text-sm text-muted-foreground">
                {t('media.none')}
            </span>
        );
    }

    const titles = summary.items
        .map((item) => item.title)
        .filter((title): title is string => Boolean(title))
        .slice(0, 2);

    return (
        <div className="space-y-1.5">
            <div className="flex flex-wrap gap-1">
                {summary.types.map((entry) => (
                    <Badge
                        key={entry.type}
                        variant="secondary"
                        className="rounded-md"
                        title={t(`media.types.${entry.type}`)}
                    >
                        {mediaTypeIcon(entry.type)}
                        <span>{t(`media.types.${entry.type}`)}</span>
                        <span className="font-semibold">x{entry.count}</span>
                    </Badge>
                ))}
            </div>
            {titles.length > 0 ? (
                <div className="max-w-56 space-y-0.5">
                    {titles.map((title) => (
                        <div
                            key={title}
                            className="truncate text-xs text-muted-foreground"
                            title={title}
                        >
                            {title}
                        </div>
                    ))}
                    {summary.items.length > titles.length ? (
                        <div className="text-xs text-muted-foreground">
                            {t('media.more', {
                                count: summary.items.length - titles.length,
                            })}
                        </div>
                    ) : null}
                </div>
            ) : null}
        </div>
    );
}

function mediaTypeIcon(type: string) {
    const className = 'size-3.5';

    if (type === 'audio') {
        return <Volume2 className={className} />;
    }

    if (type === 'image') {
        return <ImageIcon className={className} />;
    }

    if (type === 'video') {
        return <Video className={className} />;
    }

    return <Paperclip className={className} />;
}

function sortQuizItems(
    items: QuizDetail['items'],
    sections: QuizDetail['sections'],
) {
    const sectionOrder = new Map(
        sections.map((section) => [section.id, section.displayOrder]),
    );

    return [...items].sort((left, right) => {
        const leftSectionOrder =
            left.sectionId === null
                ? Number.MAX_SAFE_INTEGER
                : (sectionOrder.get(left.sectionId) ?? Number.MAX_SAFE_INTEGER);
        const rightSectionOrder =
            right.sectionId === null
                ? Number.MAX_SAFE_INTEGER
                : (sectionOrder.get(right.sectionId) ??
                  Number.MAX_SAFE_INTEGER);

        if (leftSectionOrder !== rightSectionOrder) {
            return leftSectionOrder - rightSectionOrder;
        }

        if (left.displayOrder !== right.displayOrder) {
            return left.displayOrder - right.displayOrder;
        }

        return left.id.localeCompare(right.id);
    });
}

function sortQuizSections(sections: QuizDetail['sections']) {
    return [...sections].sort((left, right) => {
        if (left.displayOrder !== right.displayOrder) {
            return left.displayOrder - right.displayOrder;
        }

        return left.id.localeCompare(right.id);
    });
}

function groupQuizItems(
    items: QuizDetail['items'],
    sections: QuizDetail['sections'],
): QuizItemGroup[] {
    const sectionsById = new Map(
        sections.map((section) => [section.id, section]),
    );
    const groups = new Map<string, QuizItemGroup>();

    for (const item of items) {
        const section = item.sectionId
            ? (sectionsById.get(item.sectionId) ?? null)
            : null;
        const key = section?.id ?? 'unsectioned';

        if (!groups.has(key)) {
            groups.set(key, {
                key,
                section,
                items: [],
            });
        }

        groups.get(key)?.items.push(item);
    }

    return Array.from(groups.values());
}

function questionOrderLabel(
    section: QuizDetail['sections'][number] | null,
    item: QuizDetail['items'][number],
    sectionIndex: number,
) {
    if (section === null) {
        return item.displayOrder;
    }

    return `${section.displayOrder}.${sectionIndex + 1}`;
}

function reorderPayload(items: QuizDetail['items']) {
    const counters = new Map<string, number>();

    return items.map((item) => {
        const key = item.sectionId ?? 'none';
        const nextOrder = (counters.get(key) ?? 0) + 1;

        counters.set(key, nextOrder);

        return {
            id: item.id,
            section_id: item.sectionId,
            display_order: nextOrder,
        };
    });
}

function sectionLabel(
    sectionId: string | null,
    sections: QuizDetail['sections'],
    fallback: string,
) {
    if (sectionId === null) {
        return fallback;
    }

    return (
        sections.find((section) => section.id === sectionId)?.title ?? fallback
    );
}

const PICKER_PAGE_SIZE_OPTIONS = [10, 20, 30, 40, 50, 100] as const;

function AddSectionDialog({
    onOpenChange,
    open,
    section,
    quiz,
}: {
    onOpenChange: (open: boolean) => void;
    open: boolean;
    section: QuizDetail['sections'][number] | null;
    quiz: QuizDetail;
}) {
    const { t } = useTranslation();
    const [title, setTitle] = useState(section?.title ?? '');
    const [processing, setProcessing] = useState(false);
    const isEdit = section !== null;

    function closeDialog() {
        setTitle('');
        onOpenChange(false);
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (title.trim() === '') {
            return;
        }

        const payload = { title: title.trim() };
        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: closeDialog,
        };

        if (section) {
            router.patch(
                quizSectionsUpdate({
                    quiz: quiz.id,
                    section: section.id,
                }).url,
                payload,
                options,
            );

            return;
        }

        router.post(quizSectionsStore(quiz.id).url, payload, options);
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {isEdit
                            ? t('section_dialog.edit_title')
                            : t('section_dialog.title')}
                    </DialogTitle>
                    <DialogDescription>
                        {isEdit
                            ? t('section_dialog.edit_description')
                            : t('section_dialog.description')}
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={submit} className="space-y-4">
                    <div className="space-y-2">
                        <label
                            htmlFor="quiz-section-title"
                            className="text-sm font-medium"
                        >
                            {t('labels.section_title')}
                        </label>
                        <Input
                            id="quiz-section-title"
                            value={title}
                            onChange={(event) => setTitle(event.target.value)}
                            autoFocus
                        />
                    </div>
                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={closeDialog}
                        >
                            {t('actions.cancel')}
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing || title.trim() === ''}
                        >
                            {isEdit ? (
                                <Pencil className="size-4" />
                            ) : (
                                <Plus className="size-4" />
                            )}
                            {isEdit
                                ? t('actions.update_section')
                                : t('actions.add_section')}
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function QuestionPickerDialog({
    onOpenChange,
    open,
    picker,
    quiz,
}: {
    onOpenChange: (open: boolean) => void;
    open: boolean;
    picker: QuizQuestionPicker;
    quiz: QuizDetail;
}) {
    const { t } = useTranslation();
    const dates = useDateFormatter();
    const [draftFilters, setDraftFilters] = useState(picker.filters);
    const [processing, setProcessing] = useState(false);
    const [selectedIds, setSelectedIds] = useState<string[]>([]);
    const [targetSectionId, setTargetSectionId] = useState(
        quiz.sections[0]?.id ?? '',
    );
    const primarySeries = quiz.series[0] ?? null;
    const isDifferentSeriesFilter =
        primarySeries !== null && draftFilters.seriesId !== primarySeries.value;
    const effectiveTargetSectionId =
        quiz.sections.find((section) => section.id === targetSectionId)?.id ??
        quiz.sections[0]?.id ??
        '';
    const questionTypeOptions = picker.options.questionTypes.map((type) => ({
        ...type,
        label: t(`question_types.${type.value}`, { fallback: type.label }),
    }));
    const questionTypeLabels = Object.fromEntries(
        questionTypeOptions.map((type) => [type.value, type.label]),
    );
    const selectableIds = picker.questions.data
        .filter((question) => !question.alreadyInQuiz)
        .map((question) => question.id);
    const selectedOnPage = selectableIds.filter((id) =>
        selectedIds.includes(id),
    );
    const allPageSelected =
        selectableIds.length > 0 &&
        selectedOnPage.length === selectableIds.length;
    const resultLabel =
        picker.questions.meta.total > 0
            ? t('picker.result_count', {
                  from: picker.questions.meta.from ?? 0,
                  to: picker.questions.meta.to ?? 0,
                  total: picker.questions.meta.total,
              })
            : t('picker.no_results');

    const selectedSet = useMemo(() => new Set(selectedIds), [selectedIds]);

    function reloadPicker(nextFilters: QuizQuestionPickerFilters) {
        setDraftFilters(nextFilters);
        router.get(
            quizzesShow.url(quiz.id, { query: toPickerQuery(nextFilters) }),
            {},
            {
                only: ['questionPicker'],
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    }

    function submitFilters(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        reloadPicker({ ...draftFilters, page: 1 });
    }

    function resetFilters() {
        const nextFilters: QuizQuestionPickerFilters = {
            q: '',
            questionType: 'all',
            subjectId: 'all',
            levelId: 'all',
            topicId: 'all',
            seriesId: 'all',
            page: 1,
            perPage: 10,
        };

        setDraftFilters(nextFilters);
        reloadPicker(nextFilters);
    }

    function toggleQuestion(question: QuizQuestionPickerRow) {
        if (question.alreadyInQuiz) {
            return;
        }

        setSelectedIds((current) =>
            current.includes(question.id)
                ? current.filter((id) => id !== question.id)
                : [...current, question.id],
        );
    }

    function togglePageSelection() {
        if (allPageSelected) {
            setSelectedIds((current) =>
                current.filter((id) => !selectableIds.includes(id)),
            );

            return;
        }

        setSelectedIds((current) =>
            Array.from(new Set([...current, ...selectableIds])),
        );
    }

    function submitSelection() {
        if (selectedIds.length === 0) {
            return;
        }

        router.post(
            quizQuestionsBulkStore(quiz.id).url,
            {
                section_id: effectiveTargetSectionId || null,
                question_ids: selectedIds,
                is_required: true,
                skip_existing: true,
            },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => {
                    setSelectedIds([]);
                    onOpenChange(false);
                },
            },
        );
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex h-[calc(100dvh-2rem)] w-[calc(100vw-2rem)] max-w-[calc(100vw-2rem)] flex-col gap-4 overflow-hidden p-4 sm:w-[calc(100vw-3rem)] sm:max-w-[calc(100vw-3rem)] lg:p-5 xl:max-w-7xl">
                <DialogHeader className="shrink-0 pr-10">
                    <DialogTitle>{t('picker.title')}</DialogTitle>
                    <DialogDescription>
                        {t('picker.description')}
                    </DialogDescription>
                </DialogHeader>

                <div className="flex min-h-0 flex-1 flex-col gap-3 overflow-hidden">
                    <form
                        onSubmit={submitFilters}
                        className="shrink-0 rounded-lg border bg-muted/20 p-3"
                    >
                        <div className="grid gap-2 lg:grid-cols-[minmax(0,1fr)_auto]">
                            <div className="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                                <div className="relative md:col-span-2 xl:col-span-1">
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
                                        placeholder={t('picker.search')}
                                        aria-label={t('picker.search')}
                                    />
                                </div>
                                <PickerFilterSelect
                                    value={draftFilters.questionType}
                                    options={[
                                        {
                                            value: 'all',
                                            label: t('picker.all_types'),
                                        },
                                        ...questionTypeOptions,
                                    ]}
                                    onChange={(questionType) =>
                                        setDraftFilters((current) => ({
                                            ...current,
                                            questionType,
                                        }))
                                    }
                                />
                                <PickerFilterSelect
                                    value={draftFilters.subjectId}
                                    options={[
                                        {
                                            value: 'all',
                                            label: t('picker.all_subjects'),
                                        },
                                        ...picker.options.subjects,
                                    ]}
                                    onChange={(subjectId) =>
                                        setDraftFilters((current) => ({
                                            ...current,
                                            subjectId,
                                        }))
                                    }
                                />
                                <PickerFilterSelect
                                    value={draftFilters.levelId}
                                    options={[
                                        {
                                            value: 'all',
                                            label: t('picker.all_levels'),
                                        },
                                        ...picker.options.levels,
                                    ]}
                                    onChange={(levelId) =>
                                        setDraftFilters((current) => ({
                                            ...current,
                                            levelId,
                                        }))
                                    }
                                />
                                <AsyncOptionCombobox
                                    value={
                                        draftFilters.topicId === 'all'
                                            ? ''
                                            : draftFilters.topicId
                                    }
                                    onValueChange={(topicId) =>
                                        setDraftFilters((current) => ({
                                            ...current,
                                            topicId:
                                                topicId === ''
                                                    ? 'all'
                                                    : topicId,
                                        }))
                                    }
                                    initialOptions={picker.options.topics}
                                    loadOptions={loadTopicOptions}
                                    placeholder={t('picker.all_topics')}
                                    searchPlaceholder={t('picker.search_topic')}
                                    emptyText={t('picker.no_topic_results')}
                                    loadingText={t('picker.loading_topic')}
                                    clearLabel={t('picker.all_topics')}
                                    allowClear
                                    className="h-9"
                                />
                                <AsyncOptionCombobox
                                    value={
                                        draftFilters.seriesId === 'all'
                                            ? ''
                                            : draftFilters.seriesId
                                    }
                                    onValueChange={(seriesId) =>
                                        setDraftFilters((current) => ({
                                            ...current,
                                            seriesId:
                                                seriesId === ''
                                                    ? 'all'
                                                    : seriesId,
                                        }))
                                    }
                                    initialOptions={picker.options.series}
                                    loadOptions={loadSeriesOptions}
                                    placeholder={t('picker.all_series')}
                                    searchPlaceholder={t(
                                        'picker.search_series',
                                    )}
                                    emptyText={t('picker.no_series_results')}
                                    loadingText={t('picker.loading_series')}
                                    clearLabel={t('picker.all_series')}
                                    allowClear
                                    className="h-9"
                                />
                            </div>
                            <div className="flex flex-wrap items-center gap-2 lg:justify-end">
                                <Button type="submit" size="sm">
                                    <Filter className="size-4" />
                                    {t('actions.filter')}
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
                            {resultLabel}
                        </div>
                    </form>

                    {isDifferentSeriesFilter ? (
                        <Alert className="shrink-0 border-amber-200 bg-amber-50 text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-100">
                            <AlertTriangle className="size-4" />
                            <AlertDescription className="flex flex-wrap items-center justify-between gap-2 text-amber-900 dark:text-amber-100">
                                <span>
                                    {t('picker.series_warning', {
                                        series: primarySeries.label,
                                    })}
                                </span>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        reloadPicker({
                                            ...draftFilters,
                                            seriesId: primarySeries.value,
                                            page: 1,
                                        })
                                    }
                                >
                                    {t('picker.use_quiz_series')}
                                </Button>
                            </AlertDescription>
                        </Alert>
                    ) : null}

                    {quiz.sections.length > 0 ? (
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="text-sm font-medium">
                                {t('picker.target_section')}
                            </span>
                            <Select
                                value={effectiveTargetSectionId}
                                onValueChange={(value) =>
                                    setTargetSectionId(value ?? '')
                                }
                            >
                                <SelectTrigger className="h-9 w-full sm:w-64">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {quiz.sections.map((section) => (
                                        <SelectItem
                                            key={section.id}
                                            value={section.id}
                                        >
                                            {section.title}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    ) : (
                        <Badge variant="secondary" className="w-fit rounded-md">
                            {t('picker.auto_section_badge')}
                        </Badge>
                    )}

                    <div className="min-h-0 flex-1 overflow-hidden rounded-lg border">
                        <div className="h-full overflow-auto">
                            <Table>
                                <TableHeader className="sticky top-0 z-10 bg-muted">
                                    <TableRow>
                                        <TableHead className="w-10">
                                            <Checkbox
                                                checked={allPageSelected}
                                                disabled={
                                                    selectableIds.length === 0
                                                }
                                                onCheckedChange={
                                                    togglePageSelection
                                                }
                                                aria-label={t(
                                                    'picker.select_page',
                                                )}
                                            />
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.question')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.question_type')}
                                        </TableHead>
                                        <TableHead>
                                            {t('picker.taxonomy')}
                                        </TableHead>
                                        <TableHead>
                                            {t('picker.series')}
                                        </TableHead>
                                        <TableHead>
                                            {t('labels.points')}
                                        </TableHead>
                                        <TableHead>
                                            {t('picker.updated')}
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {picker.questions.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell
                                                colSpan={7}
                                                className="h-28"
                                            >
                                                <LmsEmptyState
                                                    size="compact"
                                                    title={t(
                                                        'picker.no_results',
                                                    )}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        picker.questions.data.map(
                                            (question) => (
                                                <TableRow
                                                    key={question.id}
                                                    className={
                                                        question.alreadyInQuiz
                                                            ? 'opacity-60'
                                                            : undefined
                                                    }
                                                >
                                                    <TableCell>
                                                        <Checkbox
                                                            checked={selectedSet.has(
                                                                question.id,
                                                            )}
                                                            disabled={
                                                                question.alreadyInQuiz
                                                            }
                                                            onCheckedChange={() =>
                                                                toggleQuestion(
                                                                    question,
                                                                )
                                                            }
                                                            aria-label={t(
                                                                'picker.select_question',
                                                            )}
                                                        />
                                                    </TableCell>
                                                    <TableCell className="min-w-96">
                                                        <div className="space-y-1">
                                                            <div className="line-clamp-2 font-medium">
                                                                {
                                                                    question.promptMd
                                                                }
                                                            </div>
                                                            <div className="flex flex-wrap gap-1">
                                                                {question.alreadyInQuiz ? (
                                                                    <Badge
                                                                        variant="outline"
                                                                        className="rounded-md"
                                                                    >
                                                                        {t(
                                                                            'picker.already_in_quiz',
                                                                        )}
                                                                    </Badge>
                                                                ) : null}
                                                                <Badge
                                                                    variant="secondary"
                                                                    className="rounded-md"
                                                                >
                                                                    {t(
                                                                        'picker.versions',
                                                                        {
                                                                            count: question.versionsCount,
                                                                        },
                                                                    )}
                                                                </Badge>
                                                            </div>
                                                        </div>
                                                    </TableCell>
                                                    <TableCell>
                                                        {questionTypeLabels[
                                                            question
                                                                .questionType
                                                        ] ??
                                                            humanizeKey(
                                                                question.questionType,
                                                            )}
                                                    </TableCell>
                                                    <TableCell className="min-w-52 text-sm text-muted-foreground">
                                                        {[
                                                            question.subject,
                                                            question.level,
                                                            question.topic,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(' / ') ||
                                                            t('values.empty')}
                                                    </TableCell>
                                                    <TableCell className="min-w-44">
                                                        {question.seriesNames
                                                            .length > 0
                                                            ? question.seriesNames.join(
                                                                  ', ',
                                                              )
                                                            : t('values.empty')}
                                                    </TableCell>
                                                    <TableCell>
                                                        {question.points}
                                                    </TableCell>
                                                    <TableCell className="min-w-36 text-sm text-muted-foreground">
                                                        {dates.dateTime(
                                                            question.updatedAt,
                                                            t('values.empty'),
                                                        )}
                                                    </TableCell>
                                                </TableRow>
                                            ),
                                        )
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                    </div>

                    <PickerFooter
                        filters={picker.filters}
                        lastPage={picker.questions.meta.lastPage}
                        currentPage={picker.questions.meta.currentPage}
                        resultLabel={resultLabel}
                        total={picker.questions.meta.total}
                        onChange={reloadPicker}
                    />

                    <div className="shrink-0 border-t pt-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="text-sm text-muted-foreground">
                                {t('picker.selected_count', {
                                    count: selectedIds.length,
                                })}
                            </div>
                            <div className="flex gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => onOpenChange(false)}
                                >
                                    {t('actions.cancel')}
                                </Button>
                                <Button
                                    type="button"
                                    disabled={
                                        processing || selectedIds.length === 0
                                    }
                                    onClick={submitSelection}
                                >
                                    <CheckSquare className="size-4" />
                                    {t('actions.add_questions')}
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}

function PickerFilterSelect({
    onChange,
    options,
    value,
}: {
    onChange: (value: string) => void;
    options: LmsOption[];
    value: string;
}) {
    return (
        <Select value={value} onValueChange={(next) => onChange(next ?? 'all')}>
            <SelectTrigger className="h-9 w-full">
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

function PickerFooter({
    currentPage,
    filters,
    lastPage,
    onChange,
    resultLabel,
    total,
}: {
    currentPage: number;
    filters: QuizQuestionPickerFilters;
    lastPage: number;
    onChange: (filters: QuizQuestionPickerFilters) => void;
    resultLabel: string;
    total: number;
}) {
    const { t } = useTranslation();

    if (total === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 px-1">
            <div className="text-sm text-muted-foreground">{resultLabel}</div>
            <div className="flex flex-wrap items-center gap-3">
                <div className="flex items-center gap-2">
                    <span className="text-sm font-medium">
                        {t('pagination.rows_per_page')}
                    </span>
                    <Select
                        value={`${filters.perPage}`}
                        onValueChange={(value) => {
                            if (value !== null) {
                                onChange({
                                    ...filters,
                                    page: 1,
                                    perPage: Number(value),
                                });
                            }
                        }}
                    >
                        <SelectTrigger size="sm" className="w-20">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent side="top">
                            {PICKER_PAGE_SIZE_OPTIONS.map((pageSize) => (
                                <SelectItem
                                    key={pageSize}
                                    value={`${pageSize}`}
                                >
                                    {pageSize}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <div className="text-sm font-medium">
                    {t('pagination.page', {
                        current: currentPage,
                        last: lastPage,
                    })}
                </div>
                <div className="flex gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={currentPage <= 1}
                        onClick={() =>
                            onChange({ ...filters, page: currentPage - 1 })
                        }
                    >
                        {t('actions.previous')}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={currentPage >= lastPage}
                        onClick={() =>
                            onChange({ ...filters, page: currentPage + 1 })
                        }
                    >
                        {t('actions.next')}
                    </Button>
                </div>
            </div>
        </div>
    );
}

function toPickerQuery(filters: QuizQuestionPickerFilters) {
    return {
        picker_q: filters.q,
        picker_question_type: filters.questionType,
        picker_subject_id: filters.subjectId,
        picker_level_id: filters.levelId,
        picker_topic_id: filters.topicId,
        picker_series_id: filters.seriesId,
        picker_page: filters.page,
        picker_per_page: filters.perPage,
    };
}

function SettingsPanel({ quiz }: { quiz: QuizDetail }) {
    const { t } = useTranslation();
    const settings = quiz.settings ?? {};

    const values = [
        {
            icon: <Settings2 className="size-4" />,
            label: t('labels.grading'),
            value: translateValue(
                t,
                'grading_mode_options',
                settingString(settings, 'grading_mode'),
            ),
        },
        {
            icon: <ListChecks className="size-4" />,
            label: t('labels.selection'),
            value: translateValue(
                t,
                'selection_mode_options',
                settingString(settings, 'question_selection_mode'),
            ),
        },
        {
            icon: <Timer className="size-4" />,
            label: t('labels.time_limit'),
            value: settingString(settings, 'time_limit_minutes')
                ? t('values.minutes', {
                      count: settingString(settings, 'time_limit_minutes'),
                  })
                : t('values.empty'),
        },
        {
            icon: <CheckCircle2 className="size-4" />,
            label: t('labels.result_policy'),
            value: translateValue(
                t,
                'result_policy_options',
                settingString(settings, 'show_result_policy'),
            ),
        },
        {
            icon: <ClipboardCheck className="size-4" />,
            label: t('labels.attempt_limit'),
            value:
                settingString(settings, 'attempt_limit') || t('values.empty'),
        },
        {
            icon: <Rocket className="size-4" />,
            label: t('labels.pass_score'),
            value: settingString(settings, 'pass_score') || t('values.empty'),
        },
        {
            icon: <FileQuestion className="size-4" />,
            label: t('labels.question_count'),
            value:
                settingString(settings, 'question_count') || t('values.empty'),
        },
    ];

    const toggles = [
        ['shuffle_questions', 'labels.shuffle_questions'],
        ['shuffle_choices', 'labels.shuffle_choices'],
        ['randomize_sections', 'labels.randomize_sections'],
    ] as const;

    return (
        <Panel title={t('panels.settings')}>
            <div className="grid gap-2">
                {values.map((value) => (
                    <div
                        key={value.label}
                        className="flex items-center justify-between gap-3 rounded-md border bg-muted/20 px-3 py-2"
                    >
                        <div className="flex min-w-0 items-center gap-2 text-sm text-muted-foreground">
                            {value.icon}
                            <span className="truncate">{value.label}</span>
                        </div>
                        <div className="text-right text-sm font-medium">
                            {value.value}
                        </div>
                    </div>
                ))}
            </div>
            <div className="mt-3 flex flex-wrap gap-2">
                {toggles.map(([key, label]) => (
                    <Badge
                        key={key}
                        variant={
                            settingBool(settings, key) ? 'secondary' : 'outline'
                        }
                        className="rounded-md"
                    >
                        {t(label)}:{' '}
                        {settingBool(settings, key)
                            ? t('values.yes')
                            : t('values.no')}
                    </Badge>
                ))}
            </div>
        </Panel>
    );
}

function AttemptMonitoringPanel({ quiz }: { quiz: QuizDetail }) {
    const { t } = useTranslation();
    const dates = useDateFormatter();
    const metrics = [
        ['total', quiz.attemptState.summary.total],
        ['in_progress', quiz.attemptState.summary.inProgress],
        ['submitted', quiz.attemptState.summary.submitted],
        ['graded', quiz.attemptState.summary.graded],
        ['expired', quiz.attemptState.summary.expired],
    ] as const;

    return (
        <Panel title={t('attempts.title')}>
            <div className="grid gap-2 sm:grid-cols-5">
                {metrics.map(([key, value]) => (
                    <div
                        key={key}
                        className="rounded-md border bg-muted/30 px-3 py-2"
                    >
                        <div className="text-xs text-muted-foreground">
                            {t(`attempts.metrics.${key}`)}
                        </div>
                        <div className="text-base font-semibold">{value}</div>
                    </div>
                ))}
            </div>

            <div className="mt-4">
                {quiz.attemptState.recent.length === 0 ? (
                    <LmsEmptyState size="compact" title={t('attempts.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('attempts.learner')}</TableHead>
                                <TableHead>{t('attempts.context')}</TableHead>
                                <TableHead>{t('attempts.status')}</TableHead>
                                <TableHead>{t('attempts.score')}</TableHead>
                                <TableHead>{t('attempts.submitted')}</TableHead>
                                <TableHead className="text-right">
                                    {t('attempts.review')}
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {quiz.attemptState.recent.map((attempt) => (
                                <TableRow key={attempt.id}>
                                    <TableCell>
                                        <div className="font-medium">
                                            {attempt.learnerName ??
                                                t('values.empty')}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {attempt.learnerEmail ??
                                                t('values.empty')}
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <div>
                                            {attempt.assignmentTitle ??
                                                attempt.classroomName ??
                                                t('values.empty')}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {attempt.sourceType}
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <LmsStatusBadge
                                            status={attempt.status}
                                        />
                                    </TableCell>
                                    <TableCell>
                                        {attempt.score ?? t('values.empty')} /{' '}
                                        {attempt.maxScore ?? t('values.empty')}
                                    </TableCell>
                                    <TableCell>
                                        {dates.dateTime(
                                            attempt.submittedAt ??
                                                attempt.startedAt,
                                            t('values.empty'),
                                        )}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {attempt.review ? (
                                            <Button
                                                asChild
                                                size="sm"
                                                variant="outline"
                                            >
                                                <Link
                                                    href={gradebookQuizReview([
                                                        attempt.review
                                                            .classroomId,
                                                        attempt.review.gradeId,
                                                    ])}
                                                >
                                                    <ClipboardCheck className="size-4" />
                                                    {t(
                                                        'attempts.review_action',
                                                    )}
                                                </Link>
                                            </Button>
                                        ) : (
                                            t('values.empty')
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </div>
        </Panel>
    );
}

function PublishStatePanel({ quiz }: { quiz: QuizDetail }) {
    const { t } = useTranslation();
    const states = [
        quiz.publishState.isDraft ? t('publish.draft') : null,
        quiz.publishState.isPublished && quiz.publishState.hasUnpublishedChanges
            ? t('publish.unpublished_changes')
            : null,
        quiz.publishState.isPublished &&
        !quiz.publishState.hasUnpublishedChanges
            ? t('publish.published_clean')
            : null,
        quiz.publishState.canPublishNow
            ? t('publish.ready_version', {
                  version: quiz.publishState.nextVersionNo,
              })
            : null,
        ...quiz.publishState.blockers.map((blocker) =>
            t(`publish.blockers.${blocker}`),
        ),
        !quiz.publishState.canPublish && quiz.publishState.isDraft
            ? t('publish.no_permission')
            : null,
    ].filter((state): state is string => state !== null);

    if (states.length === 0) {
        states.push(t('publish.locked'));
    }

    return (
        <div className="rounded-lg border bg-background p-4">
            <div className="flex items-start gap-3">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                    <Rocket className="size-5" />
                </span>
                <div>
                    <h2 className="text-base font-semibold">
                        {t('publish.title')}
                    </h2>
                    <div className="mt-2 flex flex-wrap gap-2">
                        {states.map((state) => (
                            <Badge key={state} variant="secondary">
                                {state}
                            </Badge>
                        ))}
                        {quiz.publishState.latestVersionNo ? (
                            <Badge variant="outline">
                                {t('publish.latest_version', {
                                    version: quiz.publishState.latestVersionNo,
                                })}
                            </Badge>
                        ) : null}
                        <Badge variant="outline">
                            {t('publish.next_version', {
                                version: quiz.publishState.nextVersionNo,
                            })}
                        </Badge>
                    </div>
                </div>
            </div>
        </div>
    );
}

function BuilderStatePanel({
    can,
    quiz,
}: {
    can: QuizPageCan;
    quiz: QuizDetail;
}) {
    const { t } = useTranslation();
    const states = [
        quiz.builderState.isLocked ? t('builder.locked') : null,
        quiz.publishState.isPublished && !quiz.builderState.isLocked
            ? t('builder.published_working_copy')
            : null,
        quiz.builderState.missingSections
            ? t('builder.missing_sections')
            : null,
        quiz.builderState.missingItems ? t('builder.missing_items') : null,
        !can.updateThisQuiz && !quiz.builderState.isLocked
            ? t('builder.read_only')
            : null,
    ].filter((state): state is string => state !== null);

    if (states.length === 0) {
        states.push(t('builder.ready'));
    }

    return (
        <div className="rounded-lg border bg-background p-4">
            <div className="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                <div className="flex gap-3">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                        {quiz.builderState.isLocked ? (
                            <LockKeyhole className="size-5" />
                        ) : (
                            <FileQuestion className="size-5" />
                        )}
                    </span>
                    <div>
                        <h2 className="text-base font-semibold">
                            {t('builder.title')}
                        </h2>
                        <div className="mt-2 flex flex-wrap gap-2">
                            {states.map((state) => (
                                <Badge key={state} variant="secondary">
                                    {state}
                                </Badge>
                            ))}
                        </div>
                        {quiz.publishState.isPublished ? (
                            <Alert className="mt-3 border-amber-200 bg-amber-50 text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-100">
                                <AlertTriangle className="size-4" />
                                <AlertDescription className="text-amber-900 dark:text-amber-100">
                                    {t('builder.published_warning')}
                                </AlertDescription>
                            </Alert>
                        ) : null}
                    </div>
                </div>
                {quiz.builderState.canEdit ? (
                    <Button asChild variant="outline">
                        <Link href={quizzesEdit(quiz.id)}>
                            <Pencil className="size-4" />
                            {t('actions.edit')}
                        </Link>
                    </Button>
                ) : null}
            </div>
        </div>
    );
}

function VersionHistoryPanel({ quiz }: { quiz: QuizDetail }) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <Panel title={t('panels.versions')}>
            {quiz.versions.length === 0 ? (
                <LmsEmptyState size="compact" title={t('empty.versions')} />
            ) : (
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('labels.version')}</TableHead>
                            <TableHead>{t('labels.published_at')}</TableHead>
                            <TableHead>{t('labels.usage')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {quiz.versions.map((version) => (
                            <TableRow key={version.id}>
                                <TableCell>
                                    <div className="flex items-center gap-2">
                                        <History className="size-4 text-muted-foreground" />
                                        {t('values.version', {
                                            version: version.versionNo,
                                        })}
                                        {version.isLatest ? (
                                            <Badge
                                                variant="secondary"
                                                className="rounded-md"
                                            >
                                                {t('values.latest')}
                                            </Badge>
                                        ) : null}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div>
                                        <div>
                                            {dates.dateTime(version.createdAt)}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {version.createdBy ??
                                                t('values.empty')}
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    {t('values.lesson_bindings', {
                                        count: version.lessonBindingsCount,
                                    })}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </Panel>
    );
}

function Metric({
    icon,
    label,
    value,
}: {
    icon: ReactNode;
    label: string;
    value: number;
}) {
    return (
        <div className="flex items-center justify-between gap-3 rounded-lg border bg-background px-3 py-2">
            <div className="flex items-center gap-2 text-sm text-muted-foreground">
                {icon}
                {label}
            </div>
            <div className="text-base font-semibold">{value}</div>
        </div>
    );
}

function publishActionLabel(
    t: (key: string, replacements?: Record<string, string | number>) => string,
    quiz: QuizDetail,
): string {
    return t('actions.publish_version', {
        version: quiz.publishState.nextVersionNo,
    });
}

function Panel({ children, title }: { children: ReactNode; title: string }) {
    return (
        <section className="rounded-lg border bg-background">
            <div className="border-b px-4 py-3 font-medium">{title}</div>
            <div className="p-4">{children}</div>
        </section>
    );
}

function settingString(settings: Record<string, unknown>, key: string): string {
    const value = settings[key];

    return value === null || value === undefined ? '' : String(value);
}

function settingBool(settings: Record<string, unknown>, key: string): boolean {
    return settings[key] === true;
}

function translateValue(
    t: (key: string, replacements?: Record<string, string | number>) => string,
    group: string,
    value: string,
): string {
    if (value === '') {
        return t('values.empty');
    }

    return t(`${group}.${value}`, { fallback: humanizeKey(value) });
}

function humanizeKey(value: string): string {
    return value
        .split('_')
        .filter(Boolean)
        .map((part, index) =>
            index === 0 ? part.charAt(0).toUpperCase() + part.slice(1) : part,
        )
        .join(' ');
}
