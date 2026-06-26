<?php

namespace Modules\LMS\Services\Content;

use Illuminate\Support\Facades\DB;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\FlashcardDeckVersion;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonEmbed;
use Modules\LMS\Models\LessonFlashcardBinding;
use Modules\LMS\Models\LessonQuizBinding;
use Modules\LMS\Models\LessonSlideshowBinding;
use Modules\LMS\Models\LessonText;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizVersion;

class CourseAuthoringService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createModule(Course $course, array $attributes): CourseModule
    {
        $this->ensureSameCompany($course);

        return DB::transaction(function () use ($course, $attributes): CourseModule {
            return CourseModule::query()->create([
                ...$attributes,
                'company_id' => $course->company_id,
                'course_id' => $course->id,
                'display_order' => $attributes['display_order'] ?? $this->nextModuleOrder($course),
                'status' => ContentStatus::Draft,
            ]);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateModule(Course $course, CourseModule $module, array $attributes): CourseModule
    {
        $this->ensureSameCompany($course);
        $this->ensureModuleBelongsToCourse($course, $module);

        DB::transaction(function () use ($module, $attributes): void {
            $module->update($attributes);
        }, 3);

        return $module->refresh();
    }

    /**
     * @param  array<int, array{id: string, display_order: int}>  $modules
     */
    public function reorderModules(Course $course, array $modules): void
    {
        $this->ensureSameCompany($course);

        DB::transaction(function () use ($course, $modules): void {
            foreach ($modules as $module) {
                CourseModule::query()
                    ->where('company_id', $course->company_id)
                    ->where('course_id', $course->id)
                    ->where('id', $module['id'])
                    ->update(['display_order' => $module['display_order']]);
            }
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createLesson(Course $course, array $attributes): Lesson
    {
        $this->ensureSameCompany($course);

        return DB::transaction(function () use ($course, $attributes): Lesson {
            $lesson = Lesson::query()->create($this->lessonAttributes($course, $attributes));
            $this->syncLessonContent($lesson, $attributes);

            return $lesson->refresh();
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateLesson(Course $course, Lesson $lesson, array $attributes): Lesson
    {
        $this->ensureSameCompany($course);
        $this->ensureLessonBelongsToCourse($course, $lesson);

        DB::transaction(function () use ($course, $lesson, $attributes): void {
            $lesson->update($this->lessonAttributes($course, $attributes));
            $this->syncLessonContent($lesson, $attributes);
        }, 3);

        return $lesson->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function lessonAttributes(Course $course, array $attributes): array
    {
        return [
            'company_id' => $course->company_id,
            'course_id' => $course->id,
            'module_id' => $attributes['module_id'],
            'title' => $attributes['title'],
            'slug' => $attributes['slug'],
            'lesson_type' => $attributes['lesson_type'],
            'display_order' => $attributes['display_order'] ?? $this->nextLessonOrder($course, $attributes['module_id']),
            'estimated_duration_minutes' => $attributes['estimated_duration_minutes'] ?? null,
            'is_free_preview' => $attributes['is_free_preview'] ?? false,
            'status' => ContentStatus::Draft,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function syncLessonContent(Lesson $lesson, array $attributes): void
    {
        $lessonType = $attributes['lesson_type'];

        LessonText::query()->where('lesson_id', $lesson->id)->delete();
        LessonEmbed::query()->where('lesson_id', $lesson->id)->delete();
        LessonFlashcardBinding::query()->where('lesson_id', $lesson->id)->delete();
        LessonQuizBinding::query()->where('lesson_id', $lesson->id)->delete();
        LessonSlideshowBinding::query()->where('lesson_id', $lesson->id)->delete();

        match ($lessonType) {
            LessonType::Text->value => LessonText::query()->create([
                'company_id' => $lesson->company_id,
                'lesson_id' => $lesson->id,
                'body_md' => $attributes['body_md'],
            ]),
            LessonType::Embed->value => LessonEmbed::query()->create([
                'company_id' => $lesson->company_id,
                'lesson_id' => $lesson->id,
                'embed_type' => $attributes['embed_type'],
                'embed_url' => $attributes['embed_url'],
                'title' => $attributes['embed_title'] ?? null,
                'metadata_json' => [],
            ]),
            LessonType::Flashcard->value => $this->syncLessonFlashcardBinding($lesson, $attributes),
            LessonType::Slideshow->value => LessonSlideshowBinding::query()->create([
                'company_id' => $lesson->company_id,
                'lesson_id' => $lesson->id,
                'slides_json' => $attributes['slides'],
            ]),
            LessonType::Quiz->value => $this->syncLessonQuizBinding($lesson, $attributes),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function syncLessonFlashcardBinding(Lesson $lesson, array $attributes): LessonFlashcardBinding
    {
        $deck = FlashcardDeck::query()
            ->where('company_id', $lesson->company_id)
            ->where('id', $attributes['flashcard_deck_id'])
            ->firstOrFail();

        $deckVersion = FlashcardDeckVersion::query()
            ->where('company_id', $lesson->company_id)
            ->where('deck_id', $deck->id)
            ->where('id', $attributes['flashcard_deck_version_id'])
            ->firstOrFail();

        abort_unless($deck->getAttribute('status') === ContentStatus::Published, 422);

        return LessonFlashcardBinding::query()->create([
            'company_id' => $lesson->company_id,
            'lesson_id' => $lesson->id,
            'flashcard_deck_id' => $deck->id,
            'flashcard_deck_version_id' => $deckVersion->id,
            'flashcard_snapshot_json' => $deckVersion->snapshot_json,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function syncLessonQuizBinding(Lesson $lesson, array $attributes): LessonQuizBinding
    {
        $quiz = Quiz::query()
            ->where('company_id', $lesson->company_id)
            ->where('id', $attributes['quiz_id'])
            ->firstOrFail();

        $quizVersion = QuizVersion::query()
            ->where('company_id', $lesson->company_id)
            ->where('quiz_id', $quiz->id)
            ->where('id', $attributes['quiz_version_id'])
            ->firstOrFail();

        abort_unless($quiz->getAttribute('status') === ContentStatus::Published, 422);

        return LessonQuizBinding::query()->create([
            'company_id' => $lesson->company_id,
            'lesson_id' => $lesson->id,
            'quiz_id' => $quiz->id,
            'quiz_version_id' => $quizVersion->id,
            'quiz_snapshot_json' => $quizVersion->snapshot_json,
        ]);
    }

    private function nextModuleOrder(Course $course): int
    {
        return (int) CourseModule::query()
            ->where('course_id', $course->id)
            ->max('display_order') + 1;
    }

    private function nextLessonOrder(Course $course, string $moduleId): int
    {
        return (int) Lesson::query()
            ->where('course_id', $course->id)
            ->where('module_id', $moduleId)
            ->max('display_order') + 1;
    }

    private function ensureSameCompany(Course $course): void
    {
        abort_unless($course->company_id === $this->companyContext->id(), 404);
    }

    private function ensureModuleBelongsToCourse(Course $course, CourseModule $module): void
    {
        abort_unless($module->company_id === $course->company_id && $module->course_id === $course->id, 404);
    }

    private function ensureLessonBelongsToCourse(Course $course, Lesson $lesson): void
    {
        abort_unless($lesson->company_id === $course->company_id && $lesson->course_id === $course->id, 404);
    }
}
