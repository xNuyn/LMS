<?php

namespace Modules\LMS\Services\Student;

use BackedEnum;
use Illuminate\Support\Collection;
use Modules\Core\Models\User;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ClassroomCourseStatus;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\LessonAttemptStatus;
use Modules\LMS\Enums\ProgressStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonAttempt;
use Modules\LMS\Models\Progress;

class StudentProgressService
{
    public function __construct(
        private readonly DateFormatter $dates,
        private readonly ClassroomCourseSnapshot $snapshots,
    ) {}

    public function progressForCourse(User $learner, Classroom $classroom, Course $course): ?Progress
    {
        return Progress::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $course->id)
            ->first();
    }

    /**
     * @return array{completedLessons: int, totalLessons: int, completionRate: float|int, status: string, lastActivityAt: ?string}
     */
    public function courseSummary(User $learner, Classroom $classroom, Course $course, ?Progress $progress = null): array
    {
        $progress ??= $this->progressForCourse($learner, $classroom, $course);
        $totalLessons = $this->totalLessons($course);
        $completedLessons = $this->completedLessonCount($learner, $classroom, $course);
        $completionRate = $totalLessons === 0 ? 0 : round($completedLessons / $totalLessons * 100, 2);
        $status = match (true) {
            $totalLessons > 0 && $completedLessons >= $totalLessons => ProgressStatus::Completed,
            $completedLessons > 0 => ProgressStatus::InProgress,
            default => ProgressStatus::NotStarted,
        };

        return [
            'completedLessons' => $completedLessons,
            'totalLessons' => $totalLessons,
            'completionRate' => $completionRate,
            'status' => $status->value,
            'lastActivityAt' => $this->lastActivityAt($learner, $classroom, $course, $progress),
        ];
    }

    public function refreshCourse(User $learner, Classroom $classroom, Course $course): Progress
    {
        $progress = $this->progressForCourse($learner, $classroom, $course);
        $summary = $this->courseSummary($learner, $classroom, $course, $progress);

        return Progress::query()->updateOrCreate(
            [
                'user_id' => $learner->id,
                'course_id' => $course->id,
                'classroom_id' => $classroom->id,
            ],
            [
                'company_id' => $classroom->company_id,
                'progress_percent' => $summary['completionRate'],
                'completed_lessons' => $summary['completedLessons'],
                'total_lessons' => $summary['totalLessons'],
                'last_activity_at' => $this->lastAttemptActivityAt($learner, $classroom, $course)
                    ?? $progress?->last_activity_at,
                'status' => $summary['status'],
            ],
        );
    }

    public function progressForClassroomCourse(User $learner, ClassroomCourse $classroomCourse): ?Progress
    {
        return Progress::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroomCourse->classroom_id)
            ->where('course_id', $classroomCourse->course_id)
            ->first();
    }

    /**
     * @return array{completedLessons: int, totalLessons: int, completionRate: float|int, status: string, lastActivityAt: ?string}
     */
    public function classroomCourseSummary(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse, ?Progress $progress = null): array
    {
        $progress ??= $this->progressForClassroomCourse($learner, $classroomCourse);
        $lessonIds = $this->snapshots->lessonIds($classroomCourse);
        $totalLessons = count($lessonIds);
        $completedLessons = $this->completedSnapshotLessonIds($learner, $classroom, $classroomCourse, $lessonIds)->count();
        $completionRate = $totalLessons === 0 ? 0 : round($completedLessons / $totalLessons * 100, 2);
        $status = match (true) {
            $totalLessons > 0 && $completedLessons >= $totalLessons => ProgressStatus::Completed,
            $completedLessons > 0 => ProgressStatus::InProgress,
            default => ProgressStatus::NotStarted,
        };

        return [
            'completedLessons' => $completedLessons,
            'totalLessons' => $totalLessons,
            'completionRate' => $completionRate,
            'status' => $status->value,
            'lastActivityAt' => $this->lastSnapshotActivityAt($learner, $classroom, $classroomCourse, $lessonIds, $progress),
        ];
    }

    public function refreshClassroomCourse(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse): Progress
    {
        $progress = $this->progressForClassroomCourse($learner, $classroomCourse);
        $summary = $this->classroomCourseSummary($learner, $classroom, $classroomCourse, $progress);

        return Progress::query()->updateOrCreate(
            [
                'user_id' => $learner->id,
                'course_id' => $classroomCourse->course_id,
                'classroom_id' => $classroom->id,
            ],
            [
                'company_id' => $classroom->company_id,
                'progress_percent' => $summary['completionRate'],
                'completed_lessons' => $summary['completedLessons'],
                'total_lessons' => $summary['totalLessons'],
                'last_activity_at' => $this->lastSnapshotAttemptActivityAt($learner, $classroom, $classroomCourse, $this->snapshots->lessonIds($classroomCourse))
                    ?? $progress?->last_activity_at,
                'status' => $summary['status'],
            ],
        );
    }

    /**
     * @return array{completedLessons: int, totalLessons: int, completionRate: float|int}
     */
    public function classSummary(User $learner, Classroom $classroom): array
    {
        $classroomCourses = ClassroomCourse::query()
            ->with('course')
            ->where('classroom_id', $classroom->id)
            ->where('status', ClassroomCourseStatus::Active)
            ->get();

        $courseSummaries = $classroomCourses
            ->map(function (ClassroomCourse $classroomCourse) use ($classroom, $learner): ?array {
                $course = $classroomCourse->course;

                return $course instanceof Course
                    ? $this->classroomCourseSummary($learner, $classroom, $classroomCourse)
                    : null;
            })
            ->filter()
            ->values();

        $completedLessons = (int) $courseSummaries->sum('completedLessons');
        $totalLessons = (int) $courseSummaries->sum('totalLessons');

        return [
            'completedLessons' => $completedLessons,
            'totalLessons' => $totalLessons,
            'completionRate' => $totalLessons === 0 ? 0 : round($completedLessons / $totalLessons * 100, 2),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nextLesson(User $learner, Classroom $classroom, Course $course): ?array
    {
        $orderedLessons = Lesson::query()
            ->where('course_id', $course->id)
            ->where('status', ContentStatus::Published)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get(['id', 'course_id', 'title', 'lesson_type', 'display_order', 'estimated_duration_minutes']);

        if ($orderedLessons->isEmpty()) {
            return null;
        }

        $completedLessonIds = $this->completedLessonIds($learner, $classroom, $course)->all();
        $lesson = $orderedLessons->first(
            fn (Lesson $lesson): bool => ! in_array($lesson->id, $completedLessonIds, true),
        );

        return $lesson instanceof Lesson ? $this->lessonReference($lesson) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nextClassroomCourseLesson(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse): ?array
    {
        $lessons = $this->snapshots->lessons($classroomCourse);

        if ($lessons->isEmpty()) {
            return null;
        }

        $completedLessonIds = $this->completedSnapshotLessonIds(
            $learner,
            $classroom,
            $classroomCourse,
            $lessons->pluck('id')->filter()->values()->all(),
        )->all();
        $lesson = $lessons->first(
            fn (array $lesson): bool => ! in_array(data_get($lesson, 'id'), $completedLessonIds, true),
        );

        return is_array($lesson) ? $this->snapshots->lessonCard($lesson, $classroomCourse) : null;
    }

    /**
     * @return array{id: string, courseId: string, title: string, lessonType: mixed, displayOrder: mixed, estimatedDurationMinutes: mixed}
     */
    public function lessonReference(Lesson $lesson): array
    {
        return [
            'id' => $lesson->id,
            'courseId' => $lesson->course_id,
            'title' => $lesson->title,
            'lessonType' => $this->enumValue($lesson->getAttribute('lesson_type')),
            'displayOrder' => $lesson->display_order,
            'estimatedDurationMinutes' => $lesson->estimated_duration_minutes,
        ];
    }

    private function totalLessons(Course $course): int
    {
        return Lesson::query()
            ->where('course_id', $course->id)
            ->where('status', ContentStatus::Published)
            ->count();
    }

    private function completedLessonCount(User $learner, Classroom $classroom, Course $course): int
    {
        return $this->completedLessonIds($learner, $classroom, $course)->count();
    }

    /**
     * @return Collection<int, string>
     */
    private function completedLessonIds(User $learner, Classroom $classroom, Course $course): Collection
    {
        return LessonAttempt::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $course->id)
            ->whereIn('lesson_id', Lesson::query()
                ->where('course_id', $course->id)
                ->where('status', ContentStatus::Published)
                ->select('id'))
            ->where('status', LessonAttemptStatus::Completed)
            ->distinct('lesson_id')
            ->pluck('lesson_id')
            ->values();
    }

    /**
     * @param  array<int, string>  $lessonIds
     * @return Collection<int, string>
     */
    private function completedSnapshotLessonIds(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse, array $lessonIds): Collection
    {
        if ($lessonIds === []) {
            return collect();
        }

        return LessonAttempt::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $classroomCourse->course_id)
            ->whereIn('lesson_id', $lessonIds)
            ->where('status', LessonAttemptStatus::Completed)
            ->distinct('lesson_id')
            ->pluck('lesson_id')
            ->values();
    }

    private function lastActivityAt(User $learner, Classroom $classroom, Course $course, ?Progress $progress): ?string
    {
        $attemptActivity = $this->lastAttemptActivityAt($learner, $classroom, $course);
        $progressActivity = $progress?->last_activity_at;

        return collect([$attemptActivity, $progressActivity])
            ->filter()
            ->map(fn (mixed $value): ?string => $this->dates->iso($value))
            ->filter()
            ->sortDesc()
            ->first();
    }

    private function lastAttemptActivityAt(User $learner, Classroom $classroom, Course $course): mixed
    {
        return LessonAttempt::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $course->id)
            ->whereIn('lesson_id', Lesson::query()
                ->where('course_id', $course->id)
                ->where('status', ContentStatus::Published)
                ->select('id'))
            ->max('updated_at');
    }

    /**
     * @param  array<int, string>  $lessonIds
     */
    private function lastSnapshotActivityAt(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse, array $lessonIds, ?Progress $progress): ?string
    {
        $attemptActivity = $this->lastSnapshotAttemptActivityAt($learner, $classroom, $classroomCourse, $lessonIds);
        $progressActivity = $progress?->last_activity_at;

        return collect([$attemptActivity, $progressActivity])
            ->filter()
            ->map(fn (mixed $value): ?string => $this->dates->iso($value))
            ->filter()
            ->sortDesc()
            ->first();
    }

    /**
     * @param  array<int, string>  $lessonIds
     */
    private function lastSnapshotAttemptActivityAt(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse, array $lessonIds): mixed
    {
        if ($lessonIds === []) {
            return null;
        }

        return LessonAttempt::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $classroomCourse->course_id)
            ->whereIn('lesson_id', $lessonIds)
            ->max('updated_at');
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
