<?php

namespace Modules\LMS\Services\Content;

use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Lang;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\Lesson;

class CoursePageService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @param  array{q: string, status: string, language: string, difficulty: string, perPage: int}  $filters
     * @return array<string, mixed>
     */
    public function indexPage(User $actor, array $filters): array
    {
        $paginator = $this->filteredQuery($filters)
            ->with('coverMedia:id,title,mime_type,asset_type')
            ->withCount(['modules', 'lessons', 'revisions'])
            ->latest('updated_at')
            ->paginate($filters['perPage'])
            ->withQueryString();

        return [
            'courses' => $this->serializePaginator($paginator, $actor),
            'filters' => $filters,
            'options' => $this->options(),
            'stats' => $this->stats(),
            'can' => $this->pagePermissions($actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function showPage(User $actor, Course $course): array
    {
        $this->ensureSameCompany($course);

        $course->load([
            'coverMedia:id,title,mime_type,asset_type',
            'modules' => fn ($query) => $query->orderBy('display_order')->orderBy('title'),
            'lessons' => fn ($query) => $query->orderBy('display_order')->orderBy('title'),
            'revisions' => fn ($query) => $query->orderByDesc('revision_no'),
        ])->loadCount(['modules', 'lessons', 'revisions']);

        return [
            'course' => $this->serializeCourseDetail($course, $actor),
            'options' => $this->options(),
            'can' => [
                ...$this->pagePermissions($actor),
                'updateThisCourse' => $actor->can('update', $course),
                'publishThisCourse' => $actor->can('publish', $course),
                'archiveThisCourse' => $actor->can('archive', $course),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function createPage(User $actor): array
    {
        return [
            'defaults' => $this->defaults(),
            'options' => $this->options(),
            'can' => $this->pagePermissions($actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function editPage(User $actor, Course $course): array
    {
        $this->ensureSameCompany($course);

        $course->loadCount(['modules', 'lessons', 'revisions']);

        return [
            'course' => $this->serializeCourseSummary($course, $actor),
            'defaults' => $this->formDefaults($course),
            'options' => $this->options(),
            'can' => [
                ...$this->pagePermissions($actor),
                'updateThisCourse' => $actor->can('update', $course),
                'archiveThisCourse' => $actor->can('archive', $course),
            ],
        ];
    }

    /**
     * @param  array{q: string, status: string, language: string, difficulty: string, perPage: int}  $filters
     * @return Builder<Course>
     */
    private function filteredQuery(array $filters): Builder
    {
        return Course::query()
            ->forCurrentCompany()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $query->where(function (Builder $query) use ($filters): void {
                    $query
                        ->where('title', 'like', "%{$filters['q']}%")
                        ->orWhere('slug', 'like', "%{$filters['q']}%")
                        ->orWhere('subtitle', 'like', "%{$filters['q']}%");
                });
            })
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['language'] !== 'all', fn (Builder $query) => $query->where('language', $filters['language']))
            ->when($filters['difficulty'] !== 'all', fn (Builder $query) => $query->where('difficulty', $filters['difficulty']));
    }

    /**
     * @return array{total: int, draft: int, published: int, archived: int}
     */
    private function stats(): array
    {
        $query = Course::query()->forCurrentCompany();

        return [
            'total' => (clone $query)->count(),
            'draft' => (clone $query)->where('status', ContentStatus::Draft->value)->count(),
            'published' => (clone $query)->where('status', ContentStatus::Published->value)->count(),
            'archived' => (clone $query)->where('status', ContentStatus::Archived->value)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'title' => '',
            'slug' => '',
            'subtitle' => '',
            'description' => '',
            'language' => 'ja',
            'difficulty' => 'n5',
            'estimated_duration_minutes' => '',
            'cover_media_id' => '',
            'cover_image' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formDefaults(Course $course): array
    {
        return [
            'title' => $course->title,
            'slug' => $course->slug,
            'subtitle' => $course->subtitle ?? '',
            'description' => $course->description ?? '',
            'language' => $course->language ?? 'ja',
            'difficulty' => $course->difficulty ?? '',
            'estimated_duration_minutes' => $course->estimated_duration_minutes === null
                ? ''
                : (string) $course->estimated_duration_minutes,
            'cover_media_id' => $course->cover_media_id ?? '',
            'cover_image' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'statuses' => collect(ContentStatus::cases())
                ->map(fn (ContentStatus $status): array => [
                    'value' => $status->value,
                    'label' => str($status->value)->replace('_', ' ')->title()->toString(),
                ])
                ->values()
                ->all(),
            'lessonTypes' => collect(LessonType::cases())
                ->map(fn (LessonType $type): array => [
                    'value' => $type->value,
                    'label' => str($type->value)->replace('_', ' ')->title()->toString(),
                ])
                ->values()
                ->all(),
            'languages' => $this->languageOptions(),
            'difficulties' => $this->distinctCourseOptions('difficulty'),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function languageOptions(): array
    {
        $values = collect(['ja', 'en', 'vi'])
            ->merge(Course::query()
                ->forCurrentCompany()
                ->whereNotNull('language')
                ->where('language', '!=', '')
                ->distinct()
                ->orderBy('language')
                ->pluck('language'))
            ->unique()
            ->values();

        return array_values($values
            ->map(fn (string $value): array => [
                'value' => $value,
                'label' => $this->languageLabel($value),
            ])
            ->all());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function distinctCourseOptions(string $column): array
    {
        $defaults = match ($column) {
            'language' => ['ja', 'en', 'vi'],
            'difficulty' => ['beginner', 'intermediate', 'advanced', 'n5', 'n4', 'n3', 'n2', 'n1'],
            default => [],
        };

        $values = collect($defaults)
            ->merge(Course::query()
                ->forCurrentCompany()
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->distinct()
                ->orderBy($column)
                ->pluck($column))
            ->unique()
            ->values();

        return array_values($values
            ->map(fn (string $value): array => [
                'value' => $value,
                'label' => str($value)->replace(['_', '-'], ' ')->title()->toString(),
            ])
            ->all());
    }

    private function languageLabel(string $language): string
    {
        $key = "lms::courses/index.language_options.{$language}";

        if (Lang::has($key)) {
            return (string) __($key);
        }

        return str($language)->replace(['_', '-'], ' ')->upper()->toString();
    }

    /**
     * @return array<string, bool>
     */
    private function pagePermissions(User $actor): array
    {
        return [
            'viewCourses' => $actor->can('viewAny', Course::class),
            'createCourse' => $actor->can('create', Course::class),
            'createModule' => $actor->can('create', CourseModule::class),
            'createLesson' => $actor->can('create', Lesson::class),
            'createRevision' => $actor->can('create', CourseRevision::class),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, Course>  $paginator
     * @return array<string, mixed>
     */
    private function serializePaginator(LengthAwarePaginator $paginator, User $actor): array
    {
        return [
            'data' => $paginator->getCollection()
                ->map(fn (Course $course): array => $this->serializeCourseSummary($course, $actor))
                ->values()
                ->all(),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
            'links' => [
                'previous' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCourseSummary(Course $course, User $actor): array
    {
        return [
            'id' => $course->id,
            'title' => $course->title,
            'slug' => $course->slug,
            'subtitle' => $course->subtitle,
            'language' => $course->language,
            'difficulty' => $course->difficulty,
            'estimatedDurationMinutes' => $course->estimated_duration_minutes,
            'status' => $this->enumValue($course->status),
            'modulesCount' => $this->countAttribute($course, 'modules_count'),
            'lessonsCount' => $this->countAttribute($course, 'lessons_count'),
            'revisionsCount' => $this->countAttribute($course, 'revisions_count'),
            'publishedAt' => $this->dates->iso($course->published_at),
            'updatedAt' => $this->dates->iso($course->updated_at),
            'can' => [
                'view' => $actor->can('view', $course),
                'update' => $actor->can('update', $course),
                'publish' => $actor->can('publish', $course),
                'archive' => $actor->can('archive', $course),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCourseDetail(Course $course, User $actor): array
    {
        return [
            ...$this->serializeCourseSummary($course, $actor),
            'description' => $course->description,
            'coverMedia' => $course->coverMedia === null ? null : [
                'id' => $course->coverMedia->id,
                'title' => $course->coverMedia->title,
                'mimeType' => $course->coverMedia->mime_type,
                'assetType' => $course->coverMedia->asset_type,
            ],
            'modules' => $course->modules
                ->map(fn (CourseModule $module): array => $this->serializeModule($module, $actor))
                ->values()
                ->all(),
            'lessons' => $course->lessons
                ->map(fn (Lesson $lesson): array => $this->serializeLesson($lesson, $actor))
                ->values()
                ->all(),
            'revisions' => $course->revisions
                ->map(fn (CourseRevision $revision): array => $this->serializeRevision($revision, $actor))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeModule(CourseModule $module, User $actor): array
    {
        return [
            'id' => $module->id,
            'title' => $module->title,
            'description' => $module->description,
            'displayOrder' => $module->display_order,
            'status' => $this->enumValue($module->status),
            'can' => [
                'view' => $actor->can('view', $module),
                'update' => $actor->can('update', $module),
                'archive' => $actor->can('archive', $module),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLesson(Lesson $lesson, User $actor): array
    {
        return [
            'id' => $lesson->id,
            'moduleId' => $lesson->module_id,
            'title' => $lesson->title,
            'slug' => $lesson->slug,
            'lessonType' => $this->enumValue($lesson->lesson_type),
            'displayOrder' => $lesson->display_order,
            'estimatedDurationMinutes' => $lesson->estimated_duration_minutes,
            'isFreePreview' => $lesson->is_free_preview,
            'status' => $this->enumValue($lesson->status),
            'can' => [
                'view' => $actor->can('view', $lesson),
                'update' => $actor->can('update', $lesson),
                'archive' => $actor->can('archive', $lesson),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeRevision(CourseRevision $revision, User $actor): array
    {
        return [
            'id' => $revision->id,
            'revisionNo' => $revision->revision_no,
            'title' => $revision->title,
            'status' => $this->enumValue($revision->status),
            'publishedAt' => $this->dates->iso($revision->published_at),
            'can' => [
                'view' => $actor->can('view', $revision),
                'archive' => $actor->can('archive', $revision),
            ],
        ];
    }

    private function ensureSameCompany(Course $course): void
    {
        abort_unless($course->company_id === $this->companyContext->id(), 404);
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private function countAttribute(Course $course, string $attribute): int
    {
        return (int) ($course->getAttributes()[$attribute] ?? 0);
    }
}
