<?php

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Models\Rubric;
use Modules\LMS\Models\RubricCriterion;
use Modules\LMS\Models\Submission;
use Modules\LMS\Models\SubmissionReview;
use Spatie\Permission\Models\Permission as SpatiePermission;

todo('teacher can publish a manual writing assignment for a classroom');
todo('teacher can publish a quiz-backed assignment from a quiz version');
todo('assignment due date drives overdue learner state');
todo('learner can submit markdown answer for assignment');
todo('learner can attach uploaded media file to submission');
todo('submission attempts keep only one current non-cancelled attempt');
todo('teacher can grade a submitted assignment');
todo('teacher can return feedback to learner');
todo('teacher can grade with rubric criteria and total score');
todo('pending grade is created for submitted work awaiting review');
todo('returned grade remains readable after assignment is archived');

test('teacher gradebook summarizes filters and routes review workflow actions', function () {
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    SpatiePermission::findOrCreate(Permission::LmsGradeManage->value);
    $teacher->givePermissionTo(Permission::LmsGradeManage->value);
    $learner = User::factory()->for($company)->create([
        'name' => 'Aiko Student',
        'email' => 'aiko@example.com',
    ]);
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    $submittedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Submitted essay',
        'status' => AssignmentStatus::Published,
    ]);
    $submitted = Submission::factory()->forAssignment($submittedAssignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subHours(3),
    ]);
    $submittedGrade = AssignmentGrade::factory()->forSubmission($submitted)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);
    $resubmittedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Resubmitted essay',
        'status' => AssignmentStatus::Published,
    ]);
    $resubmitted = Submission::factory()->forAssignment($resubmittedAssignment, $learner)->create([
        'status' => SubmissionStatus::Resubmitted,
        'submitted_at' => now()->subHour(),
        'attempt_no' => 2,
    ]);
    AssignmentGrade::factory()->forSubmission($resubmitted)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);
    $needsRevisionAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Needs revision essay',
        'status' => AssignmentStatus::Published,
    ]);
    $needsRevision = Submission::factory()->forAssignment($needsRevisionAssignment, $learner)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
    ]);
    AssignmentGrade::factory()->forSubmission($needsRevision)->create([
        'status' => AssignmentGradeStatus::NeedsRevision,
    ]);
    $gradedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Graded essay',
        'status' => AssignmentStatus::Published,
    ]);
    $graded = Submission::factory()->forAssignment($gradedAssignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subDays(3),
    ]);
    AssignmentGrade::factory()->forSubmission($graded)->create([
        'status' => AssignmentGradeStatus::Graded,
        'graded_at' => now(),
    ]);
    $missingAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Missing essay',
        'status' => AssignmentStatus::Published,
        'due_at' => now()->subDay(),
    ]);
    $quizAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Manual quiz',
        'source_type' => AssignmentSourceType::Quiz,
        'status' => AssignmentStatus::Published,
    ]);
    $attempt = QuizAttempt::factory()->forAssignment($quizAssignment)->submitted()->create([
        'learner_id' => $learner->id,
    ]);
    $quizSubmission = Submission::factory()->forAssignment($quizAssignment, $learner)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subHours(2),
    ]);
    $quizGrade = AssignmentGrade::factory()->forSubmission($quizSubmission)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => AssignmentGradeStatus::Pending,
    ]);

    $response = $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.index', [
            'classroom' => $classroom,
            'tab' => 'all',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/gradebook', false)
            ->where('summary.pendingReview', 3)
            ->where('summary.resubmitted', 1)
            ->where('summary.needsRevision', 1)
            ->where('summary.missing', 1)
            ->where('summary.graded', 1)
            ->where('filters.tab', 'all')
            ->where('pagination.total', 6)
        );

    $rows = collect($response->inertiaProps('grades'));
    $submittedRow = $rows->firstWhere('assignmentId', $submittedAssignment->id);
    $resubmittedRow = $rows->firstWhere('assignmentId', $resubmittedAssignment->id);
    $needsRevisionRow = $rows->firstWhere('assignmentId', $needsRevisionAssignment->id);
    $gradedRow = $rows->firstWhere('assignmentId', $gradedAssignment->id);
    $missingRow = $rows->firstWhere('assignmentId', $missingAssignment->id);
    $quizRow = $rows->firstWhere('assignmentId', $quizAssignment->id);

    expect($submittedRow['workflowStatus'])->toBe('submitted')
        ->and($submittedRow['tabs'])->toContain('needs_review')
        ->and($submittedRow['targetUrl'])->toBe(route('lms.classrooms.gradebook.submissions.show', [$classroom, $submitted], false))
        ->and($resubmittedRow['workflowStatus'])->toBe('resubmitted')
        ->and($resubmittedRow['tabs'])->toContain('needs_review', 'resubmitted')
        ->and($needsRevisionRow['workflowStatus'])->toBe('needs_revision')
        ->and($needsRevisionRow['tabs'])->toContain('needs_revision')
        ->and($gradedRow['workflowStatus'])->toBe('graded')
        ->and($gradedRow['tabs'])->not->toContain('needs_review')
        ->and($gradedRow['tabs'])->toContain('graded')
        ->and($missingRow['workflowStatus'])->toBe('missing')
        ->and($missingRow['tabs'])->toContain('missing')
        ->and($quizRow['itemType'])->toBe('quiz')
        ->and($quizRow['targetUrl'])->toBe(route('lms.classrooms.gradebook.quiz-review', [$classroom, $quizGrade], false))
        ->and($quizRow['cta'])->toBe('review_quiz');

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.index', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/gradebook', false)
            ->where('filters.tab', 'needs_review')
            ->where('pagination.total', 3)
        );

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.index', [
            'classroom' => $classroom,
            'assignment_id' => $gradedAssignment->id,
            'tab' => 'all',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/gradebook', false)
            ->where('summary.all', 1)
            ->where('summary.graded', 1)
            ->where('filters.assignment_id', $gradedAssignment->id)
            ->where('filters.tab', 'all')
            ->where('pagination.total', 1)
            ->where('grades.0.assignmentId', $gradedAssignment->id)
        );
});

