<?php

use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\ProgressStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\Rubric;
use Modules\LMS\Models\RubricCriterion;
use Modules\LMS\Models\Submission;
use Modules\LMS\Models\SubmissionFile;
use Modules\LMS\Models\SubmissionReview;
use Spatie\Permission\Models\Permission as SpatiePermission;

todo('classroom stats aggregate learner counts completion and overdue assignments');
todo('course stats aggregate classroom and direct learner activity');
todo('learner stats summarize progress pending work and unread feedback');
todo('report snapshot stores filters and generated result payload');
todo('report snapshot expires according to configured retention');
todo('report queries are scoped by company context');
todo('teacher sees only classrooms they are allowed to report on');
todo('company admin can export classroom progress report');

test('company admin can view and export promoted organization reports', function () {
    [$admin, $classroom, $learner] = createOrganizationReportFixture();

    $this->actingAs($admin)
        ->get(route('lms.reports.organization.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/reports/organization', false)
            ->where('payload.summary.classrooms', 1)
            ->where('payload.summary.learners', 1)
            ->where('payload.classes.0.id', $classroom->id)
            ->where('payload.learners.0.learnerName', $learner->name)
        );

    $this->actingAs($admin)
        ->get(route('lms.reports.organization.report', 'learners'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/reports/organization', false)
            ->where('report', 'learners')
            ->where('payload.learners.0.learnerName', $learner->name)
        );

    $this->actingAs($admin)
        ->post(route('lms.reports.organization.export'), [
            'report' => 'learners',
        ])
        ->assertRedirect(route('lms.reports.organization.index'));

    $this->assertDatabaseHas('lms_report_snapshots', [
        'company_id' => $classroom->company_id,
        'report_type' => 'learners',
        'status' => 'ready',
        'created_by' => $admin->id,
    ]);
});

test('teacher dashboard aggregates only allowed classroom data', function () {
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $otherClassroom = Classroom::factory()->create([
        'company_id' => $classroom->company_id,
        'name' => 'Hidden Report Class',
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.teacher.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/dashboard', false)
            ->where('summary.classroomCount', 1)
            ->where('summary.learnerCount', 1)
            ->where('classes.0.id', $classroom->id)
            ->where('learnerProgress.0.learnerId', $learner->id)
            ->missing('classes.1')
        );

    $this->actingAs($teacher)
        ->get(route('lms.teacher.classes.analytics', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/analytics', false)
            ->where('classroom.id', $classroom->id)
            ->where('classroom.period', 'current')
            ->where('classroom.position', ClassroomPosition::Teacher->value)
            ->where('classroom.completionRate', 50)
            ->where('summary.classroomCount', 1)
            ->where('learnerProgress.0.learnerId', $learner->id)
        );

    $this->actingAs($teacher)
        ->get(route('lms.teacher.classes.analytics', $otherClassroom))
        ->assertForbidden();
});

test('teacher classes index filters scoped classes by status period year and search', function () {
    [$teacher, $classroom] = createTeacherDashboardFixture();
    $classroom->update([
        'code' => 'CURRENT-N5',
        'name' => 'Current N5 Evening',
        'starts_at' => now()->subMonth(),
        'ends_at' => now()->addMonth(),
    ]);
    $endedClassroom = Classroom::factory()->create([
        'company_id' => $classroom->company_id,
        'code' => 'ENDED-N4',
        'name' => 'Ended N4 Morning',
        'status' => ClassroomStatus::Closed,
        'starts_at' => now()->subMonths(6),
        'ends_at' => now()->subMonth(),
    ]);
    ClassroomMember::factory()->forClassroom($endedClassroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $hiddenClassroom = Classroom::factory()->create([
        'company_id' => $classroom->company_id,
        'name' => 'Hidden Teacher Class',
        'status' => ClassroomStatus::Active,
        'starts_at' => now()->subMonth(),
        'ends_at' => now()->addMonth(),
    ]);
    ClassroomMember::factory()->forClassroom($hiddenClassroom)->create([
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.teacher.classes.index', [
            'period' => 'current',
            'q' => 'Evening',
            'status' => 'active',
            'year' => (string) now()->year,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/classes', false)
            ->where('filters.period', 'current')
            ->where('filters.q', 'Evening')
            ->where('filters.status', 'active')
            ->where('filters.year', (string) now()->year)
            ->where('summary.classroomCount', 1)
            ->where('summary.currentCount', 1)
            ->where('allSummary.classroomCount', 2)
            ->where('classes.0.id', $classroom->id)
            ->where('classes.0.period', 'current')
            ->where('classes.0.position', ClassroomPosition::Teacher->value)
            ->where('classes.0.completionRate', 50)
            ->where('classes.0.activeLearnerCount', 1)
            ->has('options.years')
            ->missing('classes.1')
        );
});

test('teacher report permission is required for teacher class screens', function () {
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.teacher.classes.index'))
        ->assertForbidden();
});

test('teacher dashboard exposes ungraded and overdue queues', function () {
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Essay overdue',
        'status' => AssignmentStatus::Published,
        'due_at' => now()->subDay(),
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.teacher.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/dashboard', false)
            ->where('summary.ungradedSubmissionCount', 1)
            ->where('summary.overdueAssignmentCount', 1)
            ->where('ungradedQueue.0.id', $submission->id)
            ->where('overdueAssignments.0.id', $assignment->id)
        );

    $this->actingAs($teacher)
        ->get(route('lms.teacher.assignments.overdue'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/overdue', false)
            ->where('classes.0.id', $classroom->id)
            ->where('overdueAssignments.0.id', $assignment->id)
            ->where('overdueAssignments.0.classroomId', $classroom->id)
            ->where('overdueAssignments.0.learnerCount', 1)
            ->where('overdueAssignments.0.missingCount', 0)
            ->where('overdueAssignments.0.submittedCount', 1)
        );

    AssignmentGrade::factory()->forSubmission($submission)->create();

    $this->actingAs($teacher)
        ->get(route('lms.teacher.submissions.ungraded'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/ungraded', false)
            ->where('classes.0.id', $classroom->id)
            ->has('ungradedQueue', 1)
        );
});

test('teacher review queue scopes rows and groups review states', function () {
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Essay review',
        'status' => AssignmentStatus::Published,
        'due_at' => now()->addDay(),
    ]);
    $resubmissionAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Revision essay',
        'status' => AssignmentStatus::Published,
    ]);
    $needsRevisionAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Needs fixes',
        'status' => AssignmentStatus::Published,
    ]);
    $gradedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Already graded',
        'status' => AssignmentStatus::Published,
    ]);
    $submitted = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subHours(3),
    ]);
    $resubmitted = Submission::factory()->forAssignment($resubmissionAssignment, $learner)->create([
        'status' => SubmissionStatus::Resubmitted,
        'submitted_at' => now()->subHours(2),
        'attempt_no' => 2,
    ]);
    $needsRevision = Submission::factory()->forAssignment($needsRevisionAssignment, $learner)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
    ]);
    AssignmentGrade::factory()->forSubmission($needsRevision)->create([
        'status' => AssignmentGradeStatus::NeedsRevision,
        'returned_at' => now()->subDay(),
    ]);
    $graded = Submission::factory()->forAssignment($gradedAssignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subDays(3),
    ]);
    AssignmentGrade::factory()->forSubmission($graded)->create([
        'status' => AssignmentGradeStatus::Graded,
        'graded_at' => now(),
    ]);

    $hiddenClassroom = Classroom::factory()->create([
        'company_id' => $classroom->company_id,
        'name' => 'Hidden Review Class',
    ]);
    $hiddenAssignment = ClassroomAssignment::factory()->forClassroom($hiddenClassroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    Submission::factory()->forAssignment($hiddenAssignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);
    $otherCompany = Company::factory()->create();
    $crossCompanyLearner = User::factory()->for($otherCompany)->create();
    $crossCompanyClassroom = Classroom::factory()->create([
        'company_id' => $otherCompany->id,
        'name' => 'Cross Company Review Class',
    ]);
    ClassroomMember::factory()->forClassroom($crossCompanyClassroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($crossCompanyClassroom)->create([
        'user_id' => $crossCompanyLearner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $crossCompanyAssignment = ClassroomAssignment::factory()->forClassroom($crossCompanyClassroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    Submission::factory()->forAssignment($crossCompanyAssignment, $crossCompanyLearner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.teacher.submissions.ungraded'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/ungraded', false)
            ->where('summary.toReview', 2)
            ->where('summary.resubmitted', 1)
            ->where('summary.needsRevision', 1)
            ->where('summary.graded', 1)
            ->where('summary.all', 4)
            ->where('classes.0.id', $classroom->id)
            ->where('reviewQueue.0.id', $resubmitted->id)
            ->where('reviewQueue.0.primaryTab', 'resubmitted')
            ->where('reviewQueue.0.cta', 'continue_grading')
            ->where('reviewQueue.0.targetUrl', route('lms.classrooms.gradebook.submissions.show', [$classroom, $resubmitted], false))
            ->where('reviewQueue.1.id', $submitted->id)
            ->where('reviewQueue.1.primaryTab', 'to_review')
            ->where('reviewQueue.1.cta', 'review_submission')
            ->where('reviewQueue.1.targetUrl', route('lms.classrooms.gradebook.submissions.show', [$classroom, $submitted], false))
            ->where('reviewQueue.2.id', $needsRevision->id)
            ->where('reviewQueue.2.primaryTab', 'needs_revision')
            ->where('reviewQueue.3.id', $graded->id)
            ->where('reviewQueue.3.primaryTab', 'graded')
            ->has('ungradedQueue', 2)
        );
});

test('teacher can open submission review detail with body files attempt and rubric context', function () {
    Storage::fake(config('filesystems.default', 'local'));
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Essay review detail',
        'status' => AssignmentStatus::Published,
        'max_score' => 10,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'body_md' => 'Submitted essay body.',
        'attempt_no' => 2,
        'submitted_at' => now()->subHour(),
    ]);
    $asset = MediaAsset::factory()->create([
        'company_id' => $classroom->company_id,
        'disk' => config('filesystems.default', 'local'),
        'path' => 'lms/test/essay-review.pdf',
        'original_name' => 'essay-review.pdf',
        'uploaded_by' => $learner->id,
    ]);
    Storage::disk($asset->disk)->put($asset->path, 'PDF body');
    SubmissionFile::factory()->create([
        'company_id' => $classroom->company_id,
        'submission_id' => $submission->id,
        'media_asset_id' => $asset->id,
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Pending,
        'score' => null,
        'max_score' => 10,
    ]);
    $rubric = Rubric::factory()->forAssignment($assignment)->create([
        'company_id' => $classroom->company_id,
        'title' => 'Writing rubric',
    ]);
    $criterion = RubricCriterion::factory()->create([
        'company_id' => $classroom->company_id,
        'rubric_id' => $rubric->id,
        'title' => 'Content',
        'max_score' => 5,
    ]);
    SubmissionReview::factory()->forGrade($grade)->create([
        'company_id' => $classroom->company_id,
        'rubric_id' => $rubric->id,
        'criterion_scores_json' => [[
            'criterion_id' => $criterion->id,
            'title' => 'Content',
            'score' => 4,
            'max_score' => 5,
            'comment' => 'Clear argument.',
        ]],
        'total_score' => 4,
        'review_md' => 'Draft teacher note.',
        'reviewed_by' => $teacher->id,
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.submissions.show', [$classroom, $submission]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/submission-review', false)
            ->where('classroom.id', $classroom->id)
            ->where('assignment.id', $assignment->id)
            ->where('learner.id', $learner->id)
            ->where('submission.id', $submission->id)
            ->where('submission.bodyMd', 'Submitted essay body.')
            ->where('submission.attemptNo', 2)
            ->where('submission.files.0.name', 'essay-review.pdf')
            ->where('submission.files.0.downloadUrl', route('lms.media.download', $asset, false))
            ->where('grade.id', $grade->id)
            ->where('review.reviewMd', 'Draft teacher note.')
            ->where('rubrics.0.id', $rubric->id)
            ->where('rubrics.0.criteria.0.title', 'Content')
            ->where('can.returnFeedback', true)
            ->where('can.requestRevision', true)
        );
});

