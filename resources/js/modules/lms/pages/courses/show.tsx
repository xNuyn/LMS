import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Archive,
    BookOpenCheck,
    Eye,
    FileClock,
    Filter,
    Layers3,
    ListPlus,
    MoreHorizontal,
    Pencil,
    Plus,
    RotateCcw,
    Rocket,
    Search,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    LmsConfirmDialog,
    LmsEmptyState,
    LmsStatusBadge,
    LmsTableShell,
} from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/shared/components/ui/dialog';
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
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import {
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
} from '@/shared/components/ui/tabs';
import { Textarea } from '@/shared/components/ui/textarea';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as lmsDashboard } from '@/routes/lms';
import {
    archive as coursesArchive,
    edit as coursesEdit,
    index as coursesIndex,
    publish as coursesPublish,
} from '@/routes/lms/courses';
import {
    create as lessonCreate,
    edit as lessonEdit,
    preview as lessonPreview,
} from '@/routes/lms/courses/lessons';
import {
    store as moduleStore,
    update as moduleUpdate,
} from '@/routes/lms/courses/modules';
import type {
    CourseDetail,
    CourseModuleSummary,
    CoursePageCan,
    CourseRevisionSummary,
    LessonSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    course: CourseDetail;
    can: CoursePageCan;
};

type LessonFilters = {
    q: string;
    moduleId: string;
    status: string;
    type: string;
};

type ModuleSummary = CourseModuleSummary & {
    lessons: LessonSummary[];
};

type ModuleFormData = {
    title: string;
    description: string;
    display_order: string;
};

const ALL_FILTER = 'all';
const LESSON_RESULT_LIMIT = 120;
const MODULE_LESSON_PREVIEW_LIMIT = 4;

