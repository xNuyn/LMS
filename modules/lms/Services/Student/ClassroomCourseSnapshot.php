<?php

namespace Modules\LMS\Services\Student;

use BackedEnum;
use Illuminate\Support\Collection;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\Course;

class ClassroomCourseSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public function snapshot(ClassroomCourse $classroomCourse): array
    {
        $payload = $classroomCourse->course_snapshot_json ?? [];
        $snapshot = data_get($payload, 'snapshot');

        if (is_array($snapshot)) {
            return $snapshot;
        }

        return is_array($payload) ? $payload : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function courseCard(ClassroomCourse $classroomCourse, ?Course $course = null): array
    {
        $snapshot = $this->snapshot($classroomCourse);

        return [
            'id' => $classroomCourse->course_id,
            'title' => data_get($snapshot, 'course.title')
                ?? data_get($classroomCourse->course_snapshot_json, 'course.title')
                ?? $course?->title,
            'subtitle' => data_get($snapshot, 'course.subtitle', $course?->subtitle),
            'difficulty' => data_get($snapshot, 'course.difficulty', $course?->difficulty),
            'estimatedDurationMinutes' => data_get($snapshot, 'course.estimated_duration_minutes', $course?->estimated_duration_minutes),
            'status' => $this->enumValue($course?->getAttribute('status')),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function lessons(ClassroomCourse $classroomCourse): Collection
    {
        $modules = data_get($this->snapshot($classroomCourse), 'modules', []);
        $lessons = [];

        foreach (is_array($modules) ? $modules : [] as $module) {
            $moduleLessons = is_array($module) ? data_get($module, 'lessons', []) : [];

            if (! is_array($moduleLessons)) {
                continue;
            }

            foreach ($moduleLessons as $lesson) {
                if (is_array($lesson) && is_string(data_get($lesson, 'id'))) {
                    /** @var array<string, mixed> $lesson */
                    $lessons[] = $lesson;
                }
            }
        }

        return collect($lessons);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function lesson(ClassroomCourse $classroomCourse, string $lessonId): ?array
    {
        $lesson = $this->lessons($classroomCourse)
            ->first(fn (array $lesson): bool => data_get($lesson, 'id') === $lessonId);

        return is_array($lesson) ? $lesson : null;
    }

    /**
     * @return array<int, string>
     */
    public function lessonIds(ClassroomCourse $classroomCourse): array
    {
        return $this->lessons($classroomCourse)
            ->pluck('id')
            ->filter(fn (mixed $lessonId): bool => is_string($lessonId))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $lesson
     * @return array<string, mixed>
     */
    public function lessonCard(array $lesson, ClassroomCourse $classroomCourse): array
    {
        return [
            'id' => (string) data_get($lesson, 'id'),
            'courseId' => $classroomCourse->course_id,
            'title' => data_get($lesson, 'title'),
            'lessonType' => data_get($lesson, 'lesson_type'),
            'displayOrder' => data_get($lesson, 'display_order'),
            'estimatedDurationMinutes' => data_get($lesson, 'estimated_duration_minutes'),
        ];
    }

    /**
     * @param  array<string, mixed>  $lesson
     * @return array<string, mixed>
     */
    public function lessonContent(array $lesson): array
    {
        $content = data_get($lesson, 'content', []);
        $quizSnapshot = data_get($content, 'quiz_snapshot_json', []);

        return [
            'textMd' => data_get($content, 'body_md'),
            'embedUrl' => data_get($content, 'embed_url'),
            'embedTitle' => data_get($content, 'title'),
            'flashcards' => data_get($content, 'cards', []),
            'quizId' => data_get($content, 'quiz_id'),
            'quiz' => $this->quizSummary(
                data_get($content, 'quiz_id'),
                data_get($content, 'quiz_version_id'),
                is_array($quizSnapshot) ? $quizSnapshot : [],
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array{id: ?string, versionId: ?string, title: ?string, description: ?string, quizType: ?string, timeLimitMinutes: ?int, attemptLimit: ?int, questionCount: int}|null
     */
    public function quizSummary(mixed $quizId, mixed $versionId, array $snapshot): ?array
    {
        if (! is_string($quizId)) {
            return null;
        }

        $settings = data_get($snapshot, 'settings', []);
        $items = data_get($snapshot, 'items', []);

        return [
            'id' => $quizId,
            'versionId' => is_string($versionId) ? $versionId : null,
            'title' => $this->nullableString(data_get($snapshot, 'quiz.title')),
            'description' => $this->nullableString(data_get($snapshot, 'quiz.description')),
            'quizType' => $this->nullableString(data_get($snapshot, 'quiz.quiz_type')),
            'timeLimitMinutes' => $this->nullableInt(data_get($settings, 'time_limit_minutes')),
            'attemptLimit' => $this->nullableInt(data_get($settings, 'attempt_limit')),
            'questionCount' => is_countable($items) ? count($items) : 0,
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
