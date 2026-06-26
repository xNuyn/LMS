<?php

use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Services\Audit\AuditLogger;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonText;
use Modules\LMS\Models\Submission;
use Modules\LMS\Services\Classroom\ClassroomAssignmentService;
use Modules\LMS\Services\Classroom\ClassroomGradebookService;
use Modules\LMS\Services\Classroom\ClassroomInvitationService;
use Modules\LMS\Services\Content\CoursePublishService;

/**
 * @param  list<array{module: string, event: string, context: array<string, mixed>}>  $events
 */
function bindLmsAuditCapture(array &$events): void
{
    $audit = Mockery::mock(AuditLogger::class);
    $audit
        ->shouldReceive('record')
        ->zeroOrMoreTimes()
        ->andReturnUsing(function (string $module, string $event, array $context) use (&$events): void {
            $events[] = [
                'module' => $module,
                'event' => $event,
                'context' => $context,
            ];
        });

    app()->instance(AuditLogger::class, $audit);
}

test('course publishing writes an LMS audit event with actor and revision context', function () {
    $events = [];
    bindLmsAuditCapture($events);

    $company = Company::factory()->create();
    $actor = User::factory()->for($company)->create();
    app(CompanyContext::class)->set($company);

    $course = Course::factory()->forCompany($company)->create([
        'status' => ContentStatus::Draft,
    ]);
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create();
    LessonText::factory()->forLesson($lesson)->create();

    $revision = app(CoursePublishService::class)->publish($course, $actor);
    $event = collect($events)->firstWhere('event', 'course.published');

    expect($event)->not->toBeNull()
        ->and($event['module'])->toBe('lms')
        ->and($event['context']['actor_id'])->toBe($actor->id)
        ->and($event['context']['company_id'])->toBe($company->id)
        ->and($event['context']['course_id'])->toBe($course->id)
        ->and($event['context']['course_revision_id'])->toBe($revision->id)
        ->and($event['context']['revision_no'])->toBe($revision->revision_no);
});

test('classroom invitation lifecycle writes LMS audit events without token material', function () {
    $events = [];
    bindLmsAuditCapture($events);

    $company = Company::factory()->create();
    $actor = User::factory()->for($company)->create();
    $learner = User::factory()->create([
        'company_id' => null,
        'email' => 'learner@example.test',
    ]);
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    app(CompanyContext::class)->set($company);

    $invitations = app(ClassroomInvitationService::class);
    $revoked = $invitations->create($classroom, $actor, 'first@example.test', ClassroomPosition::Student->value);
    $invitations->revoke($classroom, $revoked['invitation'], $actor);

    $accepted = $invitations->create($classroom, $actor, $learner->email, ClassroomPosition::Student->value);
    $invitations->accept($accepted['token'], $learner);

    $createdEvents = collect($events)->where('event', 'classroom.invitation.created')->values();
    $revokedEvent = collect($events)->firstWhere('event', 'classroom.invitation.revoked');
    $acceptedEvent = collect($events)->firstWhere('event', 'classroom.invitation.accepted');

    expect($createdEvents)->toHaveCount(2)
        ->and($revokedEvent)->not->toBeNull()
        ->and($acceptedEvent)->not->toBeNull()
        ->and($acceptedEvent['context']['actor_id'])->toBe($learner->id)
        ->and($acceptedEvent['context']['classroom_id'])->toBe($classroom->id);

    $createdEvents->each(function (array $event): void {
        expect(array_keys($event['context']))
            ->not->toContain('token')
            ->not->toContain('token_hash');
    });
});

test('assignment lifecycle and grade feedback write LMS audit events', function () {
    $events = [];
    bindLmsAuditCapture($events);

    $company = Company::factory()->create();
    $actor = User::factory()->for($company)->create();
    $learner = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    app(CompanyContext::class)->set($company);

    $assignments = app(ClassroomAssignmentService::class);
    $assignment = $assignments->create($classroom, $actor, [
        'title' => 'Audit writing task',
        'description' => 'Write a short paragraph.',
        'source_type' => 'manual',
        'due_at' => now()->addWeek(),
        'max_score' => 100,
        'pass_score' => 60,
    ]);
    $assignments->publish($assignment, $actor);
    $assignments->close($assignment->fresh(), $actor);
    $assignments->archive($assignment->fresh(), $actor);

    $publishedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($publishedAssignment, $learner)->create();
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create();
    $gradebook = app(ClassroomGradebookService::class);

    $gradebook->update($grade, $actor, [
        'score' => 90,
        'max_score' => 100,
        'feedback_md' => 'Solid work.',
    ]);
    $gradebook->returnFeedback($grade->fresh(), $actor);

    expect(collect($events)->pluck('event')->all())->toContain(
        'classroom.assignment.created',
        'classroom.assignment.published',
        'classroom.assignment.closed',
        'classroom.assignment.archived',
        'assignment.grade.updated',
        'assignment.grade.feedback_returned',
    );
});
