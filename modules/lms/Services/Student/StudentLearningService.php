<?php

namespace Modules\LMS\Services\Student;

use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\User;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\ClassroomCourseStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\EnrollmentSourceType;
use Modules\LMS\Enums\EnrollmentStatus;
use Modules\LMS\Enums\LessonAttemptStatus;
use Modules\LMS\Enums\ProgressStatus;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Bookmark;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Enrollment;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonAttempt;
use Modules\LMS\Models\LessonQuizBinding;
use Modules\LMS\Models\Note;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\Submission;

class StudentLearningService
{
    public function __construct(
        private readonly DateFormatter $dates,
        private readonly StudentProgressService $progress,
        private readonly StudentUpcomingWorkService $upcomingWork,
        private readonly StudentActivityEventService $activityEvents,
        private readonly StudentNotificationTriggerService $notifications,
        private readonly ClassroomCourseSnapshot $snapshots,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboard(User $learner): array
    {
        $this->notifications->syncDeadlineNotifications($learner);

        $classroomIds = $this->activeClassroomIds($learner);
        $classes = $this->classCards($learner);
        $learningRows = $this->learningRows($learner, $classroomIds);
        $upcomingWork = $this->upcomingWork->forLearner($learner, 5);
        $actionItems = $upcomingWork['items'];
        $feedbackPreview = $this->feedbackPreview($learner, $classroomIds, 2);
        $completedLessons = (int) collect($learningRows)->sum('progress.completedLessons');
        $totalLessons = (int) collect($learningRows)->sum('progress.totalLessons');

        return [
            'learner' => [
                'name' => $learner->name,
            ],
            'nextAction' => $this->nextHomeAction($actionItems, $feedbackPreview, $learningRows),
            'continueLearning' => $this->primaryContinueLearning($learningRows),
            'continueLearningItems' => collect($learningRows)
                ->sort(fn (array $first, array $second): int => $this->compareLearningRows($first, $second))
                ->take(3)
                ->values()
                ->all(),
            'activeCourses' => $learningRows,
            'activeClasses' => $classes,
            'progressSummary' => [
                'completedLessons' => $completedLessons,
                'totalLessons' => $totalLessons,
                'activeCourses' => count($learningRows),
                'completionRate' => $totalLessons === 0 ? 0 : round($completedLessons / $totalLessons * 100, 2),
            ],
            'nextActions' => $actionItems,
            'upcomingWork' => $upcomingWork,
            'recentActivity' => $this->activityEvents->timeline($learner, 5),
            'openAssignmentCount' => (int) $upcomingWork['summary']['total'],
            'feedbackSummary' => [
                'count' => $this->feedbackCount($learner, $classroomIds),
                'items' => $feedbackPreview,
            ],
            'onboarding' => [
                'showWelcome' => $classes === [],
                'showProfilePrompt' => $learner->preferred_answer_language === null,
            ],
            'can' => [
                'viewLearningDashboard' => true,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function classes(User $learner): array
    {
        return [
            'classes' => $this->classCards($learner),
            'can' => [
                'viewClasses' => true,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function classroom(User $learner, Classroom $classroom): array
    {
        $membership = $this->activeMembership($learner, $classroom);
        $canAccessLearning = $this->classroomIsOpenForLearning($classroom);
        $curriculum = $this->curriculumCards($classroom, $learner, $canAccessLearning);

        return [
            'classroom' => $this->classroomCard($classroom),
            'membership' => [
                'position' => $this->enumValue($membership->getAttribute('position_code')),
                'status' => $this->enumValue($membership->getAttribute('status')),
                'joinedAt' => $this->dates->iso($membership->joined_at),
            ],
            'members' => $this->classMembers($learner, $classroom),
            'curriculum' => $curriculum,
            'nextAction' => $canAccessLearning ? $this->nextClassroomAction($curriculum) : null,
            'assignments' => $this->assignmentSummaries($learner, $classroom, $canAccessLearning),
            'progress' => $this->classProgress($learner, $classroom),
            'can' => [
                'viewClassroom' => true,
                'viewCurriculum' => $canAccessLearning,
                'viewAssignments' => $canAccessLearning,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function course(User $learner, Classroom $classroom, Course $course): array
    {
        $this->activeMembership($learner, $classroom);
        $this->assertClassroomOpenForLearning($classroom);
        $classroomCourse = $this->activeClassroomCourseForCourse($classroom, $course);
        // Course GET materializes enrollment and refreshes stored progress from lesson attempts without changing activity timestamps.
        $this->ensureEnrollment($learner, $classroom, $course, $classroomCourse);
        $progress = $this->refreshProgress($learner, $classroom, $course);

        return [
            'classroom' => $this->classroomCard($classroom),
            'course' => $this->courseCard($course),
            'classroomCourse' => [
                'id' => $classroomCourse->id,
                'status' => $this->enumValue($classroomCourse->getAttribute('status')),
                'startsAt' => $this->dates->iso($classroomCourse->starts_at),
                'endsAt' => $this->dates->iso($classroomCourse->ends_at),
            ],
            'outline' => $this->lessonOutline($learner, $classroom, $course),
            'progress' => $this->progressCard($progress),
            'resume' => $this->resumeLesson($learner, $classroom, $course),
            'can' => [
                'viewCourse' => true,
                'resumeLearning' => true,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function classroomCourse(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse): array
    {
        $this->activeMembership($learner, $classroom);
        $this->assertClassroomOpenForLearning($classroom);
        $this->ensureClassroomCourse($classroom, $classroomCourse);
        $course = Course::query()->find($classroomCourse->course_id);
        $this->ensureEnrollmentForClassroomCourse($learner, $classroom, $classroomCourse);
        $progress = $this->progress->refreshClassroomCourse($learner, $classroom, $classroomCourse);

        return [
            'classroom' => $this->classroomCard($classroom),
            'course' => $this->snapshots->courseCard($classroomCourse, $course),
            'classroomCourse' => [
                'id' => $classroomCourse->id,
                'status' => $this->enumValue($classroomCourse->getAttribute('status')),
                'startsAt' => $this->dates->iso($classroomCourse->starts_at),
                'endsAt' => $this->dates->iso($classroomCourse->ends_at),
            ],
            'outline' => $this->snapshotLessonOutline($learner, $classroom, $classroomCourse),
            'progress' => $this->progressCard($progress),
            'resume' => $this->resumeSnapshotLesson($learner, $classroom, $classroomCourse),
            'can' => [
                'viewCourse' => true,
                'resumeLearning' => true,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function lesson(User $learner, Classroom $classroom, Lesson $lesson): array
    {
        $this->activeMembership($learner, $classroom);
        $this->assertClassroomOpenForLearning($classroom);
        $course = Course::query()->findOrFail($lesson->course_id);
        $classroomCourse = $this->activeClassroomCourseForCourse($classroom, $course);
        // Opening a lesson materializes a started attempt so progress and resume state stay in sync.
        $attempt = $this->startAttempt($learner, $classroom, $lesson, $course);

        return [
            'classroom' => $this->classroomCard($classroom),
            'course' => $this->courseCard($course),
            'classroomCourse' => [
                'id' => $classroomCourse->id,
            ],
            'lesson' => $this->lessonCard($lesson),
            'content' => $this->lessonContent($lesson),
            'attempt' => [
                'id' => $attempt->id,
                'status' => $this->enumValue($attempt->getAttribute('status')),
                'startedAt' => $this->dates->iso($attempt->started_at),
                'completedAt' => $this->dates->iso($attempt->completed_at),
            ],
            'notes' => $this->notes($learner, $classroom, $lesson),
            'bookmarks' => $this->bookmarks($learner, $classroom, $lesson),
            'navigation' => $this->lessonNavigation($classroom, $course, $lesson),
            'isLocked' => false,
            'can' => [
                'markComplete' => $attempt->getAttribute('status') !== LessonAttemptStatus::Completed,
                'createNote' => true,
                'createBookmark' => true,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function classroomCourseLesson(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse, string $lessonId): array
    {
        $this->activeMembership($learner, $classroom);
        $this->assertClassroomOpenForLearning($classroom);
        $this->ensureClassroomCourse($classroom, $classroomCourse);
        $lessonSnapshot = $this->snapshotLessonOrFail($classroomCourse, $lessonId);
        $lesson = $this->liveLessonForSnapshot($classroomCourse, $lessonId);
        $course = Course::query()->find($classroomCourse->course_id);
        $attempt = $this->startClassroomCourseAttempt($learner, $classroom, $classroomCourse, $lesson);

        return [
            'classroom' => $this->classroomCard($classroom),
            'course' => $this->snapshots->courseCard($classroomCourse, $course),
            'classroomCourse' => [
                'id' => $classroomCourse->id,
            ],
            'lesson' => $this->snapshots->lessonCard($lessonSnapshot, $classroomCourse),
            'content' => $this->snapshots->lessonContent($lessonSnapshot),
            'attempt' => [
                'id' => $attempt->id,
                'status' => $this->enumValue($attempt->getAttribute('status')),
                'startedAt' => $this->dates->iso($attempt->started_at),
                'completedAt' => $this->dates->iso($attempt->completed_at),
            ],
            'notes' => $this->notes($learner, $classroom, $lesson),
            'bookmarks' => $this->bookmarks($learner, $classroom, $lesson),
            'navigation' => $this->snapshotLessonNavigation($classroom, $classroomCourse, $lessonId),
            'isLocked' => false,
            'can' => [
                'markComplete' => $attempt->getAttribute('status') !== LessonAttemptStatus::Completed,
                'createNote' => true,
                'createBookmark' => true,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function completeLesson(User $learner, Classroom $classroom, Lesson $lesson, array $attributes = []): Progress
    {
        $this->activeMembership($learner, $classroom);
        $this->assertClassroomOpenForLearning($classroom);
        $course = Course::query()->findOrFail($lesson->course_id);
        $classroomCourse = $this->activeClassroomCourseForCourse($classroom, $course);

        return DB::transaction(function () use ($attributes, $classroom, $classroomCourse, $course, $learner, $lesson): Progress {
            $attempt = LessonAttempt::query()->firstOrNew(
                [
                    'user_id' => $learner->id,
                    'lesson_id' => $lesson->id,
                    'classroom_id' => $classroom->id,
                ],
            );
            $wasCompleted = $attempt->exists && $attempt->getAttribute('status') === LessonAttemptStatus::Completed;

            $attempt->fill([
                'company_id' => $classroom->company_id,
                'course_id' => $course->id,
                'classroom_course_id' => $classroomCourse->id,
                'status' => LessonAttemptStatus::Completed,
                'started_at' => $attempt->started_at ?? now(),
                'completed_at' => now(),
            ]);

            if (array_key_exists('time_spent_seconds', $attributes)) {
                $attempt->time_spent_seconds = $attributes['time_spent_seconds'];
            }

            if ($attempt->metadata_json === null) {
                $attempt->setAttribute('metadata_json', []);
            }

            $attempt->save();

            $progress = $this->refreshProgress($learner, $classroom, $course);

            if (! $wasCompleted) {
                $this->activityEvents->recordLessonCompleted($learner, $classroom, $lesson, $this->carbonDate($attempt->getAttribute('completed_at')));
            }

            return $progress;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function completeClassroomCourseLesson(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse, string $lessonId, array $attributes = []): Progress
    {
        $this->activeMembership($learner, $classroom);
        $this->assertClassroomOpenForLearning($classroom);
        $this->ensureClassroomCourse($classroom, $classroomCourse);
        $this->snapshotLessonOrFail($classroomCourse, $lessonId);
        $lesson = $this->liveLessonForSnapshot($classroomCourse, $lessonId);

        return DB::transaction(function () use ($attributes, $classroom, $classroomCourse, $learner, $lesson): Progress {
            $attempt = LessonAttempt::query()->firstOrNew(
                [
                    'user_id' => $learner->id,
                    'lesson_id' => $lesson->id,
                    'classroom_id' => $classroom->id,
                ],
            );
            $wasCompleted = $attempt->exists && $attempt->getAttribute('status') === LessonAttemptStatus::Completed;

            $attempt->fill([
                'company_id' => $classroom->company_id,
                'course_id' => $classroomCourse->course_id,
                'classroom_course_id' => $classroomCourse->id,
                'status' => LessonAttemptStatus::Completed,
                'started_at' => $attempt->started_at ?? now(),
                'completed_at' => now(),
            ]);

            if (array_key_exists('time_spent_seconds', $attributes)) {
                $attempt->time_spent_seconds = $attributes['time_spent_seconds'];
            }

            if ($attempt->metadata_json === null) {
                $attempt->setAttribute('metadata_json', []);
            }

            $attempt->save();

            $progress = $this->progress->refreshClassroomCourse($learner, $classroom, $classroomCourse);

            if (! $wasCompleted) {
                $this->activityEvents->recordLessonCompleted($learner, $classroom, $lesson, $this->carbonDate($attempt->getAttribute('completed_at')));
            }

            return $progress;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createNote(User $learner, Classroom $classroom, Lesson $lesson, array $attributes): Note
    {
        $this->activeMembership($learner, $classroom);
        $this->assertClassroomOpenForLearning($classroom);
        $course = Course::query()->findOrFail($lesson->course_id);
        $this->activeClassroomCourseForCourse($classroom, $course);

        return Note::query()->create([
            'company_id' => $classroom->company_id,
            'user_id' => $learner->id,
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
            'classroom_id' => $classroom->id,
            'body_md' => $attributes['body_md'],
            'metadata_json' => [],
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateNote(User $learner, Note $note, array $attributes): Note
    {
        $this->assertOwnRuntimeContext($learner, $note->user_id, $note->classroom_id);

        $note->update(['body_md' => $attributes['body_md']]);

        return $note->refresh();
    }

    public function deleteNote(User $learner, Note $note): void
    {
        $this->assertOwnRuntimeContext($learner, $note->user_id, $note->classroom_id);

        $note->delete();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createBookmark(User $learner, Classroom $classroom, Lesson $lesson, array $attributes): Bookmark
    {
        $this->activeMembership($learner, $classroom);
        $this->assertClassroomOpenForLearning($classroom);
        $course = Course::query()->findOrFail($lesson->course_id);
        $this->activeClassroomCourseForCourse($classroom, $course);

        return Bookmark::query()->updateOrCreate(
            [
                'user_id' => $learner->id,
                'lesson_id' => $lesson->id,
                'classroom_id' => $classroom->id,
            ],
            [
                'company_id' => $classroom->company_id,
                'course_id' => $course->id,
                'title' => $attributes['title'] ?? $lesson->title,
                'metadata_json' => [],
            ],
        );
    }

    public function deleteBookmark(User $learner, Bookmark $bookmark): void
    {
        $this->assertOwnRuntimeContext($learner, $bookmark->user_id, $bookmark->classroom_id);

        $bookmark->delete();
    }

    public function activeMembership(User $learner, Classroom $classroom): ClassroomMember
    {
        abort_unless($classroom->getAttribute('status') === ClassroomStatus::Active, 403);

        $membership = ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $learner->id)
            ->where('position_code', ClassroomPosition::Student)
            ->where('status', ClassroomMemberStatus::Active)
            ->first();

        abort_unless($membership instanceof ClassroomMember, 403);

        return $membership;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function classMembers(User $learner, Classroom $classroom): array
    {
        $members = ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->where('status', ClassroomMemberStatus::Active)
            ->get(['id', 'user_id', 'student_code', 'position_code', 'joined_at']);

        $users = User::query()
            ->whereIn('id', $members->pluck('user_id'))
            ->get(['id', 'name'])
            ->keyBy('id');

        $positionPriority = [
            ClassroomPosition::Teacher->value => 0,
            ClassroomPosition::AssistantTeacher->value => 1,
            ClassroomPosition::Supervisor->value => 2,
            ClassroomPosition::ClassMonitor->value => 3,
            ClassroomPosition::Student->value => 4,
            ClassroomPosition::Observer->value => 5,
        ];

        return $members
            ->map(function (ClassroomMember $member) use ($learner, $positionPriority, $users): array {
                $position = (string) $this->enumValue($member->getAttribute('position_code'));
                $name = $users->get($member->user_id)?->name;

                return [
                    'id' => $member->id,
                    'userId' => $member->user_id,
                    'studentCode' => $member->student_code,
                    'name' => $name,
                    'position' => $position,
                    'joinedAt' => $this->dates->iso($member->joined_at),
                    'isCurrentUser' => $member->user_id === $learner->id,
                    'sort' => [
                        'position' => $positionPriority[$position] ?? 99,
                        'name' => (string) $name,
                    ],
                ];
            })
            ->sortBy([
                ['sort.position', 'asc'],
                ['sort.name', 'asc'],
            ])
            ->map(function (array $member): array {
                unset($member['sort']);

                return $member;
            })
            ->values()
            ->all();
    }

    /**
     * @return array{previous: ?array<string, mixed>, next: ?array<string, mixed>}
     */
    private function lessonNavigation(Classroom $classroom, Course $course, Lesson $lesson): array
    {
        $lessons = Lesson::query()
            ->where('lms_lessons.course_id', $course->id)
            ->where('lms_lessons.status', ContentStatus::Published)
            ->join('lms_course_modules', 'lms_lessons.module_id', '=', 'lms_course_modules.id')
            ->orderBy('lms_course_modules.display_order')
            ->orderBy('lms_lessons.display_order')
            ->orderBy('lms_lessons.id')
            ->select('lms_lessons.*')
            ->get();

        $currentIndex = $lessons->search(fn (Lesson $item): bool => $item->id === $lesson->id);

        $previous = $currentIndex !== false && $currentIndex > 0
            ? $lessons->get($currentIndex - 1)
            : null;

        $next = $currentIndex !== false && $currentIndex < $lessons->count() - 1
            ? $lessons->get($currentIndex + 1)
            : null;

        return [
            'previous' => $previous instanceof Lesson ? [
                'id' => $previous->id,
                'title' => $previous->title,
                'url' => route('lms.student.classes.lessons.show', [$classroom, $previous]),
            ] : null,
            'next' => $next instanceof Lesson ? [
                'id' => $next->id,
                'title' => $next->title,
                'url' => route('lms.student.classes.lessons.show', [$classroom, $next]),
            ] : null,
        ];
    }

    private function assertOwnRuntimeContext(User $learner, string $ownerId, ?string $classroomId): void
    {
        abort_unless($ownerId === $learner->id, 403);

        if ($classroomId === null) {
            return;
        }

        abort_unless(
            Classroom::query()
                ->whereKey($classroomId)
                ->where('status', ClassroomStatus::Active)
                ->where(function ($query): void {
                    $query->whereNull('starts_at')
                        ->orWhere('starts_at', '<=', now());
                })
                ->where(function ($query): void {
                    $query->whereNull('ends_at')
                        ->orWhere('ends_at', '>=', now());
                })
                ->exists()
            &&
            ClassroomMember::query()
                ->where('classroom_id', $classroomId)
                ->where('user_id', $learner->id)
                ->where('position_code', ClassroomPosition::Student)
                ->where('status', ClassroomMemberStatus::Active)
                ->exists(),
            403,
        );
    }

    private function activeClassroomCourseForCourse(Classroom $classroom, Course $course): ClassroomCourse
    {
        $classroomCourse = ClassroomCourse::query()
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $course->id)
            ->where('status', ClassroomCourseStatus::Active)
            ->first();

        abort_unless($classroomCourse instanceof ClassroomCourse, 404);

        return $classroomCourse;
    }

    private function ensureClassroomCourse(Classroom $classroom, ClassroomCourse $classroomCourse): void
    {
        abort_unless(
            $classroomCourse->classroom_id === $classroom->id
            && $classroomCourse->company_id === $classroom->company_id
            && $this->enumValue($classroomCourse->getAttribute('status')) === ClassroomCourseStatus::Active->value,
            404,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotLessonOrFail(ClassroomCourse $classroomCourse, string $lessonId): array
    {
        $lesson = $this->snapshots->lesson($classroomCourse, $lessonId);

        abort_unless(is_array($lesson), 404);

        return $lesson;
    }

    private function liveLessonForSnapshot(ClassroomCourse $classroomCourse, string $lessonId): Lesson
    {
        $lesson = Lesson::query()
            ->whereKey($lessonId)
            ->where('course_id', $classroomCourse->course_id)
            ->first();

        abort_unless($lesson instanceof Lesson, 404);

        return $lesson;
    }

    private function ensureEnrollment(User $learner, Classroom $classroom, Course $course, ClassroomCourse $classroomCourse): Enrollment
    {
        return Enrollment::query()->firstOrCreate(
            [
                'user_id' => $learner->id,
                'course_id' => $course->id,
                'classroom_id' => $classroom->id,
            ],
            [
                'company_id' => $classroom->company_id,
                'classroom_course_id' => $classroomCourse->id,
                'source_type' => EnrollmentSourceType::Classroom,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => now(),
            ],
        );
    }

    private function ensureEnrollmentForClassroomCourse(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse): Enrollment
    {
        return Enrollment::query()->firstOrCreate(
            [
                'user_id' => $learner->id,
                'course_id' => $classroomCourse->course_id,
                'classroom_id' => $classroom->id,
            ],
            [
                'company_id' => $classroom->company_id,
                'classroom_course_id' => $classroomCourse->id,
                'source_type' => EnrollmentSourceType::Classroom,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => now(),
            ],
        );
    }

    private function startAttempt(User $learner, Classroom $classroom, Lesson $lesson, Course $course): LessonAttempt
    {
        $classroomCourse = $this->activeClassroomCourseForCourse($classroom, $course);

        return LessonAttempt::query()->firstOrCreate(
            [
                'user_id' => $learner->id,
                'lesson_id' => $lesson->id,
                'classroom_id' => $classroom->id,
            ],
            [
                'company_id' => $classroom->company_id,
                'course_id' => $course->id,
                'classroom_course_id' => $classroomCourse->id,
                'status' => LessonAttemptStatus::Started,
                'started_at' => now(),
                'metadata_json' => [],
            ],
        );
    }

    private function startClassroomCourseAttempt(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse, Lesson $lesson): LessonAttempt
    {
        return LessonAttempt::query()->firstOrCreate(
            [
                'user_id' => $learner->id,
                'lesson_id' => $lesson->id,
                'classroom_id' => $classroom->id,
            ],
            [
                'company_id' => $classroom->company_id,
                'course_id' => $classroomCourse->course_id,
                'classroom_course_id' => $classroomCourse->id,
                'status' => LessonAttemptStatus::Started,
                'started_at' => now(),
                'metadata_json' => [],
            ],
        );
    }

    private function refreshProgress(User $learner, Classroom $classroom, Course $course): Progress
    {
        return $this->progress->refreshCourse($learner, $classroom, $course);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function classCards(User $learner): array
    {
        return ClassroomMember::query()
            ->join('lms_classrooms', 'lms_classroom_members.classroom_id', '=', 'lms_classrooms.id')
            ->where('user_id', $learner->id)
            ->where('position_code', ClassroomPosition::Student)
            ->where('lms_classroom_members.status', ClassroomMemberStatus::Active)
            ->where('lms_classrooms.status', ClassroomStatus::Active)
            ->select('lms_classroom_members.*')
            ->latest('lms_classroom_members.joined_at')
            ->get()
            ->map(function (ClassroomMember $membership): ?array {
                $classroom = Classroom::query()->find($membership->classroom_id);

                return $classroom instanceof Classroom ? [
                    ...$this->classroomCard($classroom),
                    'membershipStatus' => $this->enumValue($membership->getAttribute('status')),
                    'position' => $this->enumValue($membership->getAttribute('position_code')),
                    'joinedAt' => $this->dates->iso($membership->joined_at),
                ] : null;
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function activeClassroomIds(User $learner): array
    {
        return ClassroomMember::query()
            ->join('lms_classrooms', 'lms_classroom_members.classroom_id', '=', 'lms_classrooms.id')
            ->where('user_id', $learner->id)
            ->where('position_code', ClassroomPosition::Student)
            ->where('lms_classroom_members.status', ClassroomMemberStatus::Active)
            ->where('lms_classrooms.status', ClassroomStatus::Active)
            ->where(function ($query): void {
                $query->whereNull('lms_classrooms.starts_at')
                    ->orWhere('lms_classrooms.starts_at', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('lms_classrooms.ends_at')
                    ->orWhere('lms_classrooms.ends_at', '>=', now());
            })
            ->pluck('lms_classroom_members.classroom_id')
            ->map(fn (mixed $classroomId): string => (string) $classroomId)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $classroomIds
     * @return array<int, array<string, mixed>>
     */
    private function learningRows(User $learner, array $classroomIds): array
    {
        if ($classroomIds === []) {
            return [];
        }

        return ClassroomCourse::query()
            ->with(['classroom', 'course'])
            ->whereIn('classroom_id', $classroomIds)
            ->where('status', ClassroomCourseStatus::Active)
            ->orderBy('classroom_id')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(function (ClassroomCourse $classroomCourse) use ($learner): ?array {
                $course = $classroomCourse->course;
                $classroom = $classroomCourse->classroom;

                if (! $course instanceof Course || ! $classroom instanceof Classroom) {
                    return null;
                }

                $progressModel = $this->progress->progressForClassroomCourse($learner, $classroomCourse);
                $progress = $this->classroomCourseProgressSummary($learner, $classroom, $classroomCourse, $progressModel);
                $resumeLesson = $this->resumeSnapshotLesson($learner, $classroom, $classroomCourse);
                $action = $this->curriculumAction($progress, $resumeLesson);

                return [
                    ...$this->snapshots->courseCard($classroomCourse, $course),
                    'classroomCourseId' => $classroomCourse->id,
                    'classroomId' => $classroom->id,
                    'classroomName' => $classroom->name,
                    'progress' => $progress,
                    'resumeLesson' => $resumeLesson,
                    'action' => $action,
                    'lastActivityAt' => $progress['lastActivityAt'],
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $learningRows
     * @return array<string, mixed>|null
     */
    private function primaryContinueLearning(array $learningRows): ?array
    {
        $row = collect($learningRows)
            ->sort(fn (array $first, array $second): int => $this->compareLearningRows($first, $second))
            ->first();

        return is_array($row) ? $row : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $actionItems
     * @param  array<int, array<string, mixed>>  $feedbackRows
     * @param  array<int, array<string, mixed>>  $learningRows
     * @return array<string, mixed>|null
     */
    private function nextHomeAction(array $actionItems, array $feedbackRows, array $learningRows): ?array
    {
        $assignment = collect($actionItems)
            ->sortBy(fn (array $item): array => $this->homeAssignmentPriority($item))
            ->first();

        if (is_array($assignment) && $this->homeAssignmentPriority($assignment)[0] <= 3) {
            return [
                ...$assignment,
                'type' => 'assignment',
            ];
        }

        $feedback = collect($feedbackRows)
            ->first(fn (array $item): bool => ($item['feedbackReadAt'] ?? null) === null);

        if (is_array($feedback)) {
            return [
                ...$feedback,
                'type' => 'feedback',
            ];
        }

        if (is_array($assignment)) {
            return [
                ...$assignment,
                'type' => 'assignment',
            ];
        }

        $learning = $this->primaryContinueLearning($learningRows);

        return is_array($learning) ? [
            'type' => 'learning',
            ...$learning,
        ] : null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{0: int, 1: int}
     */
    private function homeAssignmentPriority(array $item): array
    {
        $bucket = (string) ($item['deadlineBucket'] ?? 'no_due_date');
        $workflow = (string) ($item['workflow'] ?? 'to_do');

        if ($bucket === 'overdue') {
            return [0, $workflow === 'draft' ? 1 : 0];
        }

        if (in_array($bucket, ['today', 'tomorrow', 'this_week'], true) && $workflow !== 'draft') {
            return [$workflow === 'needs_revision' ? 2 : 1, 0];
        }

        if ($workflow === 'needs_revision') {
            return [2, 1];
        }

        if ($workflow === 'draft' && in_array($bucket, ['today', 'tomorrow', 'this_week'], true)) {
            return [3, 0];
        }

        return match ($bucket) {
            'later' => [5, 0],
            'no_due_date' => [6, 0],
            default => [7, 0],
        };
    }

    /**
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     */
    private function compareLearningRows(array $first, array $second): int
    {
        $priority = $this->learningActionPriority((string) $first['action']) <=> $this->learningActionPriority((string) $second['action']);

        if ($priority !== 0) {
            return $priority;
        }

        return strtotime((string) ($second['lastActivityAt'] ?? '1970-01-01')) <=> strtotime((string) ($first['lastActivityAt'] ?? '1970-01-01'));
    }

    private function learningActionPriority(string $action): int
    {
        return match ($action) {
            'continue' => 0,
            'start' => 1,
            'view' => 2,
            'review' => 3,
            default => 4,
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function curriculumCards(Classroom $classroom, User $learner, bool $canAccessLearning): array
    {
        return ClassroomCourse::query()
            ->where('classroom_id', $classroom->id)
            ->where('status', ClassroomCourseStatus::Active)
            ->orderBy('display_order')
            ->get()
            ->map(function (ClassroomCourse $classroomCourse) use ($canAccessLearning, $classroom, $learner): ?array {
                $course = Course::query()->find($classroomCourse->course_id);

                if (! $course instanceof Course) {
                    return null;
                }

                $progress = $this->classroomCourseProgressSummary($learner, $classroom, $classroomCourse);
                $resumeLesson = $this->resumeSnapshotLesson($learner, $classroom, $classroomCourse);

                return [
                    ...$this->snapshots->courseCard($classroomCourse, $course),
                    'classroomCourseId' => $classroomCourse->id,
                    'startsAt' => $this->dates->iso($classroomCourse->starts_at),
                    'endsAt' => $this->dates->iso($classroomCourse->ends_at),
                    'progress' => $progress,
                    'resumeLesson' => $resumeLesson,
                    'action' => $canAccessLearning ? $this->curriculumAction($progress, $resumeLesson) : 'locked',
                    'locked' => ! $canAccessLearning,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function assignmentSummaries(User $learner, Classroom $classroom, bool $canAccessLearning = true): array
    {
        return ClassroomAssignment::query()
            ->where('classroom_id', $classroom->id)
            ->whereIn('status', ['published', 'closed'])
            ->orderBy('due_at')
            ->get()
            ->map(fn (ClassroomAssignment $assignment): array => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'status' => $this->enumValue($assignment->getAttribute('status')),
                'dueAt' => $this->dates->iso($assignment->due_at),
                'submissionStatus' => $this->submissionStatus($learner, $assignment),
                'locked' => ! $canAccessLearning,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lessonOutline(User $learner, Classroom $classroom, Course $course): array
    {
        $nextLesson = $this->resumeLesson($learner, $classroom, $course);
        $attempts = LessonAttempt::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $course->id)
            ->get(['lesson_id', 'status'])
            ->keyBy('lesson_id');
        $inProgressQuizLessonIds = QuizAttempt::query()
            ->where('learner_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $course->id)
            ->where('status', QuizAttemptStatus::InProgress)
            ->whereNotNull('lesson_id')
            ->pluck('lesson_id')
            ->map(fn (mixed $lessonId): string => (string) $lessonId)
            ->all();

        $lessons = Lesson::query()
            ->with(['flashcardBinding', 'quizBinding'])
            ->where('course_id', $course->id)
            ->where('status', ContentStatus::Published)
            ->orderBy('display_order')
            ->get()
            ->tap(function (Collection $lessons) use ($learner, $classroom, $course): void {
                $lessons->each(fn (Lesson $lesson): Lesson => $lesson->setRelation('latestResultAttempt', null));

                QuizAttempt::query()
                    ->where('learner_id', $learner->id)
                    ->where('classroom_id', $classroom->id)
                    ->where('course_id', $course->id)
                    ->whereIn('lesson_id', $lessons->pluck('id'))
                    ->whereIn('status', [QuizAttemptStatus::Submitted, QuizAttemptStatus::Graded])
                    ->orderByDesc('submitted_at')
                    ->orderByDesc('attempt_no')
                    ->get(['id', 'lesson_id'])
                    ->unique('lesson_id')
                    ->each(function (QuizAttempt $attempt) use ($lessons): void {
                        $lesson = $lessons->firstWhere('id', $attempt->lesson_id);

                        if ($lesson instanceof Lesson) {
                            $lesson->setRelation('latestResultAttempt', $attempt);
                        }
                    });
            })
            ->values();
        $currentLessonId = is_string($nextLesson['id'] ?? null) ? $nextLesson['id'] : null;

        return $lessons
            ->map(function (Lesson $lesson) use ($attempts, $currentLessonId, $inProgressQuizLessonIds): array {
                $attempt = $attempts->get($lesson->id);
                $attemptStatus = $attempt instanceof LessonAttempt
                    ? $this->enumValue($attempt->getAttribute('status'))
                    : null;
                $isCompleted = $attemptStatus === LessonAttemptStatus::Completed->value;
                $isCurrent = $currentLessonId === $lesson->id && ! $isCompleted;
                $isNext = false;
                $isInProgress = ! $isCurrent
                    && ($attemptStatus === LessonAttemptStatus::Started->value
                        || in_array($lesson->id, $inProgressQuizLessonIds, true));
                $status = match (true) {
                    $isCompleted => 'completed',
                    $isCurrent => 'current',
                    $isInProgress => 'in_progress',
                    default => 'not_started',
                };
                $flashcards = data_get($lesson->getRelationValue('flashcardBinding'), 'flashcard_snapshot_json.cards', []);

                return [
                    ...$this->lessonCard($lesson),
                    'attemptStatus' => $attemptStatus,
                    'completed' => $isCompleted,
                    'isCurrent' => $isCurrent,
                    'isNext' => $isNext,
                    'status' => $status,
                    'flashcardCount' => is_countable($flashcards) ? count($flashcards) : null,
                    'quiz' => $this->quizSummary($lesson->quizBinding),
                    'latestQuizAttemptId' => $lesson->getRelationValue('latestResultAttempt')?->id,
                    'locked' => false,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function snapshotLessonOutline(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse): array
    {
        $nextLesson = $this->resumeSnapshotLesson($learner, $classroom, $classroomCourse);
        $lessons = $this->snapshots->lessons($classroomCourse);
        $lessonIds = $lessons->pluck('id')->filter()->values()->all();
        $attempts = LessonAttempt::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $classroomCourse->course_id)
            ->whereIn('lesson_id', $lessonIds)
            ->get(['lesson_id', 'status'])
            ->keyBy('lesson_id');
        $inProgressQuizLessonIds = QuizAttempt::query()
            ->where('learner_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $classroomCourse->course_id)
            ->where('status', QuizAttemptStatus::InProgress)
            ->whereIn('lesson_id', $lessonIds)
            ->pluck('lesson_id')
            ->map(fn (mixed $lessonId): string => (string) $lessonId)
            ->all();
        $latestQuizAttempts = QuizAttempt::query()
            ->where('learner_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $classroomCourse->course_id)
            ->whereIn('lesson_id', $lessonIds)
            ->whereIn('status', [QuizAttemptStatus::Submitted, QuizAttemptStatus::Graded])
            ->orderByDesc('submitted_at')
            ->orderByDesc('attempt_no')
            ->get(['id', 'lesson_id'])
            ->unique('lesson_id')
            ->keyBy('lesson_id');
        $currentLessonId = is_string($nextLesson['id'] ?? null) ? $nextLesson['id'] : null;

        return $lessons
            ->map(function (array $lesson) use ($attempts, $classroomCourse, $currentLessonId, $inProgressQuizLessonIds, $latestQuizAttempts): array {
                $lessonId = (string) data_get($lesson, 'id');
                $attempt = $attempts->get($lessonId);
                $attemptStatus = $attempt instanceof LessonAttempt
                    ? $this->enumValue($attempt->getAttribute('status'))
                    : null;
                $isCompleted = $attemptStatus === LessonAttemptStatus::Completed->value;
                $isCurrent = $currentLessonId === $lessonId && ! $isCompleted;
                $isInProgress = ! $isCurrent
                    && ($attemptStatus === LessonAttemptStatus::Started->value
                        || in_array($lessonId, $inProgressQuizLessonIds, true));
                $status = match (true) {
                    $isCompleted => 'completed',
                    $isCurrent => 'current',
                    $isInProgress => 'in_progress',
                    default => 'not_started',
                };
                $content = data_get($lesson, 'content', []);
                $flashcards = data_get($content, 'cards', []);

                return [
                    ...$this->snapshots->lessonCard($lesson, $classroomCourse),
                    'attemptStatus' => $attemptStatus,
                    'completed' => $isCompleted,
                    'isCurrent' => $isCurrent,
                    'isNext' => false,
                    'status' => $status,
                    'flashcardCount' => is_countable($flashcards) ? count($flashcards) : null,
                    'quiz' => $this->snapshots->quizSummary(
                        data_get($content, 'quiz_id'),
                        data_get($content, 'quiz_version_id'),
                        (array) data_get($content, 'quiz_snapshot_json', []),
                    ),
                    'latestQuizAttemptId' => $latestQuizAttempts->get($lessonId)?->id,
                    'locked' => false,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{previous: ?array<string, mixed>, next: ?array<string, mixed>}
     */
    private function snapshotLessonNavigation(Classroom $classroom, ClassroomCourse $classroomCourse, string $lessonId): array
    {
        $lessons = $this->snapshots->lessons($classroomCourse);
        $currentIndex = $lessons->search(fn (array $lesson): bool => data_get($lesson, 'id') === $lessonId);
        $previous = $currentIndex !== false && $currentIndex > 0
            ? $lessons->get($currentIndex - 1)
            : null;
        $next = $currentIndex !== false && $currentIndex < $lessons->count() - 1
            ? $lessons->get($currentIndex + 1)
            : null;

        return [
            'previous' => is_array($previous) ? [
                'id' => (string) data_get($previous, 'id'),
                'title' => (string) data_get($previous, 'title'),
                'url' => route('lms.student.classes.curriculum.lessons.show', [$classroom, $classroomCourse, data_get($previous, 'id')]),
            ] : null,
            'next' => is_array($next) ? [
                'id' => (string) data_get($next, 'id'),
                'title' => (string) data_get($next, 'title'),
                'url' => route('lms.student.classes.curriculum.lessons.show', [$classroom, $classroomCourse, data_get($next, 'id')]),
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resumeLesson(User $learner, Classroom $classroom, Course $course): ?array
    {
        return $this->progress->nextLesson($learner, $classroom, $course);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resumeSnapshotLesson(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse): ?array
    {
        return $this->progress->nextClassroomCourseLesson($learner, $classroom, $classroomCourse);
    }

    /**
     * @param  array<int, string>  $classroomIds
     */
    private function feedbackCount(User $learner, array $classroomIds): int
    {
        if ($classroomIds === []) {
            return 0;
        }

        return AssignmentGrade::query()
            ->where('learner_id', $learner->id)
            ->whereIn('classroom_id', $classroomIds)
            ->whereIn('status', [
                AssignmentGradeStatus::Graded,
                AssignmentGradeStatus::Returned,
                AssignmentGradeStatus::NeedsRevision,
            ])
            ->count();
    }

    /**
     * @param  array<int, string>  $classroomIds
     * @return array<int, array<string, mixed>>
     */
    private function feedbackPreview(User $learner, array $classroomIds, int $limit): array
    {
        if ($classroomIds === []) {
            return [];
        }

        return AssignmentGrade::query()
            ->with(['assignment.classroom', 'classroom'])
            ->where('learner_id', $learner->id)
            ->whereIn('classroom_id', $classroomIds)
            ->whereIn('status', [
                AssignmentGradeStatus::Graded,
                AssignmentGradeStatus::Returned,
                AssignmentGradeStatus::NeedsRevision,
            ])
            ->orderByRaw('feedback_read_at IS NOT NULL')
            ->latest('returned_at')
            ->limit($limit)
            ->get()
            ->map(function (AssignmentGrade $grade): array {
                $classroom = $grade->classroom;
                $assignment = $grade->assignment;
                $sourceType = $assignment instanceof ClassroomAssignment
                    ? (string) $this->enumValue($assignment->getAttribute('source_type'))
                    : null;
                $itemType = $sourceType === AssignmentSourceType::Quiz->value || $grade->quiz_attempt_id !== null
                    ? 'quiz'
                    : 'assignment';

                return [
                    'id' => $grade->id,
                    'assignmentTitle' => $assignment?->title,
                    'classroomName' => $classroom instanceof Classroom ? $classroom->name : $assignment?->classroom?->name,
                    'status' => $this->feedbackPreviewStatus($grade, $itemType),
                    'itemType' => $itemType,
                    'quizAttemptId' => $grade->quiz_attempt_id,
                    'action' => $this->feedbackPreviewAction($grade, $itemType),
                    'returnedAt' => $this->dates->iso($grade->returned_at),
                    'feedbackReadAt' => $this->dates->iso($grade->feedback_read_at),
                ];
            })
            ->values()
            ->all();
    }

    private function feedbackPreviewAction(AssignmentGrade $grade, string $itemType): string
    {
        if ($grade->getAttribute('status') === AssignmentGradeStatus::NeedsRevision) {
            return 'review_and_resubmit';
        }

        return $itemType === 'quiz' ? 'view_quiz_result' : 'review_feedback';
    }

    private function feedbackPreviewStatus(AssignmentGrade $grade, string $itemType): string
    {
        if ($itemType === 'quiz' && $grade->getAttribute('status') === AssignmentGradeStatus::Graded) {
            return 'result_available';
        }

        return (string) $this->enumValue($grade->getAttribute('status'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function notes(User $learner, Classroom $classroom, Lesson $lesson): array
    {
        return Note::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('lesson_id', $lesson->id)
            ->latest()
            ->get()
            ->map(fn (Note $note): array => [
                'id' => $note->id,
                'bodyMd' => $note->body_md,
                'createdAt' => $this->dates->iso($note->created_at),
                'updatedAt' => $this->dates->iso($note->updated_at),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function bookmarks(User $learner, Classroom $classroom, Lesson $lesson): array
    {
        return Bookmark::query()
            ->where('user_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('lesson_id', $lesson->id)
            ->latest()
            ->get()
            ->map(fn (Bookmark $bookmark): array => [
                'id' => $bookmark->id,
                'title' => $bookmark->title,
                'createdAt' => $this->dates->iso($bookmark->created_at),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function classProgress(User $learner, Classroom $classroom): array
    {
        return $this->progress->classSummary($learner, $classroom);
    }

    /**
     * @param  array<int, array<string, mixed>>  $curriculum
     * @return array<string, mixed>|null
     */
    private function nextClassroomAction(array $curriculum): ?array
    {
        foreach ($curriculum as $course) {
            $action = data_get($course, 'action');

            if (($action === 'continue' || $action === 'start') && is_array(data_get($course, 'resumeLesson'))) {
                return [
                    'type' => $action,
                    'courseId' => $course['id'],
                    'classroomCourseId' => $course['classroomCourseId'],
                    'courseTitle' => $course['title'],
                    'lesson' => $course['resumeLesson'],
                ];
            }
        }

        $firstCourse = $curriculum[0] ?? null;

        if ($firstCourse === null) {
            return null;
        }

        return [
            'type' => data_get($firstCourse, 'progress.totalLessons', 0) > 0 ? 'review' : 'view',
            'courseId' => $firstCourse['id'],
            'classroomCourseId' => $firstCourse['classroomCourseId'],
            'courseTitle' => $firstCourse['title'],
            'lesson' => null,
        ];
    }

    /**
     * @return array{completedLessons: int, totalLessons: int, completionRate: float|int, status: string, lastActivityAt: ?string}
     */
    private function classroomCourseProgressSummary(User $learner, Classroom $classroom, ClassroomCourse $classroomCourse, ?Progress $progress = null): array
    {
        return $this->progress->classroomCourseSummary($learner, $classroom, $classroomCourse, $progress);
    }

    /**
     * @param  array{completedLessons: int, totalLessons: int, completionRate: float|int, status: string}  $progress
     * @param  array<string, mixed>|null  $resumeLesson
     */
    private function curriculumAction(array $progress, ?array $resumeLesson): string
    {
        if ($progress['totalLessons'] === 0) {
            return 'view';
        }

        if ($progress['status'] === ProgressStatus::Completed->value || $resumeLesson === null) {
            return 'review';
        }

        return $progress['completedLessons'] > 0 ? 'continue' : 'start';
    }

    /**
     * @return array<string, mixed>
     */
    private function classroomCard(Classroom $classroom): array
    {
        return [
            'id' => $classroom->id,
            'name' => $classroom->name,
            'code' => $classroom->code,
            'organizationName' => $classroom->company?->name,
            'status' => $this->enumValue($classroom->getAttribute('status')),
            'startsAt' => $this->dates->iso($classroom->starts_at),
            'endsAt' => $this->dates->iso($classroom->ends_at),
            'availability' => $this->classroomAvailability($classroom),
        ];
    }

    /**
     * @return array{status: string, canAccessLearning: bool, startsAt: string|null, endsAt: string|null}
     */
    private function classroomAvailability(Classroom $classroom): array
    {
        $status = $this->classroomAvailabilityStatus($classroom);

        return [
            'status' => $status,
            'canAccessLearning' => $status === 'open',
            'startsAt' => $this->dates->iso($classroom->starts_at),
            'endsAt' => $this->dates->iso($classroom->ends_at),
        ];
    }

    private function assertClassroomOpenForLearning(Classroom $classroom): void
    {
        abort_unless($this->classroomIsOpenForLearning($classroom), 403);
    }

    private function classroomIsOpenForLearning(Classroom $classroom): bool
    {
        return $this->classroomAvailabilityStatus($classroom) === 'open';
    }

    private function classroomAvailabilityStatus(Classroom $classroom): string
    {
        if ($classroom->getAttribute('status') !== ClassroomStatus::Active) {
            return 'closed';
        }

        $startsAt = $classroom->starts_at;
        if ($startsAt instanceof CarbonInterface && $startsAt->isFuture()) {
            return 'upcoming';
        }

        $endsAt = $classroom->ends_at;
        if ($endsAt instanceof CarbonInterface && $endsAt->isPast()) {
            return 'ended';
        }

        return 'open';
    }

    /**
     * @return array<string, mixed>
     */
    private function courseCard(Course $course): array
    {
        return [
            'id' => $course->id,
            'title' => $course->title,
            'subtitle' => $course->subtitle,
            'difficulty' => $course->difficulty,
            'estimatedDurationMinutes' => $course->estimated_duration_minutes,
            'status' => $this->enumValue($course->getAttribute('status')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonCard(Lesson $lesson): array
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

    /**
     * @return array<string, mixed>
     */
    private function progressCard(Progress $progress): array
    {
        return [
            'id' => $progress->id,
            'progressPercent' => (float) $progress->progress_percent,
            'completedLessons' => $progress->completed_lessons,
            'totalLessons' => $progress->total_lessons,
            'status' => $this->enumValue($progress->getAttribute('status')),
            'lastActivityAt' => $this->dates->iso($progress->last_activity_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonContent(Lesson $lesson): array
    {
        $lesson->loadMissing([
            'textContent',
            'embedContent',
            'flashcardBinding',
            'quizBinding',
        ]);
        $quizBinding = $lesson->quizBinding;

        return [
            'textMd' => $lesson->textContent?->body_md,
            'embedUrl' => $lesson->embedContent?->embed_url,
            'embedTitle' => $lesson->embedContent?->title,
            'flashcards' => data_get($lesson->getRelationValue('flashcardBinding'), 'flashcard_snapshot_json.cards', []),
            'quizId' => $quizBinding?->quiz_id,
            'quiz' => $this->quizSummary($quizBinding),
        ];
    }

    /**
     * @return array{id: string, versionId: ?string, title: ?string, description: ?string, quizType: ?string, timeLimitMinutes: ?int, attemptLimit: ?int, questionCount: int}|null
     */
    private function quizSummary(?LessonQuizBinding $binding): ?array
    {
        if ($binding === null) {
            return null;
        }

        $snapshot = $binding->getAttribute('quiz_snapshot_json') ?? [];
        $settings = data_get($snapshot, 'settings', []);
        $items = data_get($snapshot, 'items', []);

        return [
            'id' => $binding->quiz_id,
            'versionId' => $binding->quiz_version_id,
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

    private function submissionStatus(User $learner, ClassroomAssignment $assignment): ?string
    {
        $submission = Submission::query()
            ->where('assignment_id', $assignment->id)
            ->where('learner_id', $learner->id)
            ->orderByDesc('attempt_no')
            ->orderByDesc('id')
            ->first();

        return $submission === null ? null : $this->enumValue($submission->getAttribute('status'));
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private function carbonDate(mixed $value): ?CarbonInterface
    {
        return $value instanceof CarbonInterface ? $value : null;
    }
}
