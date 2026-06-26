<?php

namespace Modules\LMS\Services\Student;

use Carbon\CarbonInterface;
use Modules\Core\Models\User;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\EngagementEvent;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\Submission;

class StudentActivityEventService
{
    private const LessonCompleted = 'lesson_completed';

    private const QuizSubmitted = 'quiz_submitted';

    private const AssignmentSubmitted = 'assignment_submitted';

    private const AssignmentResubmitted = 'assignment_resubmitted';

    private const FeedbackRead = 'feedback_read';

    /**
     * @var list<string>
     */
    private const VisibleTypes = [
        self::LessonCompleted,
        self::QuizSubmitted,
        self::AssignmentSubmitted,
        self::AssignmentResubmitted,
        self::FeedbackRead,
    ];

    public function __construct(private readonly DateFormatter $dates) {}

    public function recordLessonCompleted(User $learner, Classroom $classroom, Lesson $lesson, ?CarbonInterface $occurredAt = null, ?User $actor = null): void
    {
        $course = Course::query()->find($lesson->course_id);

        $this->record(
            learner: $learner,
            eventType: self::LessonCompleted,
            sourceType: 'lesson',
            sourceId: (string) $lesson->id,
            classroomId: (string) $classroom->id,
            companyId: $classroom->company_id,
            occurredAt: $occurredAt,
            metadata: [
                'actor_user_id' => $actor?->id,
                'subject_type' => Lesson::class,
                'subject_id' => $lesson->id,
                'classroom_id' => $classroom->id,
                'classroom_name' => $classroom->name,
                'course_id' => $course?->id,
                'course_title' => $course?->title,
                'lesson_id' => $lesson->id,
                'lesson_title' => $lesson->title,
                'title' => $lesson->title,
                'subtitle' => $this->context($classroom->name, $course?->title),
                'target_url' => route('lms.student.classes.lessons.show', [$classroom->id, $lesson->id], false),
            ],
        );
    }

    public function recordQuizSubmitted(User $learner, QuizAttempt $attempt, ?User $actor = null): void
    {
        $classroomId = $attempt->getAttribute('classroom_id');
        $courseId = $attempt->getAttribute('course_id');
        $lessonId = $attempt->getAttribute('lesson_id');
        $assignmentId = $attempt->getAttribute('assignment_id');
        $quizId = $attempt->getAttribute('quiz_id');
        $classroom = is_string($classroomId) ? Classroom::query()->find($classroomId) : null;
        $course = is_string($courseId) ? Course::query()->find($courseId) : null;
        $lesson = is_string($lessonId) ? Lesson::query()->find($lessonId) : null;
        $assignment = is_string($assignmentId) ? ClassroomAssignment::query()->find($assignmentId) : null;
        $quiz = is_string($quizId) ? Quiz::query()->find($quizId) : null;
        $title = $assignment->title ?? $quiz->title ?? $lesson->title ?? 'Quiz submitted';

        $this->record(
            learner: $learner,
            eventType: self::QuizSubmitted,
            sourceType: 'quiz_attempt',
            sourceId: (string) $attempt->id,
            classroomId: $attempt->classroom_id,
            companyId: $attempt->company_id,
            occurredAt: $this->carbonDate($attempt->getAttribute('submitted_at')),
            metadata: [
                'actor_user_id' => $actor?->id,
                'subject_type' => QuizAttempt::class,
                'subject_id' => $attempt->id,
                'classroom_id' => $attempt->classroom_id,
                'classroom_name' => $classroom?->name,
                'course_id' => $course?->id,
                'course_title' => $course?->title,
                'lesson_id' => $lesson?->id,
                'lesson_title' => $lesson?->title,
                'assignment_id' => $assignment?->id,
                'assignment_title' => $assignment?->title,
                'quiz_id' => $quiz?->id,
                'quiz_title' => $quiz?->title,
                'title' => $title,
                'subtitle' => $this->context($classroom?->name, $course?->title),
                'target_url' => route('lms.student.quiz-attempts.result', $attempt->id, false),
            ],
        );
    }

    public function recordAssignmentSubmitted(User $learner, ClassroomAssignment $assignment, Submission $submission, ?User $actor = null): void
    {
        $this->recordAssignmentEvent(self::AssignmentSubmitted, $learner, $assignment, $submission, $actor);
    }

    public function recordAssignmentResubmitted(User $learner, ClassroomAssignment $assignment, Submission $submission, ?User $actor = null): void
    {
        $this->recordAssignmentEvent(self::AssignmentResubmitted, $learner, $assignment, $submission, $actor);
    }

