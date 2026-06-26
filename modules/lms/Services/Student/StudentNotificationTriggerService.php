<?php

namespace Modules\LMS\Services\Student;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\Submission;
use Modules\LMS\Notifications\StudentLmsNotification;

class StudentNotificationTriggerService
{
    private const AssignmentDueSoon = 'assignment_due_soon';

    private const AssignmentOverdue = 'assignment_overdue';

    private const FeedbackReturned = 'feedback_returned';

    private const RevisionRequested = 'revision_requested';

    private const QuizResultAvailable = 'quiz_result_available';

    public function syncDeadlineNotifications(User $learner): void
    {
        $classroomIds = $this->activeClassroomIds($learner);

        if ($classroomIds === []) {
            return;
        }

        $assignments = ClassroomAssignment::query()
            ->with('classroom')
            ->whereIn('classroom_id', $classroomIds)
            ->where('status', AssignmentStatus::Published)
            ->whereNotNull('due_at')
            ->get();
        $submissions = Submission::query()
            ->where('learner_id', $learner->id)
            ->where('is_current', true)
            ->whereIn('assignment_id', $assignments->pluck('id')->all())
            ->get()
            ->keyBy('assignment_id');
        $grades = AssignmentGrade::query()
            ->where('learner_id', $learner->id)
            ->whereIn('assignment_id', $assignments->pluck('id')->all())
            ->get()
            ->keyBy('assignment_id');

        foreach ($assignments as $assignment) {
            if (! $this->isActionable($submissions->get($assignment->id), $grades->get($assignment->id))) {
                continue;
            }

            $type = $this->deadlineNotificationType($assignment->due_at, $learner);

            if ($type === null) {
                continue;
            }

            $this->sendOnce($learner, $type, 'lms_assignment', (string) $assignment->id, [
                'title' => $type === self::AssignmentOverdue ? 'Assignment overdue' : 'Assignment due soon',
                'body' => $this->assignmentBody($assignment, $type),
                'url' => route('lms.student.assignments.show', $assignment->id, false),
                'classroom_id' => $assignment->classroom_id,
                'assignment_id' => $assignment->id,
                'source_type' => 'lms_assignment',
                'source_id' => $assignment->id,
            ]);
        }
    }

    public function notifyFeedbackAvailable(AssignmentGrade $grade): void
    {
        if (! ($grade->learner instanceof User)) {
            $grade->loadMissing('learner');
        }

        $learner = $grade->learner;

        if (! $learner instanceof User) {
            return;
        }

        if ($grade->getAttribute('status') === AssignmentGradeStatus::NeedsRevision) {
            $this->notifyRevisionRequested($grade);

            return;
        }

        if ($grade->quiz_attempt_id !== null && $grade->getAttribute('status') === AssignmentGradeStatus::Graded) {
            $this->notifyQuizResultAvailable($grade);

            return;
        }

        if ($grade->getAttribute('status') !== AssignmentGradeStatus::Returned) {
            return;
        }

        $assignment = $this->assignment($grade);

        $this->sendOnce($learner, self::FeedbackReturned, 'lms_assignment_grade', (string) $grade->id, [
            'title' => 'Feedback returned',
            'body' => $assignment instanceof ClassroomAssignment
                ? 'Feedback is available for '.$assignment->title.'.'
                : 'Feedback is available for your submitted work.',
            'url' => route('lms.student.feedback.show', $grade->id, false),
            'classroom_id' => $grade->classroom_id,
            'assignment_id' => $grade->assignment_id,
            'feedback_id' => $grade->id,
            'source_type' => 'lms_assignment_grade',
            'source_id' => $grade->id,
        ]);
    }