export default function CourseShow({ can, course }: Props) {
    const { t } = useTranslation();
    const dates = useDateFormatter();
    const [archiveOpen, setArchiveOpen] = useState(false);
    const [lessonFilters, setLessonFilters] = useState<LessonFilters>({
        q: '',
        moduleId: ALL_FILTER,
        status: ALL_FILTER,
        type: ALL_FILTER,
    });
    const [moduleDialogOpen, setModuleDialogOpen] = useState(false);
    const [editingModule, setEditingModule] = useState<ModuleSummary | null>(
        null,
    );
    const [publishError, setPublishError] = useState<string | null>(null);
    const [publishOpen, setPublishOpen] = useState(false);
    const [publishing, setPublishing] = useState(false);
    const moduleForm = useForm<ModuleFormData>({
        title: '',
        description: '',
        display_order: '',
    });

    const modules = useMemo(
        () => buildModuleSummaries(course.modules, course.lessons),
        [course.modules, course.lessons],
    );
    const moduleTitleById = useMemo(
        () =>
            new Map(course.modules.map((module) => [module.id, module.title])),
        [course.modules],
    );
    const lessonTypeOptions = useMemo(
        () => uniqueSorted(course.lessons.map((lesson) => lesson.lessonType)),
        [course.lessons],
    );
    const lessonStatusOptions = useMemo(
        () => uniqueSorted(course.lessons.map((lesson) => lesson.status)),
        [course.lessons],
    );
    const filteredLessons = useMemo(
        () => filterLessons(course.lessons, lessonFilters),
        [course.lessons, lessonFilters],
    );
    const visibleLessons = filteredLessons.slice(0, LESSON_RESULT_LIMIT);
    const hasLessonFilters =
        lessonFilters.q !== '' ||
        lessonFilters.moduleId !== ALL_FILTER ||
        lessonFilters.status !== ALL_FILTER ||
        lessonFilters.type !== ALL_FILTER;
    const resultLabel =
        filteredLessons.length > LESSON_RESULT_LIMIT
            ? t('filters.limited_result_count', {
                  shown: LESSON_RESULT_LIMIT,
                  total: filteredLessons.length,
              })
            : t('filters.result_count', {
                  count: filteredLessons.length,
                  total: course.lessons.length,
              });
    const nextModuleOrder =
        course.modules.reduce(
            (highest, module) => Math.max(highest, module.displayOrder),
            0,
        ) + 1;

    function openCreateModuleDialog() {
        setEditingModule(null);
        moduleForm.clearErrors();
        moduleForm.setData({
            title: '',
            description: '',
            display_order: String(nextModuleOrder),
        });
        setModuleDialogOpen(true);
    }

    function openEditModuleDialog(module: ModuleSummary) {
        setEditingModule(module);
        moduleForm.clearErrors();
        moduleForm.setData({
            title: module.title,
            description: module.description ?? '',
            display_order: String(module.displayOrder),
        });
        setModuleDialogOpen(true);
    }

    function submitModule(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => setModuleDialogOpen(false),
        };

        if (editingModule) {
            moduleForm.patch(
                moduleUpdate({
                    course: course.id,
                    module: editingModule.id,
                }).url,
                options,
            );

            return;
        }

        moduleForm.post(moduleStore(course.id).url, options);
    }

    function archiveCourse() {
        router.post(
            coursesArchive(course.id).url,
            { confirm_archive: true },
            {
                preserveScroll: true,
                onFinish: () => setArchiveOpen(false),
            },
        );
    }

    function publishCourse() {
        setPublishing(true);
        setPublishError(null);

        router.post(
            coursesPublish(course.id).url,
            { confirm_publish: true },
            {
                preserveScroll: true,
                onError: (errors) =>
                    setPublishError(
                        Object.values(errors).find(Boolean) ??
                            t('dialogs.publish_description'),
                    ),
                onFinish: () => setPublishing(false),
                onSuccess: () => setPublishOpen(false),
            },
        );
    }

    function resetLessonFilters() {
        setLessonFilters({
            q: '',
            moduleId: ALL_FILTER,
            status: ALL_FILTER,
            type: ALL_FILTER,
        });
    }

    return (
        <>
            <Head title={course.title} />
            <div className="@container/main flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-4xl space-y-3">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {t('badge')}
                            </Badge>
                            <LmsStatusBadge status={course.status} />
                        </div>
                        <div className="space-y-2">
                            <h1 className="text-2xl font-semibold tracking-normal">
                                {course.title}
                            </h1>
                            <p className="text-sm leading-6 text-muted-foreground">
                                {course.subtitle ?? t('fallback_description')}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <MetadataBadge
                                label={t('metadata.language')}
                                value={
                                    course.language
                                        ? course.language.toUpperCase()
                                        : t('metadata.empty')
                                }
                            />
                            <MetadataBadge
                                label={t('metadata.difficulty')}
                                value={
                                    course.difficulty
                                        ? humanizeKey(course.difficulty)
                                        : t('metadata.empty')
                                }
                            />
                            <MetadataBadge
                                label={t('metadata.updated_at')}
                                value={dates.dateTime(course.updatedAt)}
                            />
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {can.updateThisCourse ? (
                            <Button asChild variant="outline">
                                <Link href={coursesEdit(course.id)}>
                                    <Pencil className="size-4" />
                                    {t('actions.edit')}
                                </Link>
                            </Button>
                        ) : null}
                        {can.publishThisCourse ? (
                            <Button
                                type="button"
                                onClick={() => {
                                    setPublishError(null);
                                    setPublishOpen(true);
                                }}
                            >
                                <Rocket className="size-4" />
                                {t('actions.publish')}
                            </Button>
                        ) : null}
                        {can.archiveThisCourse ? (
                            <Button
                                type="button"
                                variant="destructive"
                                onClick={() => setArchiveOpen(true)}
                            >
                                <Archive className="size-4" />
                                {t('actions.archive')}
                            </Button>
                        ) : null}
                    </div>
                </div>

                <div className="grid gap-2 sm:grid-cols-3">
                    <Metric
                        label={t('metrics.modules')}
                        value={course.modulesCount}
                        icon={<Layers3 className="size-4" />}
                    />
                    <Metric
                        label={t('metrics.lessons')}
                        value={course.lessonsCount}
                        icon={<BookOpenCheck className="size-4" />}
                    />
                    <Metric
                        label={t('metrics.revisions')}
                        value={course.revisionsCount}
                        icon={<Rocket className="size-4" />}
                    />
                </div>

                <div className="grid gap-3 lg:grid-cols-3">
                    <AuthoringAction
                        icon={<Layers3 className="size-4" />}
                        title={t('workflow.modules_title')}
                        description={t('workflow.modules_description')}
                        action={
                            can.createModule ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={openCreateModuleDialog}
                                >
                                    <Plus className="size-4" />
                                    {t('actions.add_module')}
                                </Button>
                            ) : null
                        }
                    />
                    <AuthoringAction
                        icon={<BookOpenCheck className="size-4" />}
                        title={t('workflow.lessons_title')}
                        description={t('workflow.lessons_description')}
                        action={
                            can.createLesson && course.modules.length > 0 ? (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={lessonCreate(course.id)}>
                                        <ListPlus className="size-4" />
                                        {t('actions.add_lesson')}
                                    </Link>
                                </Button>
                            ) : (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled
                                >
                                    <ListPlus className="size-4" />
                                    {t('workflow.lessons_blocked')}
                                </Button>
                            )
                        }
                    />
                    <AuthoringAction
                        icon={<Rocket className="size-4" />}
                        title={t('workflow.publish_title')}
                        description={t('workflow.publish_description')}
                        action={
                            can.publishThisCourse ? (
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() => {
                                        setPublishError(null);
                                        setPublishOpen(true);
                                    }}
                                >
                                    <Rocket className="size-4" />
                                    {t('actions.publish')}
                                </Button>
                            ) : null
                        }
                    />
                </div>

                <Tabs defaultValue="structure" className="gap-4">
                    <div className="overflow-x-auto">
                        <TabsList className="min-w-max rounded-lg">
                            <TabsTrigger value="structure">
                                {t('tabs.structure', {
                                    count: course.modulesCount,
                                })}
                            </TabsTrigger>
                            <TabsTrigger value="lessons">
                                {t('tabs.lessons', {
                                    count: course.lessonsCount,
                                })}
                            </TabsTrigger>
                            <TabsTrigger value="revisions">
                                {t('tabs.revisions', {
                                    count: course.revisionsCount,
                                })}
                            </TabsTrigger>
                            <TabsTrigger value="metadata">
                                {t('tabs.metadata')}
                            </TabsTrigger>
                        </TabsList>
                    </div>

                    <TabsContent value="structure" className="space-y-4">
                        <SectionHeader
                            title={t('structure.title')}
                            description={t('structure.description')}
                            action={
                                can.createModule ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={openCreateModuleDialog}
                                    >
                                        <Plus className="size-4" />
                                        {t('actions.add_module')}
                                    </Button>
                                ) : null
                            }
                        />
                        {modules.length === 0 ? (
                            <LmsEmptyState
                                size="compact"
                                title={t('empty.modules_title')}
                                description={t('empty.modules_description')}
                                action={
                                    can.createModule ? (
                                        <Button
                                            type="button"
                                            onClick={openCreateModuleDialog}
                                        >
                                            <Plus className="size-4" />
                                            {t('actions.add_module')}
                                        </Button>
                                    ) : null
                                }
                            />
                        ) : (
                            <div className="grid gap-3 lg:grid-cols-2">
                                {modules.map((module) => (
                                    <ModuleCard
                                        key={module.id}
                                        courseId={course.id}
                                        module={module}
                                        canCreateLesson={can.createLesson}
                                        onEdit={openEditModuleDialog}
                                    />
                                ))}
                            </div>
                        )}
                    </TabsContent>

                    <TabsContent value="lessons" className="space-y-4">
                        <div className="rounded-lg border bg-card/70 p-3">
                            <div className="flex flex-col gap-3 xl:flex-row xl:items-center">
                                <div className="relative min-w-0 flex-1">
                                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        value={lessonFilters.q}
                                        onChange={(event) =>
                                            setLessonFilters((current) => ({
                                                ...current,
                                                q: event.target.value,
                                            }))
                                        }
                                        className="h-9 pl-9"
                                        placeholder={t(
                                            'filters.search_lessons',
                                        )}
                                        aria-label={t('filters.search_lessons')}
                                    />
                                </div>

                                <div className="grid grid-cols-2 gap-2 lg:grid-cols-4 xl:flex xl:items-center">
                                    <FilterSelect
                                        value={lessonFilters.moduleId}
                                        options={[
                                            {
                                                value: ALL_FILTER,
                                                label: t('filters.all_modules'),
                                            },
                                            ...course.modules.map((module) => ({
                                                value: module.id,
                                                label: module.title,
                                            })),
                                        ]}
                                        onChange={(moduleId) =>
                                            setLessonFilters((current) => ({
                                                ...current,
                                                moduleId,
                                            }))
                                        }
                                    />
                                    <FilterSelect
                                        value={lessonFilters.type}
                                        options={[
                                            {
                                                value: ALL_FILTER,
                                                label: t('filters.all_types'),
                                            },
                                            ...lessonTypeOptions.map(
                                                (lessonType) => ({
                                                    value: lessonType,
                                                    label: humanizeKey(
                                                        lessonType,
                                                    ),
                                                }),
                                            ),
                                        ]}
                                        onChange={(type) =>
                                            setLessonFilters((current) => ({
                                                ...current,
                                                type,
                                            }))
                                        }
                                    />
                                    <FilterSelect
                                        value={lessonFilters.status}
                                        options={[
                                            {
                                                value: ALL_FILTER,
                                                label: t(
                                                    'filters.all_statuses',
                                                ),
                                            },
                                            ...lessonStatusOptions.map(
                                                (status) => ({
                                                    value: status,
                                                    label: humanizeKey(status),
                                                }),
                                            ),
                                        ]}
                                        onChange={(status) =>
                                            setLessonFilters((current) => ({
                                                ...current,
                                                status,
                                            }))
                                        }
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={resetLessonFilters}
                                        disabled={!hasLessonFilters}
                                    >
                                        <RotateCcw className="size-4" />
                                        {t('actions.reset')}
                                    </Button>
                                </div>
                            </div>
                            <div className="mt-2 flex items-center gap-2 text-xs text-muted-foreground">
                                <Filter className="size-3.5" />
                                {resultLabel}
                            </div>
                        </div>

                        {course.lessons.length === 0 ? (
                            <LmsEmptyState
                                size="compact"
                                title={t('empty.lessons_title')}
                                description={t('empty.lessons_description')}
                                action={
                                    can.createLesson &&
                                    course.modules.length > 0 ? (
                                        <Button asChild>
                                            <Link
                                                href={lessonCreate(course.id)}
                                            >
                                                <ListPlus className="size-4" />
                                                {t('actions.add_lesson')}
                                            </Link>
                                        </Button>
                                    ) : can.createModule ? (
                                        <Button
                                            type="button"
                                            onClick={openCreateModuleDialog}
                                        >
                                            <Plus className="size-4" />
                                            {t('actions.add_module')}
                                        </Button>
                                    ) : null
                                }
                            />
                        ) : visibleLessons.length === 0 ? (
                            <LmsEmptyState
                                size="compact"
                                title={t('filters.no_results')}
                                description={t('empty.lessons_description')}
                                action={
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={resetLessonFilters}
                                    >
                                        <RotateCcw className="size-4" />
                                        {t('actions.reset')}
                                    </Button>
                                }
                            />
                        ) : (
                            <LessonTable
                                courseId={course.id}
                                lessons={visibleLessons}
                                moduleTitleById={moduleTitleById}
                            />
                        )}
                    </TabsContent>

                    <TabsContent value="revisions" className="space-y-4">
                        <SectionHeader
                            title={t('panels.revision_history')}
                            description={t('revisions.description')}
                        />
                        <RevisionList revisions={course.revisions} />
                    </TabsContent>

                    <TabsContent value="metadata" className="space-y-4">
                        <SectionHeader
                            title={t('panels.metadata')}
                            description={t('metadata.description')}
                        />
                        <dl className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <Meta
                                label={t('metadata.slug')}
                                value={course.slug}
                            />
                            <Meta
                                label={t('metadata.language')}
                                value={course.language ?? t('metadata.empty')}
                            />
                            <Meta
                                label={t('metadata.difficulty')}
                                value={course.difficulty ?? t('metadata.empty')}
                            />
                            <Meta
                                label={t('metadata.duration')}
                                value={
                                    course.estimatedDurationMinutes
                                        ? t('metadata.minutes', {
                                              count: course.estimatedDurationMinutes,
                                          })
                                        : t('metadata.empty')
                                }
                            />
                            <Meta
                                label={t('metadata.published_at')}
                                value={dates.dateTime(course.publishedAt)}
                            />
                            <Meta
                                label={t('metadata.updated_at')}
                                value={dates.dateTime(course.updatedAt)}
                            />
                            <Meta
                                label={t('metadata.cover_media')}
                                value={
                                    course.coverMedia?.title ??
                                    course.coverMedia?.mimeType ??
                                    t('metadata.empty')
                                }
                            />
                        </dl>
                    </TabsContent>
                </Tabs>
            </div>

            <LmsConfirmDialog
                open={publishOpen}
                title={t('dialogs.publish_title')}
                description={
                    publishError
                        ? `${t('dialogs.publish_description')} ${publishError}`
                        : t('dialogs.publish_description')
                }
                confirmLabel={t('dialogs.publish_confirm')}
                onConfirm={publishCourse}
                onOpenChange={setPublishOpen}
                processing={publishing}
            />

            <LmsConfirmDialog
                open={archiveOpen}
                destructive
                title={t('dialogs.archive_title')}
                description={t('dialogs.archive_description')}
                confirmLabel={t('dialogs.archive_confirm')}
                onConfirm={archiveCourse}
                onOpenChange={setArchiveOpen}
            />

            <Dialog open={moduleDialogOpen} onOpenChange={setModuleDialogOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editingModule
                                ? t('module_form.edit_title')
                                : t('module_form.create_title')}
                        </DialogTitle>
                        <DialogDescription>
                            {t('module_form.description')}
                        </DialogDescription>
                    </DialogHeader>

                    <form className="space-y-4" onSubmit={submitModule}>
                        <div className="space-y-2">
                            <label
                                htmlFor="module-title"
                                className="text-sm font-medium"
                            >
                                {t('module_form.title')}
                            </label>
                            <Input
                                id="module-title"
                                value={moduleForm.data.title}
                                onChange={(event) =>
                                    moduleForm.setData(
                                        'title',
                                        event.target.value,
                                    )
                                }
                                placeholder={t('module_form.title_placeholder')}
                                aria-invalid={Boolean(moduleForm.errors.title)}
                            />
                            {moduleForm.errors.title ? (
                                <p className="text-sm text-destructive">
                                    {moduleForm.errors.title}
                                </p>
                            ) : null}
                        </div>

                        <div className="space-y-2">
                            <label
                                htmlFor="module-description"
                                className="text-sm font-medium"
                            >
                                {t('module_form.module_description')}
                            </label>
                            <Textarea
                                id="module-description"
                                value={moduleForm.data.description}
                                onChange={(event) =>
                                    moduleForm.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                placeholder={t(
                                    'module_form.description_placeholder',
                                )}
                                className="min-h-24"
                                aria-invalid={Boolean(
                                    moduleForm.errors.description,
                                )}
                            />
                            {moduleForm.errors.description ? (
                                <p className="text-sm text-destructive">
                                    {moduleForm.errors.description}
                                </p>
                            ) : null}
                        </div>

                        <div className="space-y-2">
                            <label
                                htmlFor="module-display-order"
                                className="text-sm font-medium"
                            >
                                {t('module_form.display_order')}
                            </label>
                            <Input
                                id="module-display-order"
                                type="number"
                                min="0"
                                value={moduleForm.data.display_order}
                                onChange={(event) =>
                                    moduleForm.setData(
                                        'display_order',
                                        event.target.value,
                                    )
                                }
                                aria-invalid={Boolean(
                                    moduleForm.errors.display_order,
                                )}
                            />
                            {moduleForm.errors.display_order ? (
                                <p className="text-sm text-destructive">
                                    {moduleForm.errors.display_order}
                                </p>
                            ) : null}
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setModuleDialogOpen(false)}
                            >
                                {t('module_form.cancel')}
                            </Button>
                            <Button
                                type="submit"
                                disabled={moduleForm.processing}
                            >
                                {editingModule
                                    ? t('module_form.submit_update')
                                    : t('module_form.submit_create')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function buildModuleSummaries(
    modules: CourseModuleSummary[],
    lessons: LessonSummary[],
): ModuleSummary[] {
    const lessonsByModule = new Map<string, LessonSummary[]>();

    lessons.forEach((lesson) => {
        const current = lessonsByModule.get(lesson.moduleId) ?? [];

        current.push(lesson);
        lessonsByModule.set(lesson.moduleId, current);
    });

    return modules.map((module) => ({
        ...module,
        lessons: lessonsByModule.get(module.id) ?? [],
    }));
}

function filterLessons(lessons: LessonSummary[], filters: LessonFilters) {
    const query = filters.q.trim().toLowerCase();

    return lessons.filter((lesson) => {
        const matchesQuery =
            query === '' ||
            lesson.title.toLowerCase().includes(query) ||
            lesson.slug.toLowerCase().includes(query);
        const matchesModule =
            filters.moduleId === ALL_FILTER ||
            lesson.moduleId === filters.moduleId;
        const matchesType =
            filters.type === ALL_FILTER || lesson.lessonType === filters.type;
        const matchesStatus =
            filters.status === ALL_FILTER || lesson.status === filters.status;

        return matchesQuery && matchesModule && matchesType && matchesStatus;
    });
}

function uniqueSorted(values: string[]) {
    return Array.from(new Set(values.filter(Boolean))).sort((first, second) =>
        first.localeCompare(second),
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
                <span className="truncate">{label}</span>
            </div>
            <div className="text-base font-semibold">{value}</div>
        </div>
    );
}

function MetadataBadge({ label, value }: { label: string; value: string }) {
    return (
        <span className="inline-flex max-w-full items-center gap-1 rounded-md border bg-background px-2 py-1 text-xs">
            <span className="text-muted-foreground">{label}</span>
            <span className="min-w-0 truncate font-medium">{value}</span>
        </span>
    );
}

function SectionHeader({
    action,
    description,
    title,
}: {
    action?: ReactNode;
    description: string;
    title: string;
}) {
    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div className="max-w-3xl space-y-1">
                <h2 className="text-base font-semibold">{title}</h2>
                <p className="text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
            </div>
            {action ? <div className="shrink-0">{action}</div> : null}
        </div>
    );
}

