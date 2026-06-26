<?php

namespace Modules\LMS\Services\Content;

use BackedEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\Core\Services\Audit\AuditLogger;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\CourseRevisionStatus;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\Lesson;

class CoursePublishService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CompanyContext $companyContext,
    ) {}

    public function publish(Course $course, User $actor): CourseRevision
    {
        $this->ensureSameCompany($course);
        $course->load([
            'modules' => fn ($query) => $query->orderBy('display_order')->orderBy('title'),
            'lessons' => fn ($query) => $query
                ->with(['textContent', 'embedContent', 'flashcardBinding', 'slideshowBinding', 'quizBinding.quizVersion'])
                ->orderBy('display_order')
                ->orderBy('title'),
        ]);
        $this->validatePublishChecklist($course);

        return DB::transaction(function () use ($actor, $course): CourseRevision {
            CourseRevision::query()
                ->where('course_id', $course->id)
                ->where('status', CourseRevisionStatus::Active)
                ->update(['status' => CourseRevisionStatus::Superseded]);

            $revision = CourseRevision::query()->create([
                'company_id' => $course->company_id,
                'course_id' => $course->id,
                'revision_no' => $this->nextRevisionNumber($course),
                'title' => $course->title,
                'snapshot_json' => $this->snapshot($course),
                'published_by' => $actor->id,
                'published_at' => now(),
                'status' => CourseRevisionStatus::Active,
            ]);

            $course->update([
                'status' => ContentStatus::Published,
                'published_at' => $revision->published_at,
                'updated_by' => $actor->id,
            ]);

            CourseModule::query()
                ->where('company_id', $course->company_id)
                ->where('course_id', $course->id)
                ->update(['status' => ContentStatus::Published]);

            Lesson::query()
                ->where('company_id', $course->company_id)
                ->where('course_id', $course->id)
                ->update(['status' => ContentStatus::Published]);

            $this->audit->record('lms', 'course.published', [
                'actor_id' => $actor->id,
                'company_id' => $course->company_id,
                'course_id' => $course->id,
                'course_revision_id' => $revision->id,
                'revision_no' => $revision->revision_no,
            ]);

            return $revision;
        }, 3);
    }

    private function validatePublishChecklist(Course $course): void
    {
        if ($course->modules->isEmpty()) {
            throw ValidationException::withMessages([
                'modules' => 'At least one module is required before publishing.',
            ]);
        }

        if ($course->lessons->isEmpty()) {
            throw ValidationException::withMessages([
                'lessons' => 'At least one lesson is required before publishing.',
            ]);
        }

        foreach ($course->lessons as $lesson) {
            if ($lesson->getAttribute('lesson_type') !== LessonType::Flashcard) {
                continue;
            }

            $binding = $lesson->getRelationValue('flashcardBinding');
            $snapshotCards = data_get($binding, 'flashcard_snapshot_json.cards', []);

            if (data_get($binding, 'flashcard_deck_version_id') === null || empty($snapshotCards)) {
                throw ValidationException::withMessages([
                    'flashcards' => "Flashcard lesson {$lesson->title} must select a published flashcard deck version before publishing.",
                ]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Course $course): array
    {
        return [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
                'subtitle' => $course->subtitle,
                'description' => $course->description,
                'language' => $course->language,
                'difficulty' => $course->difficulty,
                'estimated_duration_minutes' => $course->estimated_duration_minutes,
            ],
            'modules' => $course->modules
                ->map(fn (CourseModule $module): array => [
                    'id' => $module->id,
                    'title' => $module->title,
                    'description' => $module->description,
                    'display_order' => $module->display_order,
                    'lessons' => $course->lessons
                        ->where('module_id', $module->id)
                        ->map(fn (Lesson $lesson): array => $this->lessonSnapshot($lesson))
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonSnapshot(Lesson $lesson): array
    {
        return [
            'id' => $lesson->id,
            'title' => $lesson->title,
            'slug' => $lesson->slug,
            'lesson_type' => $this->enumValue($lesson->getAttribute('lesson_type')),
            'display_order' => $lesson->display_order,
            'estimated_duration_minutes' => $lesson->estimated_duration_minutes,
            'is_free_preview' => $lesson->is_free_preview,
            'content' => $this->lessonContent($lesson),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonContent(Lesson $lesson): array
    {
        return match ($lesson->getAttribute('lesson_type')) {
            LessonType::Text => [
                'body_md' => data_get($lesson->getRelationValue('textContent'), 'body_md'),
            ],
            LessonType::Embed => [
                'embed_type' => data_get($lesson->getRelationValue('embedContent'), 'embed_type'),
                'embed_url' => data_get($lesson->getRelationValue('embedContent'), 'embed_url'),
                'title' => data_get($lesson->getRelationValue('embedContent'), 'title'),
                'metadata_json' => data_get($lesson->getRelationValue('embedContent'), 'metadata_json'),
            ],
            LessonType::Flashcard => [
                'cards' => $this->flashcardCards($lesson),
            ],
            LessonType::Slideshow => [
                'slides' => data_get($lesson->getRelationValue('slideshowBinding'), 'slides_json', []),
            ],
            LessonType::Quiz => [
                'quiz_id' => data_get($lesson->getRelationValue('quizBinding'), 'quiz_id'),
                'quiz_version_id' => data_get($lesson->getRelationValue('quizBinding'), 'quiz_version_id'),
                'quiz_snapshot_json' => data_get($lesson->getRelationValue('quizBinding'), 'quiz_snapshot_json', []),
            ],
            default => [],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function flashcardCards(Lesson $lesson): array
    {
        $cards = data_get($lesson->getRelationValue('flashcardBinding'), 'flashcard_snapshot_json.cards', []);

        if (! is_array($cards)) {
            return [];
        }

        return array_values(collect($cards)
            ->filter(fn (mixed $card): bool => is_array($card))
            ->map(fn (array $card): array => [
                'id' => $card['id'] ?? null,
                'front' => $card['front'] ?? $card['front_md'] ?? '',
                'back' => $card['back'] ?? $card['back_md'] ?? '',
                'hint' => $card['hint'] ?? $card['hint_md'] ?? null,
                'media' => $card['media'] ?? $card['media_json'] ?? [],
                'display_order' => $card['display_order'] ?? 0,
            ])
            ->all());
    }

    private function nextRevisionNumber(Course $course): int
    {
        return (int) CourseRevision::query()
            ->where('course_id', $course->id)
            ->max('revision_no') + 1;
    }

    private function ensureSameCompany(Course $course): void
    {
        abort_unless($course->company_id === $this->companyContext->id(), 404);
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
