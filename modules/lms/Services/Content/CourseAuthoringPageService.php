<?php

namespace Modules\LMS\Services\Content;

use BackedEnum;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\ContentSeries;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\FlashcardDeckVersion;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizVersion;

class CourseAuthoringPageService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    /**
     * @return array<string, mixed>
     */
    public function createLessonPage(User $actor, Course $course, ?string $preferredModuleId = null): array
    {
        $this->ensureSameCompany($course);

        return [
            'course' => $this->courseSummary($course),
            'defaults' => $this->lessonDefaults(
                moduleId: $this->preferredModuleId($course, $preferredModuleId),
            ),
            'options' => $this->lessonOptions($course),
            'can' => [
                'createLesson' => $actor->can('create', Lesson::class),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function editLessonPage(User $actor, Course $course, Lesson $lesson): array
    {
        $this->ensureSameCompany($course);
        $this->ensureLessonBelongsToCourse($course, $lesson);
        $lesson->load(['textContent', 'embedContent', 'flashcardBinding', 'slideshowBinding', 'quizBinding']);

        return [
            'course' => $this->courseSummary($course),
            'lesson' => $this->lessonSummary($lesson),
            'defaults' => $this->lessonDefaults($lesson),
            'options' => $this->lessonOptions($course),
            'can' => [
                'updateLesson' => $actor->can('update', $lesson),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function previewLessonPage(User $actor, Course $course, Lesson $lesson): array
    {
        $this->ensureSameCompany($course);
        $this->ensureLessonBelongsToCourse($course, $lesson);
        $lesson->load(['textContent', 'embedContent', 'flashcardBinding', 'slideshowBinding', 'quizBinding']);

        return [
            'course' => $this->courseSummary($course),
            'lesson' => [
                ...$this->lessonSummary($lesson),
                'content' => $this->lessonContent($lesson),
            ],
            'can' => [
                'viewLesson' => $actor->can('view', $lesson),
                'updateLesson' => $actor->can('update', $lesson),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function courseSummary(Course $course): array
    {
        return [
            'id' => $course->id,
            'title' => $course->title,
            'slug' => $course->slug,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonSummary(Lesson $lesson): array
    {
        return [
            'id' => $lesson->id,
            'moduleId' => $lesson->module_id,
            'title' => $lesson->title,
            'slug' => $lesson->slug,
            'lessonType' => $this->enumValue($lesson->getAttribute('lesson_type')),
            'displayOrder' => $lesson->display_order,
            'estimatedDurationMinutes' => $lesson->estimated_duration_minutes,
            'isFreePreview' => $lesson->is_free_preview,
            'status' => $this->enumValue($lesson->getAttribute('status')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonDefaults(?Lesson $lesson = null, ?string $moduleId = null): array
    {
        if ($lesson === null) {
            return [
                'module_id' => $moduleId ?? '',
                'title' => '',
                'slug' => '',
                'lesson_type' => LessonType::Text->value,
                'estimated_duration_minutes' => '',
                'is_free_preview' => false,
                'display_order' => '',
                'body_md' => '',
                'embed_type' => 'video',
                'embed_url' => '',
                'embed_title' => '',
                'quiz_id' => '',
                'quiz_version_id' => '',
                'flashcard_deck_id' => '',
                'flashcard_deck_version_id' => '',
                'flashcard_snapshot_json' => [],
                'slides' => [['title' => '', 'body_md' => '']],
            ];
        }

        return [
            ...$this->lessonDefaults(),
            'module_id' => $lesson->module_id,
            'title' => $lesson->title,
            'slug' => $lesson->slug,
            'lesson_type' => $this->enumValue($lesson->getAttribute('lesson_type')),
            'estimated_duration_minutes' => $lesson->estimated_duration_minutes === null
                ? ''
                : (string) $lesson->estimated_duration_minutes,
            'is_free_preview' => $lesson->is_free_preview,
            'display_order' => (string) $lesson->display_order,
            ...$this->lessonContent($lesson),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonContent(Lesson $lesson): array
    {
        return match ($lesson->getAttribute('lesson_type')) {
            LessonType::Text => [
                'body_md' => data_get($lesson->getRelationValue('textContent'), 'body_md', ''),
            ],
            LessonType::Embed => [
                'embed_type' => data_get($lesson->getRelationValue('embedContent'), 'embed_type', 'video'),
                'embed_url' => data_get($lesson->getRelationValue('embedContent'), 'embed_url', ''),
                'embed_title' => data_get($lesson->getRelationValue('embedContent'), 'title', ''),
            ],
            LessonType::Flashcard => [
                'flashcard_deck_id' => data_get($lesson->getRelationValue('flashcardBinding'), 'flashcard_deck_id', ''),
                'flashcard_deck_version_id' => data_get($lesson->getRelationValue('flashcardBinding'), 'flashcard_deck_version_id', ''),
                'flashcard_snapshot_json' => data_get($lesson->getRelationValue('flashcardBinding'), 'flashcard_snapshot_json', []),
                'cards' => data_get($lesson->getRelationValue('flashcardBinding'), 'flashcard_snapshot_json.cards', []),
            ],
            LessonType::Slideshow => [
                'slides' => data_get($lesson->getRelationValue('slideshowBinding'), 'slides_json', []),
            ],
            LessonType::Quiz => [
                'quiz_id' => data_get($lesson->getRelationValue('quizBinding'), 'quiz_id', ''),
                'quiz_version_id' => data_get($lesson->getRelationValue('quizBinding'), 'quiz_version_id', ''),
                'quiz_snapshot_json' => data_get($lesson->getRelationValue('quizBinding'), 'quiz_snapshot_json', []),
            ],
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonOptions(Course $course): array
    {
        return [
            'lessonTypes' => collect(LessonType::cases())
                ->reject(fn (LessonType $type): bool => $type === LessonType::Slideshow)
                ->map(fn (LessonType $type): array => [
                    'value' => $type->value,
                    'label' => str($type->value)->replace('_', ' ')->title()->toString(),
                ])
                ->values()
                ->all(),
            'embedTypes' => [
                ['value' => 'video', 'label' => 'Video'],
                ['value' => 'audio', 'label' => 'Audio'],
                ['value' => 'iframe', 'label' => 'Frame / iframe'],
            ],
            'modules' => CourseModule::query()
                ->where('company_id', $course->company_id)
                ->where('course_id', $course->id)
                ->orderBy('display_order')
                ->get(['id', 'title'])
                ->map(fn (CourseModule $module): array => [
                    'value' => $module->id,
                    'label' => $module->title,
                ])
                ->values()
                ->all(),
            'quizVersions' => QuizVersion::query()
                ->where('company_id', $course->company_id)
                ->with([
                    'quiz:id,title',
                    'quiz.contentSeries' => fn ($query) => $query->orderBy('name'),
                ])
                ->latest('created_at')
                ->get(['id', 'quiz_id', 'version_no', 'snapshot_json'])
                ->map(function (QuizVersion $version): array {
                    $quiz = $version->getRelationValue('quiz');
                    $title = data_get($quiz, 'title', 'Quiz');
                    $series = $quiz instanceof Quiz ? $quiz->contentSeries : collect();

                    return [
                        'value' => $version->id,
                        'quizId' => $version->quiz_id,
                        'label' => sprintf('%s v%s', $title, $version->version_no),
                        'sourceTitle' => $title,
                        'versionNo' => $version->version_no,
                        'questionCount' => count((array) data_get($version->snapshot_json, 'items', [])),
                        'series' => $series
                            ->map(fn (ContentSeries $series): array => [
                                'value' => $series->id,
                                'label' => $series->name,
                            ])
                            ->values()
                            ->all(),
                    ];
                })
                ->values()
                ->all(),
            'flashcardDeckVersions' => FlashcardDeckVersion::query()
                ->where('company_id', $course->company_id)
                ->with('deck:id,title,status')
                ->latest('created_at')
                ->get(['id', 'deck_id', 'version_no', 'snapshot_json'])
                ->filter(fn (FlashcardDeckVersion $version): bool => data_get($version->getRelationValue('deck'), 'status') === ContentStatus::Published)
                ->map(fn (FlashcardDeckVersion $version): array => [
                    'value' => $version->id,
                    'deckId' => $version->deck_id,
                    'label' => sprintf('%s v%s', data_get($version->getRelationValue('deck'), 'title', 'Flashcards'), $version->version_no),
                    'sourceTitle' => data_get($version->getRelationValue('deck'), 'title', 'Flashcards'),
                    'versionNo' => $version->version_no,
                    'cardCount' => count((array) data_get($version->snapshot_json, 'cards', [])),
                ])
                ->values()
                ->all(),
        ];
    }

    private function ensureSameCompany(Course $course): void
    {
        abort_unless($course->company_id === $this->companyContext->id(), 404);
    }

    private function ensureLessonBelongsToCourse(Course $course, Lesson $lesson): void
    {
        abort_unless($lesson->company_id === $course->company_id && $lesson->course_id === $course->id, 404);
    }

    private function preferredModuleId(Course $course, ?string $moduleId): ?string
    {
        if (blank($moduleId)) {
            return $this->firstModuleId($course);
        }

        return CourseModule::query()
            ->where('company_id', $course->company_id)
            ->where('course_id', $course->id)
            ->where('id', $moduleId)
            ->value('id') ?? $this->firstModuleId($course);
    }

    private function firstModuleId(Course $course): ?string
    {
        return CourseModule::query()
            ->where('company_id', $course->company_id)
            ->where('course_id', $course->id)
            ->orderBy('display_order')
            ->value('id');
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