function AuthoringAction({
    action,
    description,
    icon,
    title,
}: {
    action: ReactNode;
    description: string;
    icon: ReactNode;
    title: string;
}) {
    return (
        <section className="flex items-start justify-between gap-3 rounded-lg border bg-background p-3">
            <div className="flex min-w-0 gap-3">
                <span className="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                    {icon}
                </span>
                <div className="min-w-0 space-y-1">
                    <h2 className="text-sm font-medium">{title}</h2>
                    <p className="text-sm leading-5 text-muted-foreground">
                        {description}
                    </p>
                </div>
            </div>
            {action ? <div className="shrink-0">{action}</div> : null}
        </section>
    );
}

function ModuleCard({
    canCreateLesson,
    courseId,
    module,
    onEdit,
}: {
    canCreateLesson: boolean;
    courseId: string;
    module: ModuleSummary;
    onEdit: (module: ModuleSummary) => void;
}) {
    const { t } = useTranslation();
    const previewLessons = module.lessons.slice(0, MODULE_LESSON_PREVIEW_LIMIT);
    const remainingLessons = module.lessons.length - previewLessons.length;

    return (
        <article className="rounded-lg border bg-background p-4">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0 space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h3 className="truncate font-medium">{module.title}</h3>
                        <LmsStatusBadge status={module.status} />
                    </div>
                    {module.description ? (
                        <p className="line-clamp-2 text-sm text-muted-foreground">
                            {module.description}
                        </p>
                    ) : null}
                </div>
                <div className="flex shrink-0 items-center gap-2">
                    <Badge variant="outline" className="rounded-md">
                        {t('structure.order', { order: module.displayOrder })}
                    </Badge>
                    {module.can.update ? (
                        <Button
                            type="button"
                            variant="outline"
                            size="icon-sm"
                            onClick={() => onEdit(module)}
                        >
                            <Pencil className="size-4" />
                            <span className="sr-only">
                                {t('actions.edit_module')}
                            </span>
                        </Button>
                    ) : null}
                </div>
            </div>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                <Badge variant="secondary" className="rounded-md">
                    {t('structure.lesson_count', {
                        count: module.lessons.length,
                    })}
                </Badge>
                {canCreateLesson ? (
                    <Button asChild variant="outline" size="sm">
                        <Link
                            href={lessonCreate(courseId, {
                                query: { module_id: module.id },
                            })}
                        >
                            <ListPlus className="size-4" />
                            {t('actions.add_lesson')}
                        </Link>
                    </Button>
                ) : null}
            </div>

            {previewLessons.length === 0 ? (
                <div className="mt-4 rounded-md border border-dashed p-3 text-sm text-muted-foreground">
                    {t('structure.no_lessons')}
                </div>
            ) : (
                <div className="mt-4 space-y-2">
                    {previewLessons.map((lesson) => (
                        <div
                            key={lesson.id}
                            className="flex items-center justify-between gap-3 rounded-md bg-muted/40 px-3 py-2"
                        >
                            <div className="min-w-0">
                                {lesson.can.view ? (
                                    <Link
                                        href={lessonPreview({
                                            course: courseId,
                                            lesson: lesson.id,
                                        })}
                                        className="block truncate text-sm font-medium hover:underline"
                                    >
                                        {lesson.title}
                                    </Link>
                                ) : (
                                    <div className="truncate text-sm font-medium">
                                        {lesson.title}
                                    </div>
                                )}
                                <div className="truncate text-xs text-muted-foreground">
                                    {humanizeKey(lesson.lessonType)}
                                </div>
                            </div>
                            <LmsStatusBadge status={lesson.status} />
                        </div>
                    ))}
                    {remainingLessons > 0 ? (
                        <div className="text-xs text-muted-foreground">
                            {t('structure.more_lessons', {
                                count: remainingLessons,
                            })}
                        </div>
                    ) : null}
                </div>
            )}
        </article>
    );
}

