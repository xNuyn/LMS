import { Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    CheckCircle2,
    Clock3,
    FileText,
    Gauge,
    Image,
    Languages,
    RotateCcw,
    Save,
    UploadCloud,
    X,
} from 'lucide-react';
import { useRef } from 'react';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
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
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    index as coursesIndex,
    store as coursesStore,
    update as coursesUpdate,
} from '@/routes/lms/courses';
import type {
    CourseFormDefaults,
    CourseOptions,
    CourseSummary,
} from '@/modules/lms/types';
import type { FormEvent, ReactNode } from 'react';

type CourseFormProps = {
    mode: 'create' | 'edit';
    defaults: CourseFormDefaults;
    options: CourseOptions;
    course?: CourseSummary;
};

const hasErrors = (errors: Record<string, string>): boolean =>
    Object.keys(errors).length > 0;

const noneValue = '__none__';

export function CourseForm({
    course,
    defaults,
    mode,
    options,
}: CourseFormProps) {
    const { t } = useTranslation();
    const form = useForm<CourseFormDefaults>(defaults);
    const coverInputRef = useRef<HTMLInputElement>(null);
    const syncSlugRef = useRef(
        defaults.slug === '' || defaults.slug === slugifyTitle(defaults.title),
    );
    const isEdit = mode === 'edit';
    const selectedLanguage = optionLabel(options.languages, form.data.language);
    const selectedDifficulty = optionLabel(
        options.difficulties,
        form.data.difficulty,
    );
    const selectedCover = form.data.cover_image
        ? `${form.data.cover_image.name} (${formatFileSize(form.data.cover_image.size)})`
        : form.data.cover_media_id
          ? t('form.cover_existing')
          : t('form.cover_none');

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (isEdit && course) {
            if (form.data.cover_image instanceof File) {
                form.transform((data) => ({
                    ...data,
                    _method: 'patch',
                }));
                form.post(coursesUpdate(course.id).url, {
                    forceFormData: true,
                    preserveScroll: true,
                    onFinish: () => form.transform((data) => data),
                });

                return;
            }

            form.patch(coursesUpdate(course.id).url, {
                preserveScroll: true,
            });

            return;
        }

        form.post(coursesStore().url, {
            forceFormData: true,
            preserveScroll: true,
        });
    }

    function resetForm() {
        form.reset();
        syncSlugRef.current =
            defaults.slug === '' ||
            defaults.slug === slugifyTitle(defaults.title);

        if (coverInputRef.current) {
            coverInputRef.current.value = '';
        }
    }

    function clearCoverImage() {
        form.setData('cover_image', null);

        if (coverInputRef.current) {
            coverInputRef.current.value = '';
        }
    }

    function updateTitle(title: string) {
        form.setData((data) => ({
            ...data,
            title,
            slug: syncSlugRef.current ? slugifyTitle(title) : data.slug,
        }));
    }

    function updateSlug(slug: string) {
        const normalizedSlug = slugifyTitle(slug);

        syncSlugRef.current =
            normalizedSlug === '' ||
            normalizedSlug === slugifyTitle(form.data.title);

        form.setData('slug', normalizedSlug);
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-5">
            {hasErrors(form.errors) ? (
                <Alert variant="destructive">
                    <AlertTitle>{t('form.error_title')}</AlertTitle>
                    <AlertDescription>
                        {t('form.error_description')}
                    </AlertDescription>
                </Alert>
            ) : null}

            <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="space-y-5">
                    <Section
                        icon={<BookOpen className="size-4" />}
                        title={t('form.sections.identity')}
                    >
                        <div className="grid gap-4 lg:grid-cols-2">
                            <Field
                                label={t('form.title')}
                                error={form.errors.title}
                                className="lg:col-span-2"
                            >
                                <Input
                                    value={form.data.title}
                                    onChange={(event) =>
                                        updateTitle(event.target.value)
                                    }
                                    aria-invalid={Boolean(form.errors.title)}
                                    placeholder={t('form.placeholders.title')}
                                />
                            </Field>

                            <Field
                                label={t('form.slug')}
                                error={form.errors.slug}
                            >
                                <Input
                                    value={form.data.slug}
                                    onChange={(event) =>
                                        updateSlug(event.target.value)
                                    }
                                    aria-invalid={Boolean(form.errors.slug)}
                                    placeholder={t('form.placeholders.slug')}
                                />
                            </Field>

                            <Field
                                label={t('form.subtitle')}
                                error={form.errors.subtitle}
                            >
                                <Input
                                    value={form.data.subtitle}
                                    onChange={(event) =>
                                        form.setData(
                                            'subtitle',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={Boolean(form.errors.subtitle)}
                                    placeholder={t(
                                        'form.placeholders.subtitle',
                                    )}
                                />
                            </Field>
                        </div>
                    </Section>

                    <Section
                        icon={<FileText className="size-4" />}
                        title={t('form.sections.description')}
                    >
                        <Field
                            label={t('form.description')}
                            error={form.errors.description}
                        >
                            <Textarea
                                value={form.data.description}
                                onChange={(event) =>
                                    form.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                aria-invalid={Boolean(form.errors.description)}
                                className="min-h-40 resize-y"
                                placeholder={t('form.placeholders.description')}
                            />
                        </Field>
                    </Section>
                </div>

                <div className="space-y-5">
                    <Section
                        icon={<Gauge className="size-4" />}
                        title={t('form.sections.settings')}
                    >
                        <div className="grid gap-4">
                            <Field
                                label={t('form.language')}
                                error={form.errors.language}
                            >
                                <Select
                                    value={form.data.language || noneValue}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'language',
                                            value === noneValue
                                                ? ''
                                                : (value ?? ''),
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        className="w-full"
                                        aria-invalid={Boolean(
                                            form.errors.language,
                                        )}
                                    >
                                        <Languages className="size-4 text-muted-foreground" />
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={noneValue}>
                                            {t('form.preview.no_language')}
                                        </SelectItem>
                                        {options.languages.map((language) => (
                                            <SelectItem
                                                key={language.value}
                                                value={language.value}
                                            >
                                                {language.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </Field>

                            <Field
                                label={t('form.difficulty')}
                                error={form.errors.difficulty}
                            >
                                <Select
                                    value={form.data.difficulty || noneValue}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'difficulty',
                                            value === noneValue
                                                ? ''
                                                : (value ?? ''),
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        className="w-full"
                                        aria-invalid={Boolean(
                                            form.errors.difficulty,
                                        )}
                                    >
                                        <Gauge className="size-4 text-muted-foreground" />
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={noneValue}>
                                            {t('form.preview.no_difficulty')}
                                        </SelectItem>
                                        {options.difficulties.map(
                                            (difficulty) => (
                                                <SelectItem
                                                    key={difficulty.value}
                                                    value={difficulty.value}
                                                >
                                                    {difficulty.label}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                            </Field>

                            <Field
                                label={t('form.estimated_minutes')}
                                error={form.errors.estimated_duration_minutes}
                            >
                                <div className="relative">
                                    <Clock3 className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        type="number"
                                        min="1"
                                        value={
                                            form.data.estimated_duration_minutes
                                        }
                                        onChange={(event) =>
                                            form.setData(
                                                'estimated_duration_minutes',
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={Boolean(
                                            form.errors
                                                .estimated_duration_minutes,
                                        )}
                                        className="pl-9"
                                    />
                                </div>
                            </Field>

                            <Field
                                label={t('form.cover_image')}
                                error={
                                    form.errors.cover_image ??
                                    form.errors.cover_media_id
                                }
                            >
                                <div className="rounded-lg border border-dashed bg-muted/20 p-3">
                                    <Input
                                        ref={coverInputRef}
                                        type="file"
                                        accept="image/jpeg,image/png,image/gif,image/webp"
                                        className="sr-only"
                                        onChange={(event) =>
                                            form.setData(
                                                'cover_image',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                        aria-invalid={Boolean(
                                            form.errors.cover_image ??
                                            form.errors.cover_media_id,
                                        )}
                                    />
                                    <div className="flex items-start gap-3">
                                        <div className="flex size-10 shrink-0 items-center justify-center rounded-md border bg-background">
                                            <Image className="size-5 text-muted-foreground" />
                                        </div>
                                        <div className="min-w-0 flex-1 space-y-2">
                                            <div>
                                                <div className="truncate text-sm font-medium">
                                                    {selectedCover}
                                                </div>
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {t('form.cover_help')}
                                                </p>
                                            </div>
                                            <div className="flex flex-wrap gap-2">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        coverInputRef.current?.click()
                                                    }
                                                >
                                                    <UploadCloud className="size-4" />
                                                    {form.data.cover_image
                                                        ? t('form.cover_change')
                                                        : t(
                                                              'form.cover_upload',
                                                          )}
                                                </Button>
                                                {form.data.cover_image ? (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={
                                                            clearCoverImage
                                                        }
                                                    >
                                                        <X className="size-4" />
                                                        {t('form.cover_remove')}
                                                    </Button>
                                                ) : null}
                                            </div>
                                        </div>
                                    </div>

                                    {form.progress ? (
                                        <div className="mt-3 space-y-1">
                                            <div className="flex items-center justify-between text-xs text-muted-foreground">
                                                <span>
                                                    {t('form.upload_progress')}
                                                </span>
                                                <span>
                                                    {form.progress.percentage}%
                                                </span>
                                            </div>
                                            <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                                                <div
                                                    className="h-full rounded-full bg-primary transition-[width]"
                                                    style={{
                                                        width: `${form.progress.percentage}%`,
                                                    }}
                                                />
                                            </div>
                                        </div>
                                    ) : null}
                                </div>
                                <input
                                    type="hidden"
                                    value={form.data.cover_media_id}
                                    readOnly
                                />
                            </Field>
                        </div>
                    </Section>

                    <div className="rounded-lg border bg-background p-4">
                        <div className="mb-3 flex items-center gap-2 text-sm font-semibold">
                            <CheckCircle2 className="size-4 text-muted-foreground" />
                            {t('form.preview.title')}
                        </div>
                        <div className="space-y-3">
                            <PreviewRow
                                label={t('form.preview.course')}
                                value={
                                    form.data.title ||
                                    t('form.preview.untitled')
                                }
                            />
                            <PreviewRow
                                label={t('form.preview.slug')}
                                value={
                                    form.data.slug ||
                                    t('form.preview.auto_slug')
                                }
                                mono
                            />
                            <div className="flex flex-wrap gap-2">
                                <Badge variant="secondary">
                                    {selectedLanguage ||
                                        t('form.preview.no_language')}
                                </Badge>
                                <Badge variant="outline">
                                    {selectedDifficulty ||
                                        t('form.preview.no_difficulty')}
                                </Badge>
                                {form.data.estimated_duration_minutes ? (
                                    <Badge variant="outline">
                                        {t('form.preview.minutes', {
                                            minutes:
                                                form.data
                                                    .estimated_duration_minutes,
                                        })}
                                    </Badge>
                                ) : null}
                            </div>
                            <PreviewRow
                                label={t('form.preview.cover')}
                                value={selectedCover || t('form.cover_none')}
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <Button asChild variant="outline">
                    <Link href={coursesIndex()}>
                        <ArrowLeft className="size-4" />
                        {t('form.back')}
                    </Link>
                </Button>
                <div className="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={resetForm}
                        disabled={form.processing}
                    >
                        <RotateCcw className="size-4" />
                        {t('form.reset')}
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        <Save className="size-4" />
                        {t('form.submit')}
                    </Button>
                </div>
            </div>
        </form>
    );
}

function optionLabel(
    options: CourseOptions[keyof Pick<
        CourseOptions,
        'difficulties' | 'languages'
    >],
    value: string,
): string {
    return options.find((option) => option.value === value)?.label ?? value;
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

function slugifyTitle(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function Section({
    children,
    icon,
    title,
}: {
    title: string;
    icon: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="rounded-lg border bg-background p-4">
            <div className="mb-4 flex items-center gap-2 text-sm font-semibold">
                <span className="text-muted-foreground">{icon}</span>
                {title}
            </div>
            {children}
        </section>
    );
}

function PreviewRow({
    label,
    mono = false,
    value,
}: {
    label: string;
    value: string;
    mono?: boolean;
}) {
    return (
        <div>
            <div className="text-xs text-muted-foreground">{label}</div>
            <div
                className={
                    mono
                        ? 'mt-0.5 font-mono text-sm break-all'
                        : 'mt-0.5 text-sm font-medium break-words'
                }
            >
                {value}
            </div>
        </div>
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