    public function recordFeedbackRead(User $learner, AssignmentGrade $grade, ?User $actor = null): void
    {
        $grade->loadMissing('quizAttempt');
        $assignment = ClassroomAssignment::query()->find($grade->assignment_id);
        $classroom = Classroom::query()->find($grade->classroom_id);

        $this->record(
            learner: $learner,
            eventType: self::FeedbackRead,
            sourceType: 'assignment_grade',
            sourceId: (string) $grade->id,
            classroomId: $grade->classroom_id,
            companyId: $grade->company_id,
            occurredAt: $this->carbonDate($grade->getAttribute('feedback_read_at')),
            metadata: [
                'actor_user_id' => $actor?->id,
                'subject_type' => AssignmentGrade::class,
                'subject_id' => $grade->id,
                'classroom_id' => $grade->classroom_id,
                'classroom_name' => $classroom?->name,
                'assignment_id' => $assignment?->id,
                'assignment_title' => $assignment?->title,
                'submission_id' => $grade->submission_id,
                'feedback_id' => $grade->id,
                'quiz_id' => $grade->quizAttempt?->quiz_id,
                'title' => $assignment->title ?? 'Feedback read',
                'subtitle' => $classroom?->name,
                'target_url' => route('lms.student.feedback.show', $grade->id, false),
            ],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function timeline(User $learner, int $limit = 5): array
    {
        $classroomIds = $this->activeClassroomIds($learner);

        return EngagementEvent::query()
            ->where('user_id', $learner->id)
            ->whereIn('event_type', self::VisibleTypes)
            ->where(function ($query) use ($classroomIds): void {
                $query->whereNull('classroom_id');

                if ($classroomIds !== []) {
                    $query->orWhereIn('classroom_id', $classroomIds);
                }
            })
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (EngagementEvent $event): array => $this->timelineRow($event))
            ->values()
            ->all();
    }

    private function recordAssignmentEvent(string $eventType, User $learner, ClassroomAssignment $assignment, Submission $submission, ?User $actor): void
    {
        $classroom = Classroom::query()->find($assignment->classroom_id);

        $this->record(
            learner: $learner,
            eventType: $eventType,
            sourceType: 'submission',
            sourceId: (string) $submission->id,
            classroomId: $assignment->classroom_id,
            companyId: $assignment->company_id,
            occurredAt: $this->carbonDate($submission->getAttribute('submitted_at')),
            metadata: [
                'actor_user_id' => $actor?->id,
                'subject_type' => Submission::class,
                'subject_id' => $submission->id,
                'classroom_id' => $assignment->classroom_id,
                'classroom_name' => $classroom?->name,
                'assignment_id' => $assignment->id,
                'assignment_title' => $assignment->title,
                'submission_id' => $submission->id,
                'title' => $assignment->title,
                'subtitle' => $classroom?->name,
                'target_url' => route('lms.student.assignments.show', $assignment->id, false),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function record(
        User $learner,
        string $eventType,
        string $sourceType,
        string $sourceId,
        ?string $classroomId,
        ?string $companyId,
        ?CarbonInterface $occurredAt,
        array $metadata,
    ): void {
        EngagementEvent::query()->firstOrCreate(
            [
                'user_id' => $learner->id,
                'event_type' => $eventType,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ],
            [
                'company_id' => $companyId,
                'classroom_id' => $classroomId,
                'occurred_at' => $occurredAt ?? now(),
                'metadata_json' => array_filter($metadata, fn (mixed $value): bool => $value !== null),
            ],
        );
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
     * @return array<string, mixed>
     */
    private function timelineRow(EngagementEvent $event): array
    {
        $metadataValue = $event->getAttribute('metadata_json');
        $metadata = is_array($metadataValue) ? $metadataValue : [];

        return [
            'id' => $event->id,
            'type' => $event->event_type,
            'title' => $metadata['title'] ?? null,
            'subtitle' => $metadata['subtitle'] ?? null,
            'classroomId' => $metadata['classroom_id'] ?? $event->classroom_id,
            'courseId' => $metadata['course_id'] ?? null,
            'lessonId' => $metadata['lesson_id'] ?? null,
            'assignmentId' => $metadata['assignment_id'] ?? null,
            'quizId' => $metadata['quiz_id'] ?? null,
            'feedbackId' => $metadata['feedback_id'] ?? null,
            'targetUrl' => $metadata['target_url'] ?? null,
            'occurredAt' => $this->dates->iso($event->occurred_at),
        ];
    }

    private function context(?string $classroomName, ?string $courseTitle): ?string
    {
        return collect([$classroomName, $courseTitle])
            ->filter(fn (?string $value): bool => $value !== null && trim($value) !== '')
            ->implode(' · ') ?: null;
    }

    private function carbonDate(mixed $value): ?CarbonInterface
    {
        return $value instanceof CarbonInterface ? $value : null;
    }
}
