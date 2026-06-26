import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, Library, Save, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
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
    DialogTrigger,
} from '@/shared/components/ui/dialog';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import { show as coursesShow } from '@/routes/lms/courses';
import {
    store as lessonsStore,
    update as lessonsUpdate,
} from '@/routes/lms/courses/lessons';
import type {
    LessonFormDefaults,
    LessonFormOptions,
    LessonPageCourse,
    LessonSummary,
} from '@/modules/lms/types';
import type { AsyncOption } from '@/shared/components/forms/async-option-combobox';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    mode: 'create' | 'edit';
    course: LessonPageCourse;
    defaults: LessonFormDefaults;
    options: LessonFormOptions;
    lesson?: LessonSummary;
};

export function LessonForm({ course, defaults, lesson, mode, options }: Props) {
    const { t } = useTranslation();
    const form = useForm<LessonFormDefaults>(defaults);
    const isEdit = mode === 'edit';

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (isEdit && lesson) {
            form.patch(
                lessonsUpdate({ course: course.id, lesson: lesson.id }).url,
                { preserveScroll: true },
            );

            return;
        }

        form.post(lessonsStore(course.id).url, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-5">
            {Object.keys(form.errors).length > 0 ? (
                <Alert variant="destructive">
                    <AlertTitle>{t('form.error_title')}</AlertTitle>
                    <AlertDescription>
                        {t('form.error_description')}
                    </AlertDescription>
                </Alert>
            ) : null}

            <div className="grid gap-4 rounded-lg border bg-background p-4 lg:grid-cols-2">
                <Field label={t('form.module')} error={form.errors.module_id}>
                    <Select
                        value={form.data.module_id}
                        onValueChange={(moduleId) =>
                            form.setData('module_id', moduleId ?? '')
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {options.modules.map((module) => (
                                <SelectItem
                                    key={module.value}
                                    value={module.value}
                                >
                                    {module.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </Field>

                <Field
                    label={t('form.lesson_type')}
                    error={form.errors.lesson_type}
                >
                    <Select
                        value={form.data.lesson_type}
                        onValueChange={(lessonType) =>
                            form.setData('lesson_type', lessonType ?? 'text')
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {options.lessonTypes.map((type) => (
                                <SelectItem key={type.value} value={type.value}>
                                    {type.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </Field>

                <Field label={t('form.title')} error={form.errors.title}>
                    <Input
                        value={form.data.title}
                        onChange={(event) => {
                            const title = event.target.value;

                            form.setData('title', title);
                            form.setData('slug', slugifyLessonTitle(title));
                        }}
                    />
                </Field>

                <Field label={t('form.slug')} error={form.errors.slug}>
                    <Input
                        readOnly
                        value={form.data.slug}
                        className="bg-muted/50 text-muted-foreground"
                    />
                    <p className="mt-1 text-xs text-muted-foreground">
                        {t('form.slug_hint')}
                    </p>
                </Field>

                <Field
                    label={t('form.estimated_minutes')}
                    error={form.errors.estimated_duration_minutes}
                >
                    <Input
                        type="number"
                        min="1"
                        value={form.data.estimated_duration_minutes}
                        onChange={(event) =>
                            form.setData(
                                'estimated_duration_minutes',
                                event.target.value,
                            )
                        }
                    />
                </Field>

                <Field
                    label={t('form.display_order')}
                    error={form.errors.display_order}
                >
                    <Input
                        type="number"
                        min="0"
                        value={form.data.display_order}
                        onChange={(event) =>
                            form.setData('display_order', event.target.value)
                        }
                    />
                </Field>

                <label className="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm">
                    <Checkbox
                        checked={form.data.is_free_preview}
                        onCheckedChange={(checked) =>
                            form.setData('is_free_preview', checked === true)
                        }
                    />
                    {t('form.free_preview')}
                </label>

                <LessonContentFields form={form} options={options} t={t} />
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <Button asChild variant="outline">
                    <Link href={coursesShow(course.id)}>
                        <ArrowLeft className="size-4" />
                        {t('form.back')}
                    </Link>
                </Button>
                <Button type="submit" disabled={form.processing}>
                    <Save className="size-4" />
                    {t('form.submit')}
                </Button>
            </div>
        </form>
    );
}

type LessonFormReturn = ReturnType<typeof useForm<LessonFormDefaults>>;

function LessonContentFields({
    form,
    options,
    t,
}: {
    form: LessonFormReturn;
    options: LessonFormOptions;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    if (form.data.lesson_type === 'embed') {
        return (
            <div className="grid gap-4 lg:col-span-2 lg:grid-cols-2">
                <Field
                    label={t('form.embed_type')}
                    error={form.errors.embed_type}
                >
                    <Select
                        value={form.data.embed_type}
                        onValueChange={(embedType) =>
                            form.setData('embed_type', embedType ?? 'video')
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {options.embedTypes.map((embedType) => (
                                <SelectItem
                                    key={embedType.value}
                                    value={embedType.value}
                                >
                                    {embedType.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </Field>
                <Field
                    label={t('form.embed_url')}
                    error={form.errors.embed_url}
                >
                    <Input
                        value={form.data.embed_url}
                        onChange={(event) =>
                            form.setData('embed_url', event.target.value)
                        }
                    />
                </Field>
            </div>
        );
    }

    if (form.data.lesson_type === 'quiz') {
        const selectedVersion = options.quizVersions.find(
            (version) => version.value === form.data.quiz_version_id,
        );

        return (
            <Field
                label={t('form.quiz_version')}
                error={form.errors.quiz_version_id}
                className="lg:col-span-2"
            >
                {options.quizVersions.length === 0 ? (
                    <p className="rounded-lg border border-dashed px-3 py-2 text-sm text-muted-foreground">
                        {t('form.quiz_empty')}
                    </p>
                ) : (
                    <VersionPickerDialog
                        kind="quiz"
                        title={t('form.quiz_picker_title')}
                        description={t('form.quiz_picker_description')}
                        triggerLabel={
                            selectedVersion?.label ?? t('form.quiz_select')
                        }
                        searchPlaceholder={t('form.quiz_search')}
                        emptyText={t('form.quiz_no_results')}
                        options={options.quizVersions.map((version) => ({
                            value: version.value,
                            sourceId: version.quizId,
                            label: version.label,
                            sourceTitle: version.sourceTitle,
                            versionNo: version.versionNo,
                            itemCount: version.questionCount,
                            countLabel: t('form.quiz_question_count', {
                                count: version.questionCount,
                            }),
                            series: version.series,
                        }))}
                        value={form.data.quiz_version_id}
                        onValueChange={(quizVersionId) => {
                            const option = options.quizVersions.find(
                                (item) => item.value === quizVersionId,
                            );
                            form.setData('quiz_id', option?.quizId ?? '');
                            form.setData('quiz_version_id', quizVersionId);
                        }}
                        filterAllLabel={t('form.picker_filter_all')}
                        filterLatestLabel={t('form.picker_filter_latest')}
                        seriesFilterLabel={t('form.picker_filter_series')}
                        allSeriesLabel={t('form.picker_filter_all_series')}
                        seriesSearchPlaceholder={t('form.picker_search_series')}
                        seriesEmptyText={t('form.picker_no_series_results')}
                        seriesLoadingText={t('form.picker_loading_series')}
                        selectedLabel={t('form.picker_selected')}
                        selectLabel={t('form.picker_select')}
                    />
                )}
            </Field>
        );
    }

    if (form.data.lesson_type === 'flashcard') {
        const selectedVersion = options.flashcardDeckVersions.find(
            (version) => version.value === form.data.flashcard_deck_version_id,
        );

        return (
            <Field
                label={t('form.flashcard_version')}
                error={
                    form.errors.flashcard_deck_version_id ||
                    form.errors.flashcard_deck_id
                }
                className="lg:col-span-2"
            >
                {options.flashcardDeckVersions.length === 0 ? (
                    <p className="rounded-lg border border-dashed px-3 py-2 text-sm text-muted-foreground">
                        {t('form.flashcard_empty')}
                    </p>
                ) : (
                    <VersionPickerDialog
                        kind="flashcard"
                        title={t('form.flashcard_picker_title')}
                        description={t('form.flashcard_picker_description')}
                        triggerLabel={
                            selectedVersion?.label ?? t('form.flashcard_select')
                        }
                        searchPlaceholder={t('form.flashcard_search')}
                        emptyText={t('form.flashcard_no_results')}
                        options={options.flashcardDeckVersions.map(
                            (version) => ({
                                value: version.value,
                                sourceId: version.deckId,
                                label: version.label,
                                sourceTitle: version.sourceTitle,
                                versionNo: version.versionNo,
                                itemCount: version.cardCount,
                                countLabel: t('form.flashcard_card_count', {
                                    count: version.cardCount,
                                }),
                                series: [],
                            }),
                        )}
                        value={form.data.flashcard_deck_version_id}
                        onValueChange={(flashcardDeckVersionId) => {
                            const option = options.flashcardDeckVersions.find(
                                (item) => item.value === flashcardDeckVersionId,
                            );

                            form.setData(
                                'flashcard_deck_id',
                                option?.deckId ?? '',
                            );
                            form.setData(
                                'flashcard_deck_version_id',
                                flashcardDeckVersionId,
                            );
                        }}
                        filterAllLabel={t('form.picker_filter_all')}
                        filterLatestLabel={t('form.picker_filter_latest')}
                        seriesFilterLabel={t('form.picker_filter_series')}
                        allSeriesLabel={t('form.picker_filter_all_series')}
                        seriesSearchPlaceholder={t('form.picker_search_series')}
                        seriesEmptyText={t('form.picker_no_series_results')}
                        seriesLoadingText={t('form.picker_loading_series')}
                        selectedLabel={t('form.picker_selected')}
                        selectLabel={t('form.picker_select')}
                    />
                )}
                {selectedVersion ? (
                    <p className="mt-2 text-xs text-muted-foreground">
                        {t('form.flashcard_preview', {
                            version: selectedVersion.versionNo,
                            count: selectedVersion.cardCount,
                        })}
                    </p>
                ) : null}
            </Field>
        );
    }

    if (form.data.lesson_type === 'slideshow') {
        return (
            <Field
                label={t('form.slides')}
                error={form.errors.slides}
                className="lg:col-span-2"
            >
                <Textarea
                    value={JSON.stringify(form.data.slides, null, 2)}
                    onChange={(event) => {
                        try {
                            form.setData(
                                'slides',
                                JSON.parse(event.target.value),
                            );
                        } catch {
                            form.setData('slides', []);
                        }
                    }}
                    className="min-h-36 font-mono"
                />
            </Field>
        );
    }

    return (
        <Field
            label={t('form.body_markdown')}
            error={form.errors.body_md}
            className="lg:col-span-2"
        >
            <Textarea
                value={form.data.body_md}
                onChange={(event) =>
                    form.setData('body_md', event.target.value)
                }
                className="min-h-40"
            />
        </Field>
    );
}

type VersionPickerOption = {
    value: string;
    sourceId: string;
    label: string;
    sourceTitle: string;
    versionNo: number;
    itemCount: number;
    countLabel: string;
    series: Array<{ value: string; label: string }>;
};

function VersionPickerDialog({
    allSeriesLabel,
    description,
    emptyText,
    filterAllLabel,
    filterLatestLabel,
    kind,
    onValueChange,
    options,
    searchPlaceholder,
    selectLabel,
    selectedLabel,
    seriesEmptyText,
    seriesFilterLabel,
    seriesLoadingText,
    seriesSearchPlaceholder,
    title,
    triggerLabel,
    value,
}: {
    kind: 'quiz' | 'flashcard';
    title: string;
    description: string;
    triggerLabel: string;
    searchPlaceholder: string;
    emptyText: string;
    options: VersionPickerOption[];
    value: string;
    onValueChange: (value: string) => void;
    filterAllLabel: string;
    filterLatestLabel: string;
    seriesFilterLabel: string;
    allSeriesLabel: string;
    seriesSearchPlaceholder: string;
    seriesEmptyText: string;
    seriesLoadingText: string;
    selectedLabel: string;
    selectLabel: string;
}) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [filter, setFilter] = useState<'all' | 'latest'>('latest');
    const [seriesId, setSeriesId] = useState('all');
    const latestVersionBySource = useMemo(() => {
        return options.reduce<Record<string, number>>((latest, option) => {
            latest[option.sourceId] = Math.max(
                latest[option.sourceId] ?? 0,
                option.versionNo,
            );

            return latest;
        }, {});
    }, [options]);
    const seriesOptions = useMemo(() => {
        const seriesById = new Map<string, string>();

        options.forEach((option) => {
            option.series.forEach((series) => {
                seriesById.set(series.value, series.label);
            });
        });

        return Array.from(seriesById, ([value, label]) => ({
            value,
            label,
        })).sort((first, second) => first.label.localeCompare(second.label));
    }, [options]);
    const initialSeriesOptions = useMemo(
        () => seriesOptions.slice(0, 20),
        [seriesOptions],
    );
    const loadLocalSeriesOptions = useMemo(() => {
        return async (searchQuery: string): Promise<AsyncOption[]> => {
            const normalizedQuery = searchQuery.trim().toLowerCase();

            if (normalizedQuery === '') {
                return seriesOptions.slice(0, 20);
            }

            return seriesOptions
                .filter((series) =>
                    series.label.toLowerCase().includes(normalizedQuery),
                )
                .slice(0, 20);
        };
    }, [seriesOptions]);

    const filteredOptions = useMemo(() => {
        const normalizedQuery = query.trim().toLowerCase();

        return options.filter((option) => {
            const seriesLabels = option.series.map((series) => series.label);
            const matchesQuery =
                normalizedQuery === '' ||
                option.label.toLowerCase().includes(normalizedQuery) ||
                option.sourceTitle.toLowerCase().includes(normalizedQuery) ||
                option.countLabel.toLowerCase().includes(normalizedQuery) ||
                seriesLabels.some((label) =>
                    label.toLowerCase().includes(normalizedQuery),
                ) ||
                String(option.versionNo).includes(normalizedQuery);
            const matchesFilter =
                filter === 'all' ||
                latestVersionBySource[option.sourceId] === option.versionNo;
            const matchesSeries =
                seriesId === 'all' ||
                option.series.some((series) => series.value === seriesId);

            return matchesQuery && matchesFilter && matchesSeries;
        });
    }, [filter, latestVersionBySource, options, query, seriesId]);

    function selectOption(option: VersionPickerOption) {
        onValueChange(option.value);
        setOpen(false);
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="w-full justify-between"
                >
                    <span className="min-w-0 truncate text-left">
                        {triggerLabel}
                    </span>
                    <Library className="size-4 text-muted-foreground" />
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[calc(100dvh-2rem)] gap-4 overflow-hidden p-5 sm:max-w-3xl lg:max-w-4xl">
                <DialogHeader className="pr-10">
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <div
                    className={
                        seriesOptions.length > 0
                            ? 'grid gap-2 md:grid-cols-[minmax(0,1fr)_180px_220px]'
                            : 'grid gap-2 sm:grid-cols-[minmax(0,1fr)_180px]'
                    }
                >
                    <div className="relative">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder={searchPlaceholder}
                            className="pl-9"
                        />
                    </div>
                    <Select
                        value={filter}
                        onValueChange={(value) =>
                            setFilter(value === 'all' ? 'all' : 'latest')
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="latest">
                                {filterLatestLabel}
                            </SelectItem>
                            <SelectItem value="all">
                                {filterAllLabel}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    {seriesOptions.length > 0 ? (
                        <div aria-label={seriesFilterLabel}>
                            <AsyncOptionCombobox
                                value={seriesId === 'all' ? '' : seriesId}
                                onValueChange={(value) =>
                                    setSeriesId(value === '' ? 'all' : value)
                                }
                                initialOptions={initialSeriesOptions}
                                loadOptions={loadLocalSeriesOptions}
                                placeholder={allSeriesLabel}
                                searchPlaceholder={seriesSearchPlaceholder}
                                emptyText={seriesEmptyText}
                                loadingText={seriesLoadingText}
                                clearLabel={allSeriesLabel}
                                allowClear
                                className="h-9"
                            />
                        </div>
                    ) : null}
                </div>

                <div className="max-h-[min(58dvh,34rem)] min-h-48 overflow-y-auto rounded-lg border bg-background/50 p-2">
                    {filteredOptions.length === 0 ? (
                        <div className="flex min-h-48 items-center justify-center px-4 text-sm text-muted-foreground">
                            {emptyText}
                        </div>
                    ) : (
                        <div className="grid gap-2 md:grid-cols-2">
                            {filteredOptions.map((option) => {
                                const selected = option.value === value;

                                return (
                                    <button
                                        key={option.value}
                                        type="button"
                                        className="flex h-full w-full items-start gap-3 rounded-md border bg-popover px-3 py-3 text-left transition-colors hover:border-foreground/20 hover:bg-muted/60"
                                        onClick={() => selectOption(option)}
                                    >
                                        <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-muted text-xs font-medium text-muted-foreground uppercase">
                                            {kind === 'quiz' ? 'Q' : 'F'}
                                        </span>
                                        <span className="min-w-0 flex-1 space-y-2">
                                            <span className="flex min-w-0 items-start justify-between gap-2">
                                                <span className="min-w-0 text-sm leading-5 font-medium">
                                                    {option.sourceTitle}
                                                </span>
                                                {selected ? (
                                                    <Badge
                                                        variant="secondary"
                                                        className="shrink-0"
                                                    >
                                                        <Check className="size-3" />
                                                        {selectedLabel}
                                                    </Badge>
                                                ) : null}
                                            </span>
                                            <span className="flex flex-wrap items-center gap-2">
                                                <Badge variant="outline">
                                                    v{option.versionNo}
                                                </Badge>
                                                <span className="text-xs text-muted-foreground">
                                                    {option.countLabel}
                                                </span>
                                            </span>
                                            {option.series.length > 0 ? (
                                                <span className="flex flex-wrap gap-1">
                                                    {option.series.map(
                                                        (series) => (
                                                            <Badge
                                                                key={
                                                                    series.value
                                                                }
                                                                variant="outline"
                                                                className="max-w-full truncate text-xs font-normal"
                                                            >
                                                                {series.label}
                                                            </Badge>
                                                        ),
                                                    )}
                                                </span>
                                            ) : null}
                                            {!selected ? (
                                                <span className="block text-xs font-medium text-muted-foreground">
                                                    {selectLabel}
                                                </span>
                                            ) : null}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}

type FieldProps = {
    label: string;
    error?: string;
    children: ReactNode;
    className?: string;
};

function Field({ children, className, error, label }: FieldProps) {
    return (
        <div className={className}>
            <Label className="mb-2 block text-sm font-medium">{label}</Label>
            {children}
            {error ? (
                <p className="mt-1 text-xs text-destructive">{error}</p>
            ) : null}
        </div>
    );
}

function slugifyLessonTitle(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}
