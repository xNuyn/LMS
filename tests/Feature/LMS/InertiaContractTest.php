<?php

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Models\Company;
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
use Modules\LMS\Models\Submission;

todo('management pages receive resource list form options flash state and page specific can props');
todo('teacher dashboard receives only allowed classroom analytics props');
todo('student home receives dedicated student shell props without management navigation');
todo('student class detail props are scoped by active classroom membership');
todo('student learning runtime props include locked resume completion notes and bookmarks state');
todo('student assignment detail props expose draft submit resubmit can flags');
todo('student feedback props expose returned feedback read state and revision action flags');
todo('student progress props include class course and activity summaries');
todo('public invitation landing supports guest and authenticated continuation props');
todo('forbidden not found empty loading and locked states use shared state contracts');

test('student and teacher runtime pages expose required can props', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();

    $this->actingAs($student)
        ->get(route('lms.student.assignments.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/assignments/index', false)
            ->has('assignments')
            ->has('summary')
            ->has('summary.toDoBucket')
            ->has('summary.inReview')
            ->has('summary.results')
            ->has('summary.closed')
        );

    $this->actingAs($student)
        ->get(route('lms.student.feedback.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/index', false)
            ->has('feedback')
            ->has('summary')
            ->has('summary.teacherFeedback')
            ->has('summary.quizResults')
            ->has('summary.gradedResults')
        );

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.viewLearningDashboard', true)
            ->has('progressSummary')
            ->has('activeClasses')
            ->has('upcomingWork')
            ->has('upcomingWork.items')
            ->has('upcomingWork.summary')
            ->has('upcomingWork.summary.overdue')
            ->has('upcomingWork.summary.today')
            ->has('upcomingWork.summary.thisWeek')
            ->has('recentActivity')
            ->has('notificationCenter')
            ->has('notificationCenter.items')
            ->has('notificationCenter.unreadCount')
        );

    $this->actingAs($student)
        ->get(studentCurriculumCourseRoute($classroom, $course))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.viewCourse', true)
            ->has('outline')
            ->has('progress')
        );

    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lesson))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.createNote', true)
            ->where('can.createBookmark', true)
            ->has('notes')
            ->has('bookmarks')
        );

    $this->actingAs($student)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/progress/index', false)
            ->has('activity')
            ->has('overview')
            ->has('byClass')
            ->has('byCourse')
        );
});

test('student feedback detail exposes feedback submission and revision contract props', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDay(),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::NeedsRevision,
        'feedback_md' => 'Please revise.',
        'returned_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->has('grade')
            ->has('submission')
            ->has('revisionRequest')
            ->has('teacherCommentMd')
            ->has('teacherCommentSource')
            ->where('rubric', null)
            ->where('submission.id', $submission->id)
            ->where('teacherCommentMd', 'Please revise.')
            ->where('teacherCommentSource', 'grade')
            ->where('revisionRequest.required', true)
            ->where('can.viewFeedback', true)
            ->where('can.markRead', false)
            ->where('can.startRevision', true)
        );
});

test('teacher review queue exposes review queue contract props', function () {
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    $learner = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.teacher.submissions.ungraded'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/ungraded', false)
            ->has('reviewQueue', 1)
            ->where('reviewQueue.0.id', $submission->id)
            ->has('reviewQueue.0.tabs')
            ->has('reviewQueue.0.targetUrl')
            ->has('summary')
            ->has('summary.toReview')
            ->has('summary.resubmitted')
            ->has('summary.needsRevision')
            ->has('summary.graded')
            ->has('summary.all')
            ->where('can.viewReviewQueue', true)
        );
});

test('teacher gradebook exposes workflow summary and row contract props', function () {
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    $learner = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);
    AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.index', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/gradebook', false)
            ->has('summary')
            ->has('summary.pendingReview')
            ->has('summary.resubmitted')
            ->has('summary.needsRevision')
            ->has('summary.missing')
            ->has('summary.graded')
            ->has('summary.all')
            ->has('filters')
            ->has('filters.assignments', 1)
            ->has('filters.learners', 1)
            ->has('pagination')
            ->has('pagination.total')
            ->where('pagination.total', 1)
            ->has('grades', 1)
            ->has('grades.0.workflowStatus')
            ->has('grades.0.tabs')
            ->has('grades.0.cta')
            ->has('grades.0.targetUrl')
            ->where('grades.0.workflowStatus', 'submitted')
        );
});

test('teacher submission review detail exposes feedback authoring contract props', function () {
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    $learner = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'body_md' => 'Review contract body.',
        'submitted_at' => now(),
    ]);
    AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.submissions.show', [$classroom, $submission]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/submission-review', false)
            ->has('classroom')
            ->has('assignment')
            ->has('learner')
            ->has('submission')
            ->has('submission.files')
            ->has('history')
            ->has('grade')
            ->has('review')
            ->has('rubrics')
            ->has('can')
            ->where('can.returnFeedback', true)
            ->where('can.requestRevision', true)
            ->where('can.saveGrade', true)
        );
});