test('teacher review detail exposes empty body and hides rubric when none exists', function () {
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Text optional review',
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'body_md' => null,
        'submitted_at' => now()->subHour(),
    ]);
    AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.submissions.show', [$classroom, $submission]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/submission-review', false)
            ->where('submission.id', $submission->id)
            ->where('submission.bodyMd', null)
            ->has('submission.files', 0)
            ->has('rubrics', 0)
        );
});

test('teacher cannot open submission review detail outside assigned classroom or company', function () {
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $hiddenClassroom = Classroom::factory()->create([
        'company_id' => $classroom->company_id,
        'name' => 'Hidden Detail Class',
    ]);
    $hiddenAssignment = ClassroomAssignment::factory()->forClassroom($hiddenClassroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    $hiddenSubmission = Submission::factory()->forAssignment($hiddenAssignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
    ]);
    $otherCompany = Company::factory()->create();
    $crossCompanyLearner = User::factory()->for($otherCompany)->create();
    $crossCompanyClassroom = Classroom::factory()->create([
        'company_id' => $otherCompany->id,
    ]);
    ClassroomMember::factory()->forClassroom($crossCompanyClassroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $crossCompanyAssignment = ClassroomAssignment::factory()->forClassroom($crossCompanyClassroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    $crossCompanySubmission = Submission::factory()->forAssignment($crossCompanyAssignment, $crossCompanyLearner)->create([
        'status' => SubmissionStatus::Submitted,
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.submissions.show', [$hiddenClassroom, $hiddenSubmission]))
        ->assertForbidden();

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.submissions.show', [$crossCompanyClassroom, $crossCompanySubmission]))
        ->assertForbidden();
});

test('teacher can return feedback from submission review and queue moves item to graded', function () {
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Essay return',
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'body_md' => 'Submitted answer.',
        'submitted_at' => now()->subHour(),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);

    $this->actingAs($teacher)
        ->post(route('lms.classrooms.gradebook.return-review', [$classroom, $grade]), [
            'score' => 8,
            'max_score' => 10,
            'feedback_md' => 'Good structure.',
        ])
        ->assertRedirect(route('lms.classrooms.gradebook.submissions.show', [$classroom, $submission]));

    $this->assertDatabaseHas('lms_assignment_grades', [
        'id' => $grade->id,
        'status' => AssignmentGradeStatus::Returned->value,
        'feedback_md' => 'Good structure.',
        'returned_by' => $teacher->id,
    ]);
    $this->assertDatabaseHas('lms_submissions', [
        'id' => $submission->id,
        'status' => SubmissionStatus::Returned->value,
    ]);

    expect($learner->notifications()->where('type', 'lms.student.feedback_returned')->count())->toBe(1)
        ->and($learner->notifications()->where('type', 'lms.student.revision_requested')->count())->toBe(0);

    $this->actingAs($teacher)
        ->get(route('lms.teacher.submissions.ungraded'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.toReview', 0)
            ->where('summary.graded', 1)
            ->where('reviewQueue.0.primaryTab', 'graded')
            ->where('reviewQueue.0.cta', 'view_feedback')
        );

    $this->actingAs($learner)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->where('teacherCommentMd', 'Good structure.')
            ->where('teacherCommentSource', 'grade')
        );
});

test('teacher can request revision without also creating feedback returned notification', function () {
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Essay revision request',
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Resubmitted,
        'body_md' => 'Updated answer.',
        'attempt_no' => 2,
        'submitted_at' => now()->subHour(),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);

    $this->actingAs($teacher)
        ->post(route('lms.classrooms.gradebook.request-revision', [$classroom, $grade]), [
            'score' => 6,
            'max_score' => 10,
            'feedback_md' => 'Please revise the examples.',
        ])
        ->assertRedirect(route('lms.classrooms.gradebook.submissions.show', [$classroom, $submission]));

    $this->assertDatabaseHas('lms_assignment_grades', [
        'id' => $grade->id,
        'status' => AssignmentGradeStatus::NeedsRevision->value,
        'feedback_md' => 'Please revise the examples.',
        'returned_by' => $teacher->id,
    ]);
    $this->assertDatabaseHas('lms_submissions', [
        'id' => $submission->id,
        'status' => SubmissionStatus::Returned->value,
    ]);

    expect($learner->notifications()->where('type', 'lms.student.revision_requested')->count())->toBe(1)
        ->and($learner->notifications()->where('type', 'lms.student.feedback_returned')->count())->toBe(0);

    $this->actingAs($teacher)
        ->get(route('lms.teacher.submissions.ungraded'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.toReview', 0)
            ->where('summary.needsRevision', 1)
            ->where('reviewQueue.0.primaryTab', 'needs_revision')
        );
});

test('teacher must provide feedback instructions when requesting revision', function () {
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Revision validation',
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'body_md' => 'Needs more examples.',
        'submitted_at' => now()->subHour(),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);

    $this->actingAs($teacher)
        ->from(route('lms.classrooms.gradebook.submissions.show', [$classroom, $submission]))
        ->post(route('lms.classrooms.gradebook.request-revision', [$classroom, $grade]), [
            'score' => 6,
            'max_score' => 10,
            'feedback_md' => '',
        ])
        ->assertRedirect(route('lms.classrooms.gradebook.submissions.show', [$classroom, $submission]))
        ->assertSessionHasErrors('feedback_md');

    $this->assertDatabaseHas('lms_assignment_grades', [
        'id' => $grade->id,
        'status' => AssignmentGradeStatus::Pending->value,
    ]);
});

test('teacher can download files from own classroom submission but not other classroom files', function () {
    Storage::fake(config('filesystems.default', 'local'));
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
    ]);
    $asset = MediaAsset::factory()->create([
        'company_id' => $classroom->company_id,
        'disk' => config('filesystems.default', 'local'),
        'path' => 'lms/test/teacher-download.pdf',
        'original_name' => 'teacher-download.pdf',
        'uploaded_by' => $learner->id,
    ]);
    Storage::disk($asset->disk)->put($asset->path, 'PDF body');
    SubmissionFile::factory()->create([
        'company_id' => $classroom->company_id,
        'submission_id' => $submission->id,
        'media_asset_id' => $asset->id,
    ]);
    $otherClassroom = Classroom::factory()->create([
        'company_id' => $classroom->company_id,
    ]);
    $otherLearner = User::factory()->for($teacher->company)->create();
    $otherAssignment = ClassroomAssignment::factory()->forClassroom($otherClassroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    $otherSubmission = Submission::factory()->forAssignment($otherAssignment, $otherLearner)->create([
        'status' => SubmissionStatus::Submitted,
    ]);
    $otherAsset = MediaAsset::factory()->create([
        'company_id' => $classroom->company_id,
        'disk' => config('filesystems.default', 'local'),
        'path' => 'lms/test/other-download.pdf',
        'original_name' => 'other-download.pdf',
        'uploaded_by' => $otherLearner->id,
    ]);
    Storage::disk($otherAsset->disk)->put($otherAsset->path, 'Other PDF body');
    SubmissionFile::factory()->create([
        'company_id' => $classroom->company_id,
        'submission_id' => $otherSubmission->id,
        'media_asset_id' => $otherAsset->id,
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.media.download', $asset))
        ->assertSuccessful();

    $this->actingAs($teacher)
        ->get(route('lms.media.download', $otherAsset))
        ->assertForbidden();
});

test('assistant teacher can view review queue for assigned classroom', function () {
    [$teacher, $classroom, $learner] = createTeacherDashboardFixture();
    $assistant = User::factory()->for($teacher->company)->create();
    SpatiePermission::findOrCreate(Permission::LmsReportTeacherView->value);
    $assistant->givePermissionTo(Permission::LmsReportTeacherView->value);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $assistant->id,
        'position_code' => ClassroomPosition::AssistantTeacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);

    $this->actingAs($assistant)
        ->get(route('lms.teacher.submissions.ungraded'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/ungraded', false)
            ->where('summary.toReview', 1)
            ->where('summary.all', 1)
            ->where('reviewQueue.0.id', $submission->id)
        );
});

/**
 * @return array{0: User, 1: Classroom, 2: User}
 */
function createTeacherDashboardFixture(): array
{
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    SpatiePermission::findOrCreate(Permission::LmsReportTeacherView->value);
    $teacher->givePermissionTo(Permission::LmsReportTeacherView->value);

    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
        'name' => 'N5 Teacher Report',
        'starts_at' => now()->subWeek(),
        'ends_at' => now()->addMonths(3),
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $learner = User::factory()->for($company)->create();
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $course = Course::factory()->forCompany($company)->create();
    Progress::factory()->create([
        'company_id' => $company->id,
        'user_id' => $learner->id,
        'classroom_id' => $classroom->id,
        'course_id' => $course->id,
        'completed_lessons' => 2,
        'total_lessons' => 4,
        'progress_percent' => 50,
        'status' => ProgressStatus::InProgress,
        'last_activity_at' => now(),
    ]);

    return [$teacher, $classroom, $learner];
}

/**
 * @return array{0: User, 1: Classroom, 2: User}
 */
function createOrganizationReportFixture(): array
{
    $company = Company::factory()->create();
    $admin = User::factory()->for($company)->create();
    SpatiePermission::findOrCreate(Permission::LmsReportOrganizationView->value);
    $admin->givePermissionTo(Permission::LmsReportOrganizationView->value);
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'name' => 'Organization N5',
    ]);
    $learner = User::factory()->for($company)->create();
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $course = Course::factory()->forCompany($company)->create();
    Progress::factory()->create([
        'company_id' => $company->id,
        'user_id' => $learner->id,
        'classroom_id' => $classroom->id,
        'course_id' => $course->id,
        'progress_percent' => 75,
        'completed_lessons' => 3,
        'total_lessons' => 4,
        'status' => ProgressStatus::InProgress,
        'last_activity_at' => now(),
    ]);

    return [$admin, $classroom, $learner];
}