function FilterSelect({
    onChange,
    options,
    value,
}: {
    onChange: (value: string) => void;
    options: Array<{ value: string; label: string }>;
    value: string;
}) {
    return (
        <Select
            value={value}
            onValueChange={(next) => onChange(next ?? ALL_FILTER)}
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

function LessonTable({
    courseId,
    lessons,
    moduleTitleById,
}: {
    courseId: string;
    lessons: LessonSummary[];
    moduleTitleById: Map<string, string>;
}) {
    const { t } = useTranslation();

    return (
        <LmsTableShell className="overflow-x-auto">
            <TableHeader className="sticky top-0 z-10 bg-muted">
                <TableRow>
                    <TableHead>{t('table.title')}</TableHead>
                    <TableHead>{t('table.module')}</TableHead>
                    <TableHead>{t('table.type')}</TableHead>
                    <TableHead>{t('table.status')}</TableHead>
                    <TableHead>{t('table.order')}</TableHead>
                    <TableHead className="text-right">
                        {t('table.actions')}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {lessons.map((lesson) => (
                    <TableRow key={lesson.id}>
                        <TableCell className="min-w-96">
                            <div className="flex min-w-0 items-start gap-3">
                                <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                                    <BookOpenCheck className="size-4" />
                                </span>
                                <div className="min-w-0">
                                    {lesson.can.view ? (
                                        <Link
                                            href={lessonPreview({
                                                course: courseId,
                                                lesson: lesson.id,
                                            })}
                                            className="block truncate font-medium hover:underline"
                                        >
                                            {lesson.title}
                                        </Link>
                                    ) : (
                                        <div className="truncate font-medium">
                                            {lesson.title}
                                        </div>
                                    )}
                                    <div className="truncate text-xs text-muted-foreground">
                                        {lesson.slug}
                                    </div>
                                </div>
                            </div>
                        </TableCell>
                        <TableCell className="min-w-52 text-sm">
                            {moduleTitleById.get(lesson.moduleId) ??
                                t('metadata.empty')}
                        </TableCell>
                        <TableCell className="min-w-32 text-sm">
                            {humanizeKey(lesson.lessonType)}
                        </TableCell>
                        <TableCell>
                            <LmsStatusBadge status={lesson.status} />
                        </TableCell>
                        <TableCell className="text-sm text-muted-foreground">
                            {lesson.displayOrder}
                        </TableCell>
                        <TableCell>
                            <div className="flex justify-end">
                                <LessonActionsMenu
                                    courseId={courseId}
                                    lesson={lesson}
                                />
                            </div>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </LmsTableShell>
    );
}

function LessonActionsMenu({
    courseId,
    lesson,
}: {
    courseId: string;
    lesson: LessonSummary;
}) {
    const { t } = useTranslation();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button type="button" variant="outline" size="icon-sm">
                    <MoreHorizontal className="size-4" />
                    <span className="sr-only">{t('table.actions')}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {lesson.can.view ? (
                    <DropdownMenuItem asChild>
                        <Link
                            href={lessonPreview({
                                course: courseId,
                                lesson: lesson.id,
                            })}
                        >
                            <Eye className="size-4" />
                            {t('actions.preview')}
                        </Link>
                    </DropdownMenuItem>
                ) : null}
                {lesson.can.update ? (
                    <DropdownMenuItem asChild>
                        <Link
                            href={lessonEdit({
                                course: courseId,
                                lesson: lesson.id,
                            })}
                        >
                            <Pencil className="size-4" />
                            {t('actions.edit')}
                        </Link>
                    </DropdownMenuItem>
                ) : null}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function RevisionList({ revisions }: { revisions: CourseRevisionSummary[] }) {
    const { t } = useTranslation();

    if (revisions.length === 0) {
        return (
            <LmsEmptyState
                size="compact"
                title={t('empty.revisions_title')}
                description={t('empty.revisions_description')}
            />
        );
    }

    return (
        <div className="grid gap-3 lg:grid-cols-2">
            {revisions.map((revision) => (
                <article
                    key={revision.id}
                    className="rounded-lg border bg-background p-4"
                >
                    <div className="flex items-start justify-between gap-3">
                        <div className="min-w-0">
                            <div className="font-medium">
                                {t('metadata.revision', {
                                    revision: revision.revisionNo,
                                })}
                            </div>
                            <div className="mt-1 line-clamp-2 text-sm text-muted-foreground">
                                {revision.title}
                            </div>
                        </div>
                        <LmsStatusBadge status={revision.status} />
                    </div>
                    {revision.publishedAt ? (
                        <div className="mt-3 flex items-center gap-2 text-xs text-muted-foreground">
                            <FileClock className="size-3.5" />
                            {revision.publishedAt}
                        </div>
                    ) : null}
                </article>
            ))}
        </div>
    );
}

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="min-w-0 rounded-lg border bg-background p-3">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-1 text-sm font-medium break-words">{value}</dd>
        </div>
    );
}

function humanizeKey(value: string) {
    return value
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
    {
        title: 'Courses',
        href: coursesIndex(),
    },
];

CourseShow.layout = {
    breadcrumbs,
};
