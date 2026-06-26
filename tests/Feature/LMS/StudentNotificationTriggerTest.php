<?php

use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;
use Modules\Core\Models\User;
use Modules\Core\Services\NotificationCenterService;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\Submission;
use Modules\LMS\Services\Student\StudentNotificationTriggerService;

afterEach(function (): void {
    Carbon::setTestNow();
});

test('student due soon notification is created once with unread count and target url', function () {
    Carbon::setTestNow(Carbon::parse('2026-05-27 09:00:00', 'Asia/Ho_Chi_Minh'));
    [$student, $classroom] = createStudentRuntimeFixture();
    $student->forceFill(['timezone' => 'Asia/Ho_Chi_Minh'])->save();
    ClassroomAssignment::query()->where('classroom_id', $classroom->id)->delete();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Writing checkpoint',
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
        'due_at' => now()->addHours(23),
    ]);
    ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
        'due_at' => now()->addDays(3),
    ]);

    $service = app(StudentNotificationTriggerService::class);
    $service->syncDeadlineNotifications($student);
    $service->syncDeadlineNotifications($student);

    $notification = $student->notifications()->firstOrFail();

    expect($student->notifications()->count())->toBe(1)
        ->and($notification->type)->toBe('lms.student.assignment_due_soon')
        ->and($notification->data['notification_type'])->toBe('assignment_due_soon')
        ->and($notification->data['source_type'])->toBe('lms_assignment')
        ->and($notification->data['source_id'])->toBe($assignment->id)
        ->and($notification->data['url'])->toBe(route('lms.student.assignments.show', $assignment->id, false))
        ->and(app(NotificationCenterService::class)->summary($student)['unreadCount'])->toBe(1);
});

test('student overdue notification is created once and excludes closed or in review work', function () {
    Carbon::setTestNow(Carbon::parse('2026-05-27 09:00:00', 'Asia/Ho_Chi_Minh'));
    [$student, $classroom] = createStudentRuntimeFixture();
    $student->forceFill(['timezone' => 'Asia/Ho_Chi_Minh'])->save();
    ClassroomAssignment::query()->where('classroom_id', $classroom->id)->delete();
    $overdue = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Late essay',
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
        'due_at' => now()->subMinute(),
    ]);
    ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Closed,
        'published_at' => now()->subDay(),
        'due_at' => now()->subDay(),
    ]);
    $submitted = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now()->subDay(),
        'due_at' => now()->subDay(),
    ]);
    Submission::factory()->forAssignment($submitted, $student)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subHours(2),
    ]);

    $service = app(StudentNotificationTriggerService::class);
    $service->syncDeadlineNotifications($student);
    $service->syncDeadlineNotifications($student);

    expect($student->notifications()->count())->toBe(1)
        ->and($student->notifications()->firstOrFail()->type)->toBe('lms.student.assignment_overdue')
        ->and($student->notifications()->firstOrFail()->data['source_id'])->toBe($overdue->id);
});

test('student home syncs deadline notifications into shared bell count', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    ClassroomAssignment::query()->where('classroom_id', $classroom->id)->delete();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
        'due_at' => now()->addHour(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('notificationCenter.unreadCount', 1)
            ->where('notificationCenter.items.0.type', 'lms.student.assignment_due_soon')
            ->where('notificationCenter.items.0.url', route('lms.student.assignments.show', $assignment->id, false))
        );
});

test('feedback returned and revision requested notifications are idempotent with correct targets', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Essay draft',
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $returnedSubmission = Submission::factory()->forAssignment($assignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDay(),
    ]);
    $returnedGrade = AssignmentGrade::factory()->forSubmission($returnedSubmission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'returned_at' => now(),
    ]);
    $revisionAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Essay revision',
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $revisionSubmission = Submission::factory()->forAssignment($revisionAssignment, $student)->create([
        'attempt_no' => 2,
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDay(),
        'is_current' => false,
    ]);
    $revisionGrade = AssignmentGrade::factory()->forSubmission($revisionSubmission)->create([
        'status' => AssignmentGradeStatus::NeedsRevision,
        'returned_at' => now(),
    ]);

    $service = app(StudentNotificationTriggerService::class);
    $service->notifyFeedbackAvailable($returnedGrade);
    $service->notifyFeedbackAvailable($returnedGrade);
    $service->notifyFeedbackAvailable($revisionGrade);
    $service->notifyFeedbackAvailable($revisionGrade);

    $notifications = $student->notifications()->latest()->get();

    expect($notifications)->toHaveCount(2)
        ->and($notifications->pluck('type')->all())->toContain('lms.student.feedback_returned')
        ->and($notifications->pluck('type')->all())->toContain('lms.student.revision_requested')
        ->and($notifications->firstWhere('type', 'lms.student.feedback_returned')->data['url'])->toBe(route('lms.student.feedback.show', $returnedGrade->id, false))
        ->and($notifications->firstWhere('type', 'lms.student.revision_requested')->data['url'])->toBe(route('lms.student.feedback.show', $revisionGrade->id, false));
});

test('quiz result available notification targets quiz result and does not duplicate', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'source_type' => AssignmentSourceType::Quiz,
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $attempt = QuizAttempt::factory()->forAssignment($assignment)->graded()->create([
        'learner_id' => $student->id,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => AssignmentGradeStatus::Graded,
        'score' => 8,
        'max_score' => 10,
        'graded_at' => now(),
    ]);

    $service = app(StudentNotificationTriggerService::class);
    $service->notifyQuizResultAvailable($grade);
    $service->notifyQuizResultAvailable($grade);

    $notification = $student->notifications()->firstOrFail();

    expect($student->notifications()->count())->toBe(1)
        ->and($notification->type)->toBe('lms.student.quiz_result_available')
        ->and($notification->data['source_type'])->toBe('lms_quiz_attempt')
        ->and($notification->data['source_id'])->toBe($attempt->id)
        ->and($notification->data['url'])->toBe(route('lms.student.quiz-attempts.result', $attempt->id, false));
});

test('student cannot see another learners lms notifications and can mark own as read', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $otherStudent = User::factory()->create(['company_id' => $classroom->company_id]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'company_id' => $classroom->company_id,
        'user_id' => $otherStudent->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
        'due_at' => now()->addHour(),
    ]);

    app(StudentNotificationTriggerService::class)->syncDeadlineNotifications($otherStudent);

    expect(app(NotificationCenterService::class)->summary($student)['unreadCount'])->toBe(0)
        ->and(app(NotificationCenterService::class)->summary($otherStudent)['unreadCount'])->toBe(1);

    app(StudentNotificationTriggerService::class)->syncDeadlineNotifications($student);
    $notification = $student->notifications()->firstOrFail();

    $this->actingAs($student)
        ->post(route('notifications.read', ['notification' => $notification->id]))
        ->assertRedirect();

    expect($assignment->exists)->toBeTrue()
        ->and(app(NotificationCenterService::class)->summary($student)['unreadCount'])->toBe(0)
        ->and($notification->fresh()->read_at)->not->toBeNull();
});