    public function notifyRevisionRequested(AssignmentGrade $grade): void
    {
        if ($grade->getAttribute('status') !== AssignmentGradeStatus::NeedsRevision) {
            return;
        }

        $grade->loadMissing('learner');
        $learner = $grade->learner;

        if (! $learner instanceof User) {
            return;
        }

        $assignment = $this->assignment($grade);

        $this->sendOnce($learner, self::RevisionRequested, 'lms_assignment_grade', (string) $grade->id, [
            'title' => 'Revision requested',
            'body' => $assignment instanceof ClassroomAssignment
                ? 'Please revise '.$assignment->title.'.'
                : 'Please revise your submitted work.',
            'url' => route('lms.student.feedback.show', $grade->id, false),
            'classroom_id' => $grade->classroom_id,
            'assignment_id' => $grade->assignment_id,
            'feedback_id' => $grade->id,
            'source_type' => 'lms_assignment_grade',
            'source_id' => $grade->id,
        ]);
    }

    public function notifyQuizResultAvailable(AssignmentGrade $grade): void
    {
        if ($grade->quiz_attempt_id === null || $grade->getAttribute('status') !== AssignmentGradeStatus::Graded) {
            return;
        }

        $grade->loadMissing(['learner', 'quizAttempt']);
        $learner = $grade->learner;
        $attempt = $grade->quizAttempt;

        if (! $learner instanceof User || ! $attempt instanceof QuizAttempt) {
            return;
        }

        $assignment = $this->assignment($grade);

        $this->sendOnce($learner, self::QuizResultAvailable, 'lms_quiz_attempt', (string) $attempt->id, [
            'title' => 'Quiz result available',
            'body' => $assignment instanceof ClassroomAssignment
                ? 'Your result is ready for '.$assignment->title.'.'
                : 'Your quiz result is ready.',
            'url' => route('lms.student.quiz-attempts.result', $attempt->id, false),
            'classroom_id' => $grade->classroom_id,
            'assignment_id' => $grade->assignment_id,
            'quiz_attempt_id' => $attempt->id,
            'feedback_id' => $grade->id,
            'source_type' => 'lms_quiz_attempt',
            'source_id' => $attempt->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sendOnce(User $learner, string $notificationType, string $sourceType, string $sourceId, array $data): void
    {
        $exists = $learner->notifications()
            ->where('type', 'lms.student.'.$notificationType)
            ->where('data->source_type', $sourceType)
            ->where('data->source_id', $sourceId)
            ->exists();

        if ($exists) {
            return;
        }

        $learner->notify(new StudentLmsNotification($notificationType, $data));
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

    private function isActionable(?Submission $submission, ?AssignmentGrade $grade): bool
    {
        if ($grade instanceof AssignmentGrade && $grade->getAttribute('status') === AssignmentGradeStatus::NeedsRevision) {
            return true;
        }

        if (! $submission instanceof Submission) {
            return true;
        }

        return in_array($submission->getAttribute('status'), [
            SubmissionStatus::Draft,
        ], true);
    }

    private function deadlineNotificationType(mixed $dueAt, User $learner): ?string
    {
        $due = $this->dueAt($dueAt, $learner);

        if (! $due instanceof Carbon) {
            return null;
        }

        $now = now($this->timezone($learner));

        if ($due->lt($now)) {
            return self::AssignmentOverdue;
        }

        if ($due->lte($now->copy()->addDay())) {
            return self::AssignmentDueSoon;
        }

        return null;
    }

    private function assignmentBody(ClassroomAssignment $assignment, string $type): string
    {
        $classroomName = $assignment->classroom instanceof Classroom ? $assignment->classroom->name : null;
        $prefix = $type === self::AssignmentOverdue ? 'Overdue' : 'Due soon';

        return trim($prefix.': '.$assignment->title.($classroomName ? ' in '.$classroomName : '').'.');
    }

    private function assignment(AssignmentGrade $grade): ?ClassroomAssignment
    {
        if (! ($grade->assignment instanceof ClassroomAssignment)) {
            $grade->loadMissing('assignment');
        }

        return $grade->assignment instanceof ClassroomAssignment ? $grade->assignment : null;
    }

    private function dueAt(mixed $dueAt, User $learner): ?Carbon
    {
        if (! $dueAt instanceof CarbonInterface && ! is_string($dueAt)) {
            return null;
        }

        return Carbon::parse($dueAt)->setTimezone($this->timezone($learner));
    }

    private function timezone(User $learner): string
    {
        return $learner->timezone ?: config('app.timezone', 'UTC');
    }
}