test('teacher can grade submitted assignment with rubric criteria', function () {
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    SpatiePermission::findOrCreate(Permission::LmsGradeManage->value);
    $teacher->givePermissionTo(Permission::LmsGradeManage->value);
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $learner = User::factory()->for($company)->create();
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create(['max_score' => 20]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create(['max_score' => 20]);
    $rubric = Rubric::factory()->forAssignment($assignment)->create([
        'title' => 'Writing rubric',
        'status' => 'active',
        'max_score' => 20,
    ]);
    $grammar = RubricCriterion::factory()->create([
        'company_id' => $company->id,
        'rubric_id' => $rubric->id,
        'title' => 'Grammar',
        'max_score' => 10,
        'display_order' => 1,
    ]);
    $vocabulary = RubricCriterion::factory()->create([
        'company_id' => $company->id,
        'rubric_id' => $rubric->id,
        'title' => 'Vocabulary',
        'max_score' => 10,
        'display_order' => 2,
    ]);

    $this->actingAs($teacher)
        ->patch(route('lms.classrooms.gradebook.update', [$classroom, $grade]), [
            'max_score' => 20,
            'feedback_md' => 'Strong writing.',
            'rubric_id' => $rubric->id,
            'criterion_scores_json' => [
                ['criterion_id' => $grammar->id, 'score' => 8, 'comment' => 'Minor particle issue.'],
                ['criterion_id' => $vocabulary->id, 'score' => 9, 'comment' => 'Good word choice.'],
            ],
        ])
        ->assertRedirect(route('lms.classrooms.gradebook.index', $classroom));

    expect($grade->fresh())
        ->score->toEqual('17.00')
        ->status->toBe(AssignmentGradeStatus::Graded)
        ->and(SubmissionReview::query()->where('grade_id', $grade->id)->first())
        ->not->toBeNull()
        ->total_score->toEqual('17.00');

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.index', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/gradebook', false)
            ->where('rubrics.0.title', 'Writing rubric')
            ->where('grades.0.assignmentId', $assignment->id)
        );

    $this->actingAs($learner)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->where('rubric.title', 'Writing rubric')
            ->where('rubric.scores.0.title', 'Grammar')
            ->where('rubric.scores.0.score', 8)
        );
});

test('teacher can review manual quiz answers and grade the attempt', function () {
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    SpatiePermission::findOrCreate(Permission::LmsGradeManage->value);
    $teacher->givePermissionTo(Permission::LmsGradeManage->value);
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $learner = User::factory()->for($company)->create();
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create(['max_score' => 10]);
    $attempt = QuizAttempt::factory()
        ->forAssignment($assignment)
        ->submitted()
        ->create([
            'learner_id' => $learner->id,
            'max_score' => 10,
        ]);
    QuizAttemptAnswer::factory()->forAttempt($attempt)->create([
        'question_type' => 'essay',
        'prompt_snapshot_json' => [
            'prompt_md' => 'Explain the grammar pattern.',
            'grading_method' => 'manual',
        ],
        'answer_json' => ['text' => 'Manual response'],
        'is_answered' => true,
        'max_score' => 10,
        'answered_at' => now(),
        'save_sequence' => 1,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'quiz_attempt_id' => $attempt->id,
        'max_score' => 10,
        'status' => AssignmentGradeStatus::Pending,
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.quiz-review', [$classroom, $grade]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/quiz-review', false)
            ->where('grade.id', $grade->id)
            ->where('attempt.id', $attempt->id)
            ->where('answers.0.prompt', 'Explain the grammar pattern.')
            ->where('answers.0.answer.text', 'Manual response')
        );

    $this->actingAs($teacher)
        ->patch(route('lms.classrooms.gradebook.update', [$classroom, $grade]), [
            'score' => 8,
            'max_score' => 10,
            'feedback_md' => 'Good explanation.',
        ])
        ->assertRedirect(route('lms.classrooms.gradebook.index', $classroom));

    expect($grade->fresh())
        ->score->toEqual('8.00')
        ->status->toBe(AssignmentGradeStatus::Graded)
        ->and($attempt->fresh())
        ->status->toBe(QuizAttemptStatus::Graded)
        ->score->toEqual('8.00')
        ->passed->toBeTrue();

    $this->actingAs($teacher)
        ->post(route('lms.classrooms.gradebook.return-feedback', [$classroom, $grade]))
        ->assertRedirect(route('lms.classrooms.gradebook.index', $classroom));

    expect($grade->fresh()->status)->toBe(AssignmentGradeStatus::Returned)
        ->and($attempt->fresh()->score_released_at)->not->toBeNull();
});
