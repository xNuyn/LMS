<?php

use Database\Seeders\LmsJapaneseClassSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\CourseRevisionStatus;
use Modules\LMS\Enums\LessonAttemptStatus;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Enums\ProgressStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Bookmark;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\EngagementEvent;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonAttempt;
use Modules\LMS\Models\LessonFlashcardBinding;
use Modules\LMS\Models\LessonQuizBinding;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\Note;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizVersion;
use Modules\LMS\Models\Rubric;
use Modules\LMS\Models\RubricCriterion;
use Modules\LMS\Models\Submission;
use Modules\LMS\Models\SubmissionFile;
use Modules\LMS\Models\SubmissionReview;
use Modules\LMS\Notifications\StudentLmsNotification;

todo('learner can enroll through classroom course assignment');
todo('learner can enroll directly without company context');
todo('enrollment uniqueness differs for classroom and direct learning');
todo('learner lesson attempt records start complete and time spent');
todo('lesson completion updates course progress counters');
todo('learner can bookmark a course lesson');
todo('learner can create private notes on a lesson');
todo('learner progress reflects at risk inactive state');
todo('completed course stores completion timestamp');
todo('deleted lesson does not erase learner attempt history unexpectedly');

test('student with no company can view own portal without management shell data', function () {
    $student = User::factory()->create(['company_id' => null]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/home', false)
            ->where('activeClasses', [])
            ->where('progressSummary.activeCourses', 0)
            ->where('can.viewLearningDashboard', true)
        );
});

test('student home prioritizes actionable assignments and exposes learning context', function () {
    [$student, $classroom, $course, $firstLesson] = createStudentRuntimeFixture();
    $student->forceFill(['name' => 'Mina Student'])->save();
    $secondLesson = Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'display_order' => 2,
        'status' => 'published',
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Week 1 Quiz',
        'source_type' => AssignmentSourceType::Quiz,
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
        'due_at' => now()->addDays(2),
    ]);
    AssignmentGrade::factory()->create([
        'company_id' => $classroom->company_id,
        'classroom_id' => $classroom->id,
        'assignment_id' => $assignment->id,
        'learner_id' => $student->id,
        'status' => AssignmentGradeStatus::Returned,
        'returned_at' => now()->subHour(),
    ]);
    Progress::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'classroom_id' => $classroom->id,
        'progress_percent' => 50,
        'completed_lessons' => 1,
        'total_lessons' => 2,
        'status' => ProgressStatus::InProgress,
        'last_activity_at' => now()->subDay(),
    ]);
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
    LessonAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'lesson_id' => $firstLesson->id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => $classroomCourse->id,
        'status' => LessonAttemptStatus::Completed,
        'started_at' => now()->subDays(2),
        'completed_at' => now()->subDay(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/home', false)
            ->where('learner.name', 'Mina Student')
            ->where('progressSummary.completedLessons', 1)
            ->where('progressSummary.totalLessons', 2)
            ->where('openAssignmentCount', 1)
            ->where('nextAction.type', 'assignment')
            ->where('nextAction.id', $assignment->id)
            ->where('nextAction.itemType', 'quiz')
            ->where('nextAction.action', 'start_quiz')
            ->where('nextAction.classroomName', $classroom->name)
            ->where('nextActions.0.deadlineBucket', 'this_week')
            ->where('continueLearningItems.0.action', 'continue')
            ->where('continueLearningItems.0.resumeLesson.id', $secondLesson->id)
            ->where('feedbackSummary.count', 1)
            ->where('feedbackSummary.items.0.assignmentTitle', 'Week 1 Quiz')
            ->has('recentActivity', 0)
        );
});

test('draft classroom is hidden from learner runtime even with active membership', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $classroom->forceFill(['status' => 'draft'])->save();
    ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Draft Class Assignment',
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
        'due_at' => now()->addDay(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/home', false)
            ->where('activeClasses', [])
            ->where('activeCourses', [])
            ->where('openAssignmentCount', 0)
        );

    $this->actingAs($student)
        ->get(route('lms.student.classes.show', $classroom))
        ->assertForbidden();

    $assignment = ClassroomAssignment::query()
        ->where('classroom_id', $classroom->id)
        ->firstOrFail();

    $this->actingAs($student)
        ->get(route('lms.student.assignments.show', $assignment))
        ->assertForbidden();
});

test('scheduled active classroom is visible but locks learner actions until start time', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    $classroom->forceFill([
        'status' => 'active',
        'starts_at' => now()->addDays(3),
        'ends_at' => now()->addMonths(2),
    ])->save();
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->firstOrFail();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Scheduled Class Assignment',
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
        'due_at' => now()->addWeek(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/home', false)
            ->has('activeClasses', 1)
            ->where('activeClasses.0.id', $classroom->id)
            ->where('activeClasses.0.availability.status', 'upcoming')
            ->where('activeCourses', [])
            ->where('openAssignmentCount', 0)
        );

    $this->actingAs($student)
        ->get(route('lms.student.classes.show', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/classes/show', false)
            ->where('classroom.availability.status', 'upcoming')
            ->where('classroom.availability.canAccessLearning', false)
            ->where('can.viewCurriculum', false)
            ->where('curriculum.0.locked', true)
            ->where('assignments.0.locked', true)
            ->where('nextAction', null)
        );

    $this->actingAs($student)
        ->get(route('lms.student.classes.curriculum.show', [$classroom, $classroomCourse]))
        ->assertForbidden();

    $this->actingAs($student)
        ->get(route('lms.student.classes.curriculum.lessons.show', [$classroom, $classroomCourse, $lesson->id]))
        ->assertForbidden();

    $this->actingAs($student)
        ->get(route('lms.student.assignments.show', $assignment))
        ->assertForbidden();
});

test('ended active classroom stays visible as read only history', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    $classroom->forceFill([
        'status' => 'active',
        'starts_at' => now()->subMonths(2),
        'ends_at' => now()->subDay(),
    ])->save();
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->firstOrFail();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Ended Class Assignment',
        'status' => AssignmentStatus::Published,
        'published_at' => now()->subWeek(),
        'due_at' => now()->subDays(2),
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subDays(3),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'feedback_md' => 'Good work before the class ended.',
        'returned_at' => now()->subDay(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.classes.show', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/classes/show', false)
            ->where('classroom.availability.status', 'ended')
            ->where('classroom.availability.canAccessLearning', false)
            ->where('curriculum.0.locked', true)
            ->where('assignments.0.locked', true)
            ->where('nextAction', null)
        );

    $this->actingAs($student)
        ->get(route('lms.student.assignments.show', $assignment))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/assignments/show', false)
            ->where('assignment.id', $assignment->id)
            ->where('can.submit', false)
            ->where('can.resubmit', false)
            ->where('can.startQuiz', false)
        );

    $this->actingAs($student)
        ->get(route('lms.student.feedback.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/index', false)
            ->where('feedback.0.id', $grade->id)
            ->where('feedback.0.feedbackMd', 'Good work before the class ended.')
        );

    $this->actingAs($student)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful();

    $this->actingAs($student)
        ->get(route('lms.student.classes.curriculum.show', [$classroom, $classroomCourse]))
        ->assertForbidden();

    $this->actingAs($student)
        ->get(route('lms.student.classes.curriculum.lessons.show', [$classroom, $classroomCourse, $lesson->id]))
        ->assertForbidden();

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'action' => 'submit',
            'body_md' => 'Late update',
        ])
        ->assertForbidden();
});

test('student home prioritizes needs revision before lessons', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Rewrite request',
        'status' => AssignmentStatus::Published,
        'published_at' => now()->subDay(),
        'due_at' => null,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
    ]);
    AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::NeedsRevision,
        'returned_at' => now()->subHour(),
    ]);
    Progress::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'classroom_id' => $classroom->id,
        'progress_percent' => 0,
        'completed_lessons' => 0,
        'total_lessons' => 1,
        'status' => ProgressStatus::NotStarted,
        'last_activity_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/home', false)
            ->where('nextAction.type', 'assignment')
            ->where('nextAction.id', $assignment->id)
            ->where('nextAction.action', 'resubmit_assignment')
            ->where('continueLearningItems.0.resumeLesson.id', $lesson->id)
        );
});

test('student classroom course runtime stays pinned to classroom revision snapshot until upgraded', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
    $firstRevision = CourseRevision::query()->findOrFail($classroomCourse->course_revision_id);
    $firstRevision->forceFill(['status' => CourseRevisionStatus::Superseded])->save();
    $snapshotLessonTitle = $lesson->title;
    $lesson->textContent?->forceFill(['body_md' => 'Live v2 body'])->save();
    $lesson->forceFill(['title' => 'Live v2 title'])->save();
    $secondRevision = CourseRevision::factory()->forCourse($course)->create([
        'revision_no' => 2,
        'title' => 'Second runtime version',
        'status' => CourseRevisionStatus::Active,
        'snapshot_json' => [
            'course' => [
                'id' => $course->id,
                'title' => 'Runtime v2 course',
            ],
            'modules' => [[
                'id' => $lesson->module_id,
                'title' => 'Runtime module',
                'display_order' => 1,
                'lessons' => [[
                    'id' => $lesson->id,
                    'title' => 'Snapshot v2 title',
                    'lesson_type' => 'text',
                    'display_order' => 1,
                    'estimated_duration_minutes' => $lesson->estimated_duration_minutes,
                    'content' => ['body_md' => 'Snapshot v2 body'],
                ]],
            ]],
        ],
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.classes.curriculum.show', [$classroom, $classroomCourse]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/learning/course', false)
            ->where('course.title', $course->title)
            ->where('outline.0.title', $snapshotLessonTitle)
        );

    $this->actingAs($student)
        ->get(route('lms.student.classes.curriculum.lessons.show', [$classroom, $classroomCourse, $lesson->id]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/learning/lesson', false)
            ->where('lesson.title', $snapshotLessonTitle)
            ->where('content.textMd', 'Lesson text')
        );

    $classroomCourse->forceFill([
        'course_revision_id' => $secondRevision->id,
        'course_snapshot_json' => [
            'course' => [
                'id' => $course->id,
                'title' => 'Runtime v2 course',
                'slug' => $course->slug,
            ],
            'revision' => [
                'id' => $secondRevision->id,
                'revision_no' => 2,
                'title' => $secondRevision->title,
            ],
            'snapshot' => $secondRevision->snapshot_json,
        ],
    ])->save();

    $this->actingAs($student)
        ->get(route('lms.student.classes.curriculum.lessons.show', [$classroom, $classroomCourse, $lesson->id]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/learning/lesson', false)
            ->where('lesson.title', 'Snapshot v2 title')
            ->where('content.textMd', 'Snapshot v2 body')
        );
});

test('student home exposes notification preview and event backed recent activity', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();
    $student->notify(new StudentLmsNotification('feedback_returned', [
        'title' => 'Feedback returned',
        'body' => 'Your teacher returned feedback.',
        'url' => route('lms.student.feedback.index', absolute: false),
        'source_type' => 'lms_assignment_grade',
        'source_id' => fake()->uuid(),
    ]));
    Progress::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'classroom_id' => $classroom->id,
        'progress_percent' => 50,
        'completed_lessons' => 1,
        'total_lessons' => 2,
        'status' => ProgressStatus::InProgress,
        'last_activity_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/home', false)
            ->where('notificationCenter.unreadCount', 1)
            ->where('notificationCenter.items.0.title', 'Feedback returned')
            ->has('recentActivity', 0)
        );

    EngagementEvent::query()->create([
        'company_id' => $classroom->company_id,
        'classroom_id' => $classroom->id,
        'user_id' => $student->id,
        'event_type' => 'lesson_completed',
        'source_type' => 'lesson',
        'source_id' => $lesson->id,
        'occurred_at' => now(),
        'metadata_json' => [
            'title' => $lesson->title,
            'subtitle' => $classroom->name,
            'target_url' => route('lms.student.classes.lessons.show', [$classroom, $lesson], false),
        ],
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/home', false)
            ->where('recentActivity.0.type', 'lesson_completed')
            ->where('recentActivity.0.title', $lesson->title)
            ->where('recentActivity.0.targetUrl', route('lms.student.classes.lessons.show', [$classroom, $lesson], false))
        );
});

test('student home prioritizes unread feedback over undated open work', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    ClassroomAssignment::query()->where('classroom_id', $classroom->id)->delete();
    ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Open work without due date',
        'status' => AssignmentStatus::Published,
        'published_at' => now()->subDay(),
        'due_at' => null,
    ]);
    $feedbackAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Returned speaking task',
        'status' => AssignmentStatus::Published,
        'published_at' => now()->subDays(2),
    ]);
    $submission = Submission::factory()->forAssignment($feedbackAssignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'returned_at' => now()->subHour(),
        'feedback_read_at' => null,
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/home', false)
            ->where('nextAction.type', 'feedback')
            ->where('nextAction.id', $grade->id)
            ->where('upcomingWork.summary.noDueDate', 1)
        );
});

test('student classes and class detail are scoped by active membership', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();
    $student->forceFill(['name' => 'Mina Student'])->save();
    $teacher = User::factory()->create([
        'company_id' => $classroom->company_id,
        'name' => 'Tanaka Sensei',
    ]);
    $classmate = User::factory()->create([
        'company_id' => null,
        'name' => 'Aiko Classmate',
    ]);
    $inactiveClassmate = User::factory()->create([
        'company_id' => null,
        'name' => 'Hidden Classmate',
    ]);
    $otherClassroom = Classroom::factory()->create([
        'company_id' => $classroom->company_id,
        'name' => 'Hidden Classroom',
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $classmate->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $inactiveClassmate->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Suspended,
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.classes.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/classes/index', false)
            ->has('classes', 1)
            ->where('classes.0.id', $classroom->id)
        );

    $this->actingAs($student)
        ->get(route('lms.student.classes.show', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/classes/show', false)
            ->where('classroom.id', $classroom->id)
            ->where('classroom.startsAt', fn (?string $value): bool => $value !== null)
            ->where('curriculum.0.id', $course->id)
            ->where('curriculum.0.progress.totalLessons', 1)
            ->where('curriculum.0.progress.completedLessons', 0)
            ->where('curriculum.0.action', 'start')
            ->where('curriculum.0.resumeLesson.id', $lesson->id)
            ->where('nextAction.type', 'start')
            ->where('nextAction.lesson.id', $lesson->id)
            ->where('progress.totalLessons', 1)
            ->has('members', 3)
            ->where('members.0.name', 'Tanaka Sensei')
            ->where('members.0.position', ClassroomPosition::Teacher->value)
            ->where('members.1.name', 'Aiko Classmate')
            ->where('members.1.isCurrentUser', false)
            ->where('members.2.name', 'Mina Student')
            ->where('members.2.isCurrentUser', true)
        );

    $this->actingAs($student)
        ->get(route('lms.student.classes.show', $otherClassroom))
        ->assertForbidden();
});

test('student class detail ignores stale stored progress and uses lesson attempts as source of truth', function () {
    [$student, $classroom, $course, $firstLesson] = createStudentRuntimeFixture();
    Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'display_order' => 2,
        'status' => 'published',
    ]);
    Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'display_order' => 3,
        'status' => 'published',
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);
    Progress::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'classroom_id' => $classroom->id,
        'progress_percent' => 66.67,
        'completed_lessons' => 2,
        'total_lessons' => 3,
        'status' => ProgressStatus::InProgress,
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.classes.show', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/classes/show', false)
            ->where('curriculum.0.progress.totalLessons', 3)
            ->where('curriculum.0.progress.completedLessons', 0)
            ->where('curriculum.0.progress.completionRate', 0)
            ->where('curriculum.0.action', 'start')
            ->where('curriculum.0.resumeLesson.id', $firstLesson->id)
            ->where('nextAction.type', 'start')
            ->where('nextAction.lesson.id', $firstLesson->id)
            ->where('progress.totalLessons', 3)
            ->where('progress.completedLessons', 0)
        );
});

test('student progress dashboard prioritizes pending work and uses active class course scope', function () {
    [$student, $classroom, $course, $firstLesson] = createStudentRuntimeFixture();
    $secondLesson = Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'display_order' => 2,
        'status' => 'published',
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
        'due_at' => now()->addDays(2),
    ]);
    Progress::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'classroom_id' => $classroom->id,
        'progress_percent' => 50,
        'completed_lessons' => 1,
        'total_lessons' => 2,
        'status' => ProgressStatus::InProgress,
        'last_activity_at' => now()->subHour(),
    ]);
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
    LessonAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'lesson_id' => $firstLesson->id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => $classroomCourse->id,
        'status' => LessonAttemptStatus::Completed,
        'started_at' => now()->subHours(2),
        'completed_at' => now()->subHour(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/progress/index', false)
            ->where('overview.activeClasses', 1)
            ->where('overview.activeCourses', 1)
            ->where('overview.completedLessons', 1)
            ->where('overview.totalLessons', 2)
            ->where('overview.pendingAssignments', 1)
            ->where('nextAction.type', 'assignment')
            ->where('nextAction.id', $assignment->id)
            ->where('pendingAssignments.0.id', $assignment->id)
            ->where('byClass.0.completedLessons', 1)
            ->where('byClass.0.totalLessons', 2)
            ->where('byClass.0.nextAction.type', 'continue')
            ->where('byCourse.0.action', 'continue')
            ->where('byCourse.0.nextLesson.id', $secondLesson->id)
            ->where('activity', [])
        );
});

test('student progress dashboard exposes course next action with action key for UI labels', function () {
    [$student, $classroom, $course, $firstLesson] = createStudentRuntimeFixture();
    $secondLesson = Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'display_order' => 2,
        'status' => 'published',
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
    LessonAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'lesson_id' => $firstLesson->id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => $classroomCourse->id,
        'status' => LessonAttemptStatus::Completed,
        'completed_at' => now()->subHour(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/progress/index', false)
            ->where('nextAction.type', 'course')
            ->where('nextAction.action', 'continue')
            ->where('nextAction.courseId', $course->id)
            ->where('nextAction.lesson.id', $secondLesson->id)
            ->where('byClass.0.nextAction.type', 'continue')
        );
});

test('student home class and progress pages use consistent lesson attempt progress totals', function () {
    [$student, $classroom, $course, $firstLesson] = createStudentRuntimeFixture();
    $secondLesson = Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'display_order' => 2,
        'status' => 'published',
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
    LessonAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'lesson_id' => $firstLesson->id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => $classroomCourse->id,
        'status' => LessonAttemptStatus::Completed,
        'completed_at' => now()->subHour(),
    ]);
    Progress::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'classroom_id' => $classroom->id,
        'progress_percent' => 0,
        'completed_lessons' => 0,
        'total_lessons' => 2,
        'status' => ProgressStatus::NotStarted,
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('progressSummary.completedLessons', 1)
            ->where('progressSummary.totalLessons', 2)
            ->where('continueLearningItems.0.progress.completedLessons', 1)
            ->where('continueLearningItems.0.resumeLesson.id', $secondLesson->id)
        );

    $this->actingAs($student)
        ->get(route('lms.student.classes.show', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('progress.completedLessons', 1)
            ->where('progress.totalLessons', 2)
            ->where('curriculum.0.progress.completedLessons', 1)
            ->where('curriculum.0.resumeLesson.id', $secondLesson->id)
        );

    $this->actingAs($student)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.completedLessons', 1)
            ->where('overview.totalLessons', 2)
            ->where('byCourse.0.completedLessons', 1)
            ->where('byCourse.0.nextLesson.id', $secondLesson->id)
        );
});

test('student class progress is the sum of canonical course progress rows', function () {
    [$student, $classroom, $course, $firstLesson] = createStudentRuntimeFixture();
    $secondCourse = Course::factory()->create([
        'company_id' => $classroom->company_id,
        'status' => 'published',
        'published_at' => now(),
    ]);
    $secondModule = CourseModule::factory()->forCourse($secondCourse)->create([
        'status' => 'published',
    ]);
    $secondCourseLesson = Lesson::factory()->forCourseModule($secondCourse, $secondModule)->create([
        'status' => 'published',
        'display_order' => 1,
    ]);
    $revision = CourseRevision::factory()->forCourse($secondCourse)->create([
        'company_id' => $classroom->company_id,
    ]);
    ClassroomCourse::factory()->forClassroom($classroom)->create([
        'course_id' => $secondCourse->id,
        'course_revision_id' => $revision->id,
        'status' => 'active',
    ]);
    syncStudentRuntimeSnapshot($classroom, $secondCourse);
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();

    LessonAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'lesson_id' => $secondCourseLesson->id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => $classroomCourse->id,
        'status' => LessonAttemptStatus::Completed,
        'completed_at' => now()->subHour(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.classes.show', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('progress.completedLessons', 0)
            ->where('progress.totalLessons', 2)
            ->where('curriculum.0.progress.completedLessons', 0)
            ->where('curriculum.1.progress.completedLessons', 0)
        );

    $this->actingAs($student)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.completedLessons', 0)
            ->where('overview.totalLessons', 2)
            ->where('byClass.0.completedLessons', 0)
            ->where('byClass.0.totalLessons', 2)
        );
});

test('student progress source only counts published lessons across student screens', function () {
    [$student, $classroom, $course, $publishedLesson] = createStudentRuntimeFixture();
    $draftLesson = Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $publishedLesson->module_id,
        'display_order' => 2,
        'status' => 'draft',
    ]);
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
    LessonAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'lesson_id' => $draftLesson->id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => $classroomCourse->id,
        'status' => LessonAttemptStatus::Completed,
        'completed_at' => now()->subHour(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('progressSummary.completedLessons', 0)
            ->where('progressSummary.totalLessons', 1)
            ->where('continueLearningItems.0.resumeLesson.id', $publishedLesson->id)
        );

    $this->actingAs($student)
        ->get(route('lms.student.classes.show', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('progress.completedLessons', 0)
            ->where('progress.totalLessons', 1)
            ->where('curriculum.0.progress.completedLessons', 0)
            ->where('curriculum.0.progress.totalLessons', 1)
        );

    $this->actingAs($student)
        ->get(studentCurriculumCourseRoute($classroom, $course))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->has('outline', 1)
            ->where('outline.0.id', $publishedLesson->id)
            ->where('progress.completedLessons', 0)
            ->where('progress.totalLessons', 1)
        );

    $this->actingAs($student)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.completedLessons', 0)
            ->where('overview.totalLessons', 1)
            ->where('byCourse.0.completedLessons', 0)
            ->where('byCourse.0.totalLessons', 1)
        );
});

test('student course get refreshes counters without moving last activity timestamp', function () {
    [$student, $classroom, $course] = createStudentRuntimeFixture();
    $lastActivityAt = now()->subDays(5)->setMicrosecond(0);
    Progress::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'classroom_id' => $classroom->id,
        'progress_percent' => 0,
        'completed_lessons' => 0,
        'total_lessons' => 1,
        'status' => ProgressStatus::NotStarted,
        'last_activity_at' => $lastActivityAt,
    ]);

    $this->actingAs($student)
        ->get(studentCurriculumCourseRoute($classroom, $course))
        ->assertSuccessful();

    $progress = Progress::query()
        ->where('user_id', $student->id)
        ->where('course_id', $course->id)
        ->where('classroom_id', $classroom->id)
        ->firstOrFail();

    expect($progress->last_activity_at?->eq($lastActivityAt))->toBeTrue();
});

test('student course runtime creates enrollment and lesson completion updates progress', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();

    $this->actingAs($student)
        ->get(studentCurriculumCourseRoute($classroom, $course))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/learning/course', false)
            ->where('course.id', $course->id)
            ->has('outline', 1)
            ->where('outline.0.status', 'current')
            ->where('outline.0.isCurrent', true)
            ->where('outline.0.isNext', false)
            ->where('outline.0.locked', false)
            ->where('progress.completedLessons', 0)
        );

    $this->assertDatabaseHas('lms_enrollments', [
        'user_id' => $student->id,
        'course_id' => $course->id,
        'classroom_id' => $classroom->id,
        'status' => 'active',
    ]);

    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lesson))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/learning/lesson', false)
            ->where('lesson.id', $lesson->id)
            ->where('attempt.status', LessonAttemptStatus::Started->value)
        );

    $startedAt = now()->subMinutes(20)->setMicrosecond(0);
    LessonAttempt::query()
        ->where('user_id', $student->id)
        ->where('lesson_id', $lesson->id)
        ->update([
            'started_at' => $startedAt,
            'time_spent_seconds' => 300,
            'metadata_json' => ['device' => 'mobile'],
        ]);

    $this->actingAs($student)
        ->post(studentCurriculumLessonCompleteRoute($classroom, $lesson), [
            'time_spent_seconds' => 1200,
        ])
        ->assertRedirect(studentCurriculumLessonRoute($classroom, $lesson));

    $attempt = LessonAttempt::query()
        ->where('user_id', $student->id)
        ->where('lesson_id', $lesson->id)
        ->firstOrFail();

    expect($attempt->getAttribute('status'))->toBe(LessonAttemptStatus::Completed)
        ->and($attempt->started_at?->eq($startedAt))->toBeTrue()
        ->and($attempt->time_spent_seconds)->toBe(1200)
        ->and($attempt->metadata_json)->toBe(['device' => 'mobile']);

    $this->assertDatabaseHas('lms_progress', [
        'user_id' => $student->id,
        'course_id' => $course->id,
        'classroom_id' => $classroom->id,
        'completed_lessons' => 1,
        'total_lessons' => 1,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('lms_engagement_events', [
        'user_id' => $student->id,
        'event_type' => 'lesson_completed',
        'source_type' => 'lesson',
        'source_id' => $lesson->id,
    ]);

    $this->actingAs($student)
        ->post(studentCurriculumLessonCompleteRoute($classroom, $lesson))
        ->assertRedirect(studentCurriculumLessonRoute($classroom, $lesson));

    expect(EngagementEvent::query()
        ->where('user_id', $student->id)
        ->where('event_type', 'lesson_completed')
        ->where('source_type', 'lesson')
        ->where('source_id', $lesson->id)
        ->count())->toBe(1);

    $this->actingAs($student)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activity.0.type', 'lesson_completed')
            ->where('activity.0.title', $lesson->title)
            ->where('activity.0.targetUrl', route('lms.student.classes.lessons.show', [$classroom, $lesson], false))
        );
});

test('student course runtime exposes lesson status and learning metadata', function () {
    [$student, $classroom, $course, $firstLesson] = createStudentRuntimeFixture();
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
    $firstLesson->update([
        'title' => 'Khởi động chiến lược: kanji ngữ cảnh',
        'estimated_duration_minutes' => 12,
    ]);
    $flashcardLesson = Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'title' => 'Flashcard thuật ngữ: kanji ngữ cảnh',
        'lesson_type' => LessonType::Flashcard,
        'display_order' => 2,
        'estimated_duration_minutes' => 20,
        'status' => 'published',
    ]);
    LessonFlashcardBinding::factory()->forLesson($flashcardLesson)->create([
        'flashcard_snapshot_json' => [
            'cards' => [
                ['front' => '文脈', 'back' => 'Ngữ cảnh'],
                ['front' => '用例', 'back' => 'Ví dụ sử dụng'],
            ],
        ],
    ]);
    $quizLesson = Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'title' => 'Quiz giữa chương: kanji ngữ cảnh',
        'lesson_type' => LessonType::Quiz,
        'display_order' => 3,
        'estimated_duration_minutes' => 30,
        'status' => 'published',
    ]);
    $quiz = Quiz::factory()->create([
        'company_id' => $classroom->company_id,
        'title' => 'Kanji checkpoint',
    ]);
    $snapshot = [
        'quiz' => ['id' => $quiz->id, 'title' => 'Kanji checkpoint', 'quiz_type' => 'checkpoint'],
        'settings' => ['time_limit_minutes' => 30, 'attempt_limit' => 2],
        'items' => [['id' => 'one'], ['id' => 'two'], ['id' => 'three']],
    ];
    $version = QuizVersion::factory()->forQuiz($quiz)->create([
        'snapshot_json' => $snapshot,
    ]);
    LessonQuizBinding::factory()->create([
        'company_id' => $classroom->company_id,
        'lesson_id' => $quizLesson->id,
        'quiz_id' => $quiz->id,
        'quiz_version_id' => $version->id,
        'quiz_snapshot_json' => $snapshot,
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);
    LessonAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'lesson_id' => $firstLesson->id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => $classroomCourse->id,
        'status' => LessonAttemptStatus::Completed,
        'completed_at' => now(),
    ]);
    LessonAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'user_id' => $student->id,
        'course_id' => $course->id,
        'lesson_id' => $flashcardLesson->id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => $classroomCourse->id,
        'status' => LessonAttemptStatus::Started,
    ]);

    $this->actingAs($student)
        ->get(studentCurriculumCourseRoute($classroom, $course))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/learning/course', false)
            ->where('outline.0.completed', true)
            ->where('outline.0.attemptStatus', LessonAttemptStatus::Completed->value)
            ->where('outline.0.status', 'completed')
            ->where('outline.0.estimatedDurationMinutes', 12)
            ->where('outline.1.id', $flashcardLesson->id)
            ->where('outline.1.attemptStatus', LessonAttemptStatus::Started->value)
            ->where('outline.1.status', 'current')
            ->where('outline.1.isCurrent', true)
            ->where('outline.1.flashcardCount', 2)
            ->where('outline.2.id', $quizLesson->id)
            ->where('outline.2.status', 'not_started')
            ->where('outline.2.isNext', false)
            ->where('outline.2.locked', false)
            ->where('outline.2.quiz.questionCount', 3)
            ->where('outline.2.quiz.timeLimitMinutes', 30)
            ->where('resume.id', $flashcardLesson->id)
        );
});

test('student course runtime exposes one current lesson and marks other started attempts in progress', function () {
    [$student, $classroom, $course, $firstLesson] = createStudentRuntimeFixture();
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
    $secondLesson = Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'display_order' => 2,
        'status' => 'published',
    ]);
    $thirdLesson = Lesson::factory()->create([
        'company_id' => $classroom->company_id,
        'course_id' => $course->id,
        'module_id' => $firstLesson->module_id,
        'display_order' => 3,
        'status' => 'published',
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);

    foreach ([$secondLesson, $thirdLesson] as $lesson) {
        LessonAttempt::factory()->create([
            'company_id' => $classroom->company_id,
            'user_id' => $student->id,
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
            'classroom_id' => $classroom->id,
            'classroom_course_id' => $classroomCourse->id,
            'status' => LessonAttemptStatus::Started,
        ]);
    }

    $this->actingAs($student)
        ->get(studentCurriculumCourseRoute($classroom, $course))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('resume.id', $firstLesson->id)
            ->where('outline.0.status', 'current')
            ->where('outline.0.isCurrent', true)
            ->where('outline.1.status', 'in_progress')
            ->where('outline.1.isCurrent', false)
            ->where('outline.2.status', 'in_progress')
            ->where('outline.2.isCurrent', false)
        );
});

test('student lesson runtime exposes quiz summary props from the published snapshot', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    $lesson->update(['lesson_type' => LessonType::Quiz]);
    $quiz = Quiz::factory()->create([
        'company_id' => $classroom->company_id,
        'title' => 'Kana checkpoint',
    ]);
    $snapshot = [
        'quiz' => [
            'id' => $quiz->id,
            'title' => 'Kana checkpoint',
            'description' => 'Check your kana recognition.',
            'quiz_type' => 'checkpoint',
            'visibility' => 'private',
        ],
        'settings' => [
            'time_limit_minutes' => 20,
            'attempt_limit' => 3,
        ],
        'items' => [
            ['id' => 'question-one'],
            ['id' => 'question-two'],
        ],
    ];
    $version = QuizVersion::factory()->forQuiz($quiz)->create([
        'snapshot_json' => $snapshot,
    ]);
    LessonQuizBinding::factory()->create([
        'company_id' => $classroom->company_id,
        'lesson_id' => $lesson->id,
        'quiz_id' => $quiz->id,
        'quiz_version_id' => $version->id,
        'quiz_snapshot_json' => $snapshot,
    ]);
    syncStudentRuntimeSnapshot($classroom, $lesson->course);

    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lesson))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/learning/lesson', false)
            ->where('content.quizId', $quiz->id)
            ->where('content.quiz.id', $quiz->id)
            ->where('content.quiz.versionId', $version->id)
            ->where('content.quiz.title', 'Kana checkpoint')
            ->where('content.quiz.description', 'Check your kana recognition.')
            ->where('content.quiz.quizType', 'checkpoint')
            ->where('content.quiz.timeLimitMinutes', 20)
            ->where('content.quiz.attemptLimit', 3)
            ->where('content.quiz.questionCount', 2)
        );
});

test('student lesson runtime exposes flashcard content', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    $lesson->update(['lesson_type' => LessonType::Flashcard]);
    LessonFlashcardBinding::factory()->forLesson($lesson)->create([
        'flashcard_snapshot_json' => [
            'cards' => [
                ['front' => 'おはようございます', 'back' => 'Good morning'],
                ['front' => 'ありがとうございます', 'back' => 'Thank you'],
            ],
        ],
    ]);
    syncStudentRuntimeSnapshot($classroom, $lesson->course);

    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lesson))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/learning/lesson', false)
            ->where('lesson.lessonType', LessonType::Flashcard->value)
            ->where('content.flashcards.0.front', 'おはようございます')
            ->where('content.flashcards.0.back', 'Good morning')
            ->where('content.flashcards.1.front', 'ありがとうございます')
            ->where('content.flashcards.1.back', 'Thank you')
        );
});

test('student quiz assignment exposes quiz launch props instead of manual submission actions', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $quiz = Quiz::factory()->create([
        'company_id' => $classroom->company_id,
        'title' => 'Assignment checkpoint',
    ]);
    $snapshot = [
        'quiz' => [
            'id' => $quiz->id,
            'title' => 'Assignment checkpoint',
            'description' => 'Quiz assignment description.',
            'quiz_type' => 'checkpoint',
        ],
        'settings' => [
            'time_limit_minutes' => 10,
            'attempt_limit' => 2,
        ],
        'items' => [
            ['id' => 'item-one'],
        ],
    ];
    $version = QuizVersion::factory()->forQuiz($quiz)->create([
        'snapshot_json' => $snapshot,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'source_type' => AssignmentSourceType::Quiz,
        'source_id' => $quiz->id,
        'source_version_id' => $version->id,
        'source_snapshot_json' => $snapshot,
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.show', $assignment))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/assignments/show', false)
            ->where('assignment.sourceType', 'quiz')
            ->where('assignment.quiz.id', $quiz->id)
            ->where('assignment.quiz.versionId', $version->id)
            ->where('assignment.quiz.title', 'Assignment checkpoint')
            ->where('assignment.quiz.timeLimitMinutes', 10)
            ->where('assignment.quiz.attemptLimit', 2)
            ->where('assignment.quiz.questionCount', 1)
            ->where('can.startQuiz', true)
            ->where('can.saveDraft', false)
            ->where('can.submit', false)
            ->where('can.resubmit', false)
        );
});

test('active non student classroom members cannot use learner runtime', function () {
    [, $classroom, , $lesson] = createStudentRuntimeFixture();
    $observer = User::factory()->create(['company_id' => $classroom->company_id]);

    ClassroomMember::factory()->forClassroom($classroom)->create([
        'company_id' => $classroom->company_id,
        'user_id' => $observer->id,
        'position_code' => ClassroomPosition::Observer,
        'status' => ClassroomMemberStatus::Active,
    ]);

    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $grade = AssignmentGrade::factory()->create([
        'company_id' => $classroom->company_id,
        'classroom_id' => $classroom->id,
        'assignment_id' => $assignment->id,
        'learner_id' => $observer->id,
        'status' => AssignmentGradeStatus::Returned,
        'returned_at' => now(),
    ]);

    $this->actingAs($observer)
        ->get(route('lms.student.classes.show', $classroom))
        ->assertForbidden();

    $this->actingAs($observer)
        ->post(route('lms.student.learning.complete', [$classroom, $lesson]))
        ->assertForbidden();

    $this->actingAs($observer)
        ->post(route('lms.student.notes.store', [$classroom, $lesson]), [
            'body_md' => 'Observer note',
        ])
        ->assertForbidden();

    $this->actingAs($observer)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Observer submission',
            'action' => 'submit',
        ])
        ->assertForbidden();

    $this->actingAs($observer)
        ->post(route('lms.student.feedback.read', $grade))
        ->assertForbidden();
});

test('student owns private notes and bookmarks inside allowed runtime context', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    $otherStudent = User::factory()->create(['company_id' => $classroom->company_id]);

    $this->actingAs($student)
        ->post(route('lms.student.notes.store', [$classroom, $lesson]), [
            'body_md' => 'Remember the grammar pattern.',
        ])
        ->assertRedirect(route('lms.student.classes.lessons.show', [$classroom, $lesson]));

    $note = Note::query()->where('user_id', $student->id)->firstOrFail();

    $this->actingAs($otherStudent)
        ->patch(route('lms.student.notes.update', $note), [
            'body_md' => 'Not allowed.',
        ])
        ->assertForbidden();

    $this->actingAs($student)
        ->post(route('lms.student.bookmarks.store', [$classroom, $lesson]), [
            'title' => 'Important lesson',
        ])
        ->assertRedirect(route('lms.student.classes.lessons.show', [$classroom, $lesson]));

    $bookmark = Bookmark::query()->where('user_id', $student->id)->where('lesson_id', $lesson->id)->firstOrFail();

    expect($bookmark->exists)->toBeTrue();

    ClassroomMember::query()
        ->where('user_id', $student->id)
        ->where('classroom_id', $classroom->id)
        ->update(['status' => ClassroomMemberStatus::Suspended->value]);

    $this->actingAs($student)
        ->patch(route('lms.student.notes.update', $note), [
            'body_md' => 'Membership is no longer active.',
        ])
        ->assertForbidden();

    $this->actingAs($student)
        ->delete(route('lms.student.bookmarks.destroy', $bookmark))
        ->assertForbidden();
});

test('student can draft submit resubmit with files and read returned feedback', function () {
    Storage::fake(config('filesystems.default', 'local'));
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $asset = MediaAsset::factory()->create([
        'company_id' => $classroom->company_id,
        'uploaded_by' => $student->id,
    ]);
    $otherAsset = MediaAsset::factory()->create();
    $sameCompanyOtherLearnerAsset = MediaAsset::factory()->create([
        'company_id' => $classroom->company_id,
        'uploaded_by' => User::factory()->create(['company_id' => $classroom->company_id])->id,
    ]);

    $this->actingAs($student)
        ->post(route('lms.student.assignments.draft', $assignment), [
            'body_md' => 'Draft answer',
            'files' => [UploadedFile::fake()->create('document.pdf', 100, 'application/pdf')],
            'action' => 'save_draft',
        ])
        ->assertRedirect(route('lms.student.assignments.show', $assignment));

    $this->assertDatabaseHas('lms_submissions', [
        'assignment_id' => $assignment->id,
        'learner_id' => $student->id,
        'status' => SubmissionStatus::Draft->value,
    ]);
    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    $submissionFile = SubmissionFile::query()
        ->where('submission_id', $submission->id)
        ->firstOrFail();

    $assetId = $submissionFile->media_asset_id;

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => '   ',
            'sync_existing_files' => true,
            'existing_file_ids' => [],
            'action' => 'submit',
        ])
        ->assertSessionHasErrors('body_md');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Submitted answer',
            'existing_file_ids' => [$assetId],
            'action' => 'submit',
        ])
        ->assertRedirect(route('lms.student.assignments.show', $assignment));

    $submission = Submission::query()->where('assignment_id', $assignment->id)->where('learner_id', $student->id)->firstOrFail();
    $grade = AssignmentGrade::query()->where('assignment_id', $assignment->id)->where('learner_id', $student->id)->firstOrFail();

    expect($submission->getAttribute('status'))->toBe(SubmissionStatus::Submitted)
        ->and($grade->getAttribute('status'))->toBe(AssignmentGradeStatus::Pending);

    expect(EngagementEvent::query()
        ->where('user_id', $student->id)
        ->where('event_type', 'assignment_submitted')
        ->where('source_type', 'submission')
        ->where('source_id', $submission->id)
        ->count())->toBe(1);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.show', $assignment))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('submission.status', SubmissionStatus::Submitted->value)
            ->where('can.saveDraft', false)
            ->where('can.submit', false)
            ->where('can.resubmit', false)
        );

    $submission->update(['status' => SubmissionStatus::Returned, 'returned_at' => now()]);
    $grade->update([
        'status' => AssignmentGradeStatus::Returned,
        'feedback_md' => 'Please revise.',
        'returned_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.show', $assignment))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.saveDraft', false)
            ->where('can.submit', false)
            ->where('can.resubmit', true)
        );

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Wrong endpoint for revision',
            'action' => 'submit',
        ])
        ->assertSessionHasErrors('action');

    expect($submission->fresh()->getAttribute('status'))->toBe(SubmissionStatus::Returned)
        ->and($submission->fresh()->attempt_no)->toBe(1)
        ->and($submission->fresh()->is_current)->toBeTrue();

    $this->actingAs($student)
        ->post(route('lms.student.feedback.read', $grade))
        ->assertRedirect(route('lms.student.feedback.show', $grade));

    expect($grade->fresh()->feedback_read_at)->not->toBeNull();

    $this->actingAs($student)
        ->post(route('lms.student.feedback.read', $grade))
        ->assertRedirect(route('lms.student.feedback.show', $grade));

    expect(EngagementEvent::query()
        ->where('user_id', $student->id)
        ->where('event_type', 'feedback_read')
        ->where('source_type', 'assignment_grade')
        ->where('source_id', $grade->id)
        ->count())->toBe(1);

    $this->actingAs($student)
        ->post(route('lms.student.assignments.resubmit', $assignment), [
            'body_md' => 'Revised answer',
            'action' => 'resubmit',
        ])
        ->assertRedirect(route('lms.student.assignments.show', $assignment));

    $this->assertDatabaseHas('lms_submissions', [
        'assignment_id' => $assignment->id,
        'learner_id' => $student->id,
        'attempt_no' => 2,
        'is_current' => true,
        'status' => SubmissionStatus::Resubmitted->value,
    ]);

    $resubmission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->where('attempt_no', 2)
        ->firstOrFail();

    expect(EngagementEvent::query()
        ->where('user_id', $student->id)
        ->where('event_type', 'assignment_resubmitted')
        ->where('source_type', 'submission')
        ->where('source_id', $resubmission->id)
        ->count())->toBe(1);
});

test('student progress activity uses event records scoped to the learner and sorted newest first', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    $otherStudent = User::factory()->create(['company_id' => $classroom->company_id]);

    ClassroomMember::factory()->forClassroom($classroom)->create([
        'company_id' => $classroom->company_id,
        'user_id' => $otherStudent->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    EngagementEvent::query()->create([
        'company_id' => $classroom->company_id,
        'classroom_id' => $classroom->id,
        'user_id' => $otherStudent->id,
        'event_type' => 'lesson_completed',
        'source_type' => 'lesson',
        'source_id' => $lesson->id,
        'occurred_at' => now()->addMinute(),
        'metadata_json' => [
            'title' => 'Other learner event',
            'target_url' => route('lms.student.classes.lessons.show', [$classroom, $lesson], false),
        ],
    ]);

    EngagementEvent::query()->create([
        'company_id' => $classroom->company_id,
        'classroom_id' => $classroom->id,
        'user_id' => $student->id,
        'event_type' => 'assignment_submitted',
        'source_type' => 'submission',
        'source_id' => fake()->uuid(),
        'occurred_at' => now()->subMinutes(5),
        'metadata_json' => [
            'title' => 'Older submitted work',
            'target_url' => route('lms.student.assignments.index', absolute: false),
        ],
    ]);

    EngagementEvent::query()->create([
        'company_id' => $classroom->company_id,
        'classroom_id' => $classroom->id,
        'user_id' => $student->id,
        'event_type' => 'feedback_read',
        'source_type' => 'assignment_grade',
        'source_id' => fake()->uuid(),
        'occurred_at' => now(),
        'metadata_json' => [
            'title' => 'Latest feedback',
            'target_url' => route('lms.student.feedback.index', absolute: false),
        ],
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->has('activity', 2)
            ->where('activity.0.type', 'feedback_read')
            ->where('activity.0.title', 'Latest feedback')
            ->where('activity.1.type', 'assignment_submitted')
            ->where('activity.1.title', 'Older submitted work')
        );
});

test('student assignment inbox exposes workflow actions dates and feedback links', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $openAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Open writing task',
        'status' => AssignmentStatus::Published,
        'due_at' => now()->addDay(),
        'published_at' => now()->subDays(2),
    ]);
    $draftAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Draft sentence task',
        'status' => AssignmentStatus::Published,
        'due_at' => now()->addDays(3),
        'published_at' => now()->subDays(2),
    ]);
    Submission::factory()->forAssignment($draftAssignment, $student)->create([
        'status' => SubmissionStatus::Draft,
    ]);
    $submittedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Submitted shadowing task',
        'status' => AssignmentStatus::Published,
        'due_at' => now()->addDays(5),
        'published_at' => now()->subDays(3),
    ]);
    Submission::factory()->forAssignment($submittedAssignment, $student)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subDay(),
    ]);
    $returnedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Returned introduction task',
        'status' => AssignmentStatus::Published,
        'due_at' => now()->addDays(4),
        'published_at' => now()->subDays(4),
    ]);
    $returnedSubmission = Submission::factory()->forAssignment($returnedAssignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(3),
        'returned_at' => now()->subDay(),
    ]);
    $returnedGrade = AssignmentGrade::factory()->forSubmission($returnedSubmission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'feedback_md' => 'Review this note.',
        'returned_at' => now()->subDay(),
    ]);
    $needsRevisionAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Needs revision essay',
        'status' => AssignmentStatus::Published,
        'due_at' => now()->addDays(6),
        'published_at' => now()->subDays(4),
    ]);
    $needsRevisionSubmission = Submission::factory()->forAssignment($needsRevisionAssignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(4),
        'returned_at' => now()->subHours(8),
    ]);
    $needsRevisionGrade = AssignmentGrade::factory()->forSubmission($needsRevisionSubmission)->create([
        'status' => AssignmentGradeStatus::NeedsRevision,
        'feedback_md' => 'Please add examples.',
        'returned_at' => now()->subHours(8),
    ]);
    $lateAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Late listening task',
        'status' => AssignmentStatus::Published,
        'due_at' => now()->subDay(),
        'published_at' => now()->subWeek(),
    ]);
    Submission::factory()->forAssignment($lateAssignment, $student)->create([
        'status' => SubmissionStatus::Late,
        'submitted_at' => now()->subHours(2),
    ]);
    $closedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Closed kana task',
        'status' => AssignmentStatus::Closed,
        'due_at' => now()->subDays(2),
        'published_at' => now()->subWeek(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/assignments/index', false)
            ->where('summary.total', 7)
            ->where('summary.toDo', 1)
            ->where('summary.toDoBucket', 2)
            ->where('summary.inReview', 2)
            ->where('summary.results', 2)
            ->where('summary.draft', 1)
            ->where('summary.submitted', 1)
            ->where('summary.late', 1)
            ->where('summary.needsRevision', 1)
            ->where('summary.returned', 1)
            ->where('summary.closed', 1)
            ->where('summary.unreadFeedback', 2)
            ->where('assignments.0.id', $needsRevisionAssignment->id)
            ->where('assignments.0.workflow', 'needs_revision')
            ->where('assignments.0.taskBucket', 'results')
            ->where('assignments.0.action', 'revise_submission')
            ->where('assignments.0.feedbackId', $needsRevisionGrade->id)
            ->where('assignments.0.dateKind', 'returned')
            ->where('assignments.1.id', $openAssignment->id)
            ->where('assignments.1.workflow', 'to_do')
            ->where('assignments.1.taskBucket', 'to_do')
            ->where('assignments.1.action', 'start_assignment')
            ->where('assignments.1.dateKind', 'due')
            ->where('assignments.2.id', $draftAssignment->id)
            ->where('assignments.2.workflow', 'draft')
            ->where('assignments.2.taskBucket', 'to_do')
            ->where('assignments.2.action', 'continue_draft')
            ->where('assignments.2.dateKind', 'due')
            ->where('assignments.3.id', $returnedAssignment->id)
            ->where('assignments.3.workflow', 'returned')
            ->where('assignments.3.taskBucket', 'results')
            ->where('assignments.3.action', 'review_feedback')
            ->where('assignments.3.feedbackId', $returnedGrade->id)
            ->where('assignments.3.dateKind', 'returned')
            ->where('assignments.4.id', $lateAssignment->id)
            ->where('assignments.4.workflow', 'late')
            ->where('assignments.4.taskBucket', 'in_review')
            ->where('assignments.4.action', 'view_submission')
            ->where('assignments.4.dateKind', 'submitted')
            ->where('assignments.5.id', $submittedAssignment->id)
            ->where('assignments.5.workflow', 'submitted')
            ->where('assignments.5.taskBucket', 'in_review')
            ->where('assignments.5.action', 'view_submission')
            ->where('assignments.5.dateKind', 'submitted')
            ->where('assignments.6.id', $closedAssignment->id)
            ->where('assignments.6.workflow', 'closed')
            ->where('assignments.6.taskBucket', 'closed')
            ->where('assignments.6.action', 'view_past_work')
            ->where('assignments.6.dateKind', 'closed')
        );
});

test('student assignment inbox groups submitted resubmitted late results and closed buckets', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $submittedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now()->subDays(2),
    ]);
    Submission::factory()->forAssignment($submittedAssignment, $student)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subHours(4),
    ]);
    $resubmittedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now()->subDays(2),
    ]);
    Submission::factory()->forAssignment($resubmittedAssignment, $student)->create([
        'status' => SubmissionStatus::Resubmitted,
        'submitted_at' => now()->subHours(3),
    ]);
    $lateAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'due_at' => now()->subDay(),
        'published_at' => now()->subDays(2),
    ]);
    Submission::factory()->forAssignment($lateAssignment, $student)->create([
        'status' => SubmissionStatus::Late,
        'submitted_at' => now()->subHours(2),
    ]);
    $closedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Closed,
        'published_at' => now()->subDays(2),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total', 4)
            ->where('summary.inReview', 3)
            ->where('summary.results', 0)
            ->where('summary.closed', 1)
            ->where('assignments.0.taskBucket', 'in_review')
            ->where('assignments.0.workflow', 'late')
            ->where('assignments.1.taskBucket', 'in_review')
            ->where('assignments.1.workflow', 'submitted')
            ->where('assignments.2.taskBucket', 'in_review')
            ->where('assignments.2.workflow', 'submitted')
            ->where('assignments.3.id', $closedAssignment->id)
            ->where('assignments.3.taskBucket', 'closed')
        );
});

test('student upcoming work buckets actionable deadlines using learner timezone', function () {
    Carbon::setTestNow(Carbon::parse('2026-05-27 05:00:00', 'UTC'));

    try {
        [$student, $classroom] = createStudentRuntimeFixture();
        $student->forceFill(['timezone' => 'Asia/Ho_Chi_Minh'])->save();
        $earlierToday = ClassroomAssignment::factory()->forClassroom($classroom)->create([
            'title' => 'Earlier today writing',
            'status' => AssignmentStatus::Published,
            'due_at' => Carbon::parse('2026-05-27 04:30:00', 'UTC'),
            'published_at' => now()->subDays(2),
        ]);
        $yesterday = ClassroomAssignment::factory()->forClassroom($classroom)->create([
            'title' => 'Yesterday worksheet',
            'status' => AssignmentStatus::Published,
            'due_at' => Carbon::parse('2026-05-26 10:00:00', 'UTC'),
            'published_at' => now()->subDays(2),
        ]);
        $today = ClassroomAssignment::factory()->forClassroom($classroom)->create([
            'title' => 'Today quiz',
            'source_type' => AssignmentSourceType::Quiz,
            'status' => AssignmentStatus::Published,
            'due_at' => Carbon::parse('2026-05-27 06:00:00', 'UTC'),
            'published_at' => now()->subDays(2),
        ]);
        $draft = ClassroomAssignment::factory()->forClassroom($classroom)->create([
            'title' => 'Draft tomorrow',
            'status' => AssignmentStatus::Published,
            'due_at' => Carbon::parse('2026-05-28 06:00:00', 'UTC'),
            'published_at' => now()->subDays(2),
        ]);
        Submission::factory()->forAssignment($draft, $student)->create([
            'status' => SubmissionStatus::Draft,
        ]);
        $thisWeek = ClassroomAssignment::factory()->forClassroom($classroom)->create([
            'title' => 'Revision this week',
            'status' => AssignmentStatus::Published,
            'due_at' => Carbon::parse('2026-05-30 03:00:00', 'UTC'),
            'published_at' => now()->subDays(2),
        ]);
        $revisionSubmission = Submission::factory()->forAssignment($thisWeek, $student)->create([
            'status' => SubmissionStatus::Returned,
            'submitted_at' => now()->subDays(2),
        ]);
        AssignmentGrade::factory()->forSubmission($revisionSubmission)->create([
            'status' => AssignmentGradeStatus::NeedsRevision,
            'returned_at' => now()->subDay(),
        ]);
        ClassroomAssignment::factory()->forClassroom($classroom)->create([
            'title' => 'No due action',
            'status' => AssignmentStatus::Published,
            'due_at' => null,
            'published_at' => now()->subDays(2),
        ]);
        $closed = ClassroomAssignment::factory()->forClassroom($classroom)->create([
            'title' => 'Closed old work',
            'status' => AssignmentStatus::Closed,
            'due_at' => Carbon::parse('2026-05-26 10:00:00', 'UTC'),
            'published_at' => now()->subDays(2),
        ]);
        $submitted = ClassroomAssignment::factory()->forClassroom($classroom)->create([
            'title' => 'Submitted today',
            'status' => AssignmentStatus::Published,
            'due_at' => Carbon::parse('2026-05-27 19:00:00', 'UTC'),
            'published_at' => now()->subDays(2),
        ]);
        Submission::factory()->forAssignment($submitted, $student)->create([
            'status' => SubmissionStatus::Submitted,
            'submitted_at' => now()->subHour(),
        ]);

        $this->actingAs($student)
            ->get(route('lms.student.home'))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->component('lms/student/home', false)
                ->where('upcomingWork.timezone', 'Asia/Ho_Chi_Minh')
                ->where('upcomingWork.summary.total', 6)
                ->where('upcomingWork.summary.overdue', 2)
                ->where('upcomingWork.summary.today', 1)
                ->where('upcomingWork.summary.tomorrow', 1)
                ->where('upcomingWork.summary.thisWeek', 1)
                ->where('upcomingWork.summary.noDueDate', 1)
                ->where('upcomingWork.items.0.id', $yesterday->id)
                ->where('upcomingWork.items.0.deadlineBucket', 'overdue')
                ->where('upcomingWork.items.1.id', $earlierToday->id)
                ->where('upcomingWork.items.1.deadlineBucket', 'overdue')
                ->where('upcomingWork.items.2.id', $today->id)
                ->where('upcomingWork.items.2.deadlineBucket', 'today')
                ->where('upcomingWork.items.2.action', 'start_quiz')
                ->where('upcomingWork.items.3.id', $draft->id)
                ->where('upcomingWork.items.3.deadlineBucket', 'tomorrow')
                ->where('upcomingWork.items.3.action', 'continue_draft')
                ->where('upcomingWork.items.4.id', $thisWeek->id)
                ->where('upcomingWork.items.4.deadlineBucket', 'this_week')
                ->where('upcomingWork.items.4.action', 'resubmit_assignment')
                ->where('nextAction.id', $yesterday->id)
                ->where('nextAction.type', 'assignment')
                ->where('openAssignmentCount', 6)
            );

        $response = $this->actingAs($student)
            ->get(route('lms.student.assignments.index'))
            ->assertSuccessful();
        $assignments = collect($response->inertiaProps('assignments'));

        expect($assignments->where('taskBucket', 'to_do')->count())->toBe(5)
            ->and($response->inertiaProps('summary.toDoBucket'))->toBe(5)
            ->and($assignments->firstWhere('id', $earlierToday->id)['deadlineBucket'])->toBe('overdue')
            ->and($assignments->firstWhere('id', $yesterday->id)['deadlineBucket'])->toBe('overdue')
            ->and($assignments->firstWhere('id', $today->id)['deadlineBucket'])->toBe('today')
            ->and($assignments->contains('id', $closed->id))->toBeTrue()
            ->and($assignments->firstWhere('id', $closed->id)['taskBucket'])->toBe('closed')
            ->and($assignments->firstWhere('id', $submitted->id)['taskBucket'])->toBe('in_review');
    } finally {
        Carbon::setTestNow();
    }
});

test('student assignment inbox shows graded quiz results without fake return dates', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Week 1 Quiz',
        'source_type' => AssignmentSourceType::Quiz,
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $attempt = QuizAttempt::factory()->forAssignment($assignment)->graded()->create([
        'learner_id' => $student->id,
        'score' => 8,
        'max_score' => 20,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now()->subHour(),
    ]);
    AssignmentGrade::factory()->forSubmission($submission)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => AssignmentGradeStatus::Graded,
        'score' => 0,
        'max_score' => 0,
        'graded_at' => now()->subMinutes(30),
        'feedback_read_at' => now()->subMinute(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total', 1)
            ->where('summary.submitted', 1)
            ->where('summary.inReview', 0)
            ->where('summary.results', 1)
            ->where('summary.returned', 0)
            ->where('assignments.0.workflow', 'submitted')
            ->where('assignments.0.taskBucket', 'results')
            ->where('assignments.0.action', 'view_result')
            ->where('assignments.0.dateKind', 'graded')
            ->where('assignments.0.quizAttemptId', $attempt->id)
            ->where('assignments.0.gradeStatus', AssignmentGradeStatus::Graded->value)
        );
});

test('student late submissions are accepted with explicit late status while closed assignments block submission', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $lateAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'due_at' => now()->subHour(),
        'published_at' => now()->subDays(2),
    ]);
    $closedAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Closed,
        'due_at' => now()->subHour(),
        'published_at' => now()->subDays(2),
    ]);

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $lateAssignment), [
            'body_md' => 'Submitted after the due date.',
            'action' => 'submit',
        ])
        ->assertRedirect(route('lms.student.assignments.show', $lateAssignment));

    $this->assertDatabaseHas('lms_submissions', [
        'assignment_id' => $lateAssignment->id,
        'learner_id' => $student->id,
        'status' => SubmissionStatus::Late->value,
    ]);

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $closedAssignment), [
            'body_md' => 'Closed submission.',
            'action' => 'submit',
        ])
        ->assertSessionHasErrors('action');
});

test('student feedback detail normalizes rubric scores for the learner UI', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'attempt_no' => 2,
        'body_md' => 'Original essay answer.',
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
        'returned_at' => now()->subDay(),
    ]);
    $asset = MediaAsset::factory()->create([
        'company_id' => $classroom->company_id,
        'original_name' => 'essay-draft.pdf',
        'size_bytes' => 2048,
        'uploaded_by' => $student->id,
    ]);
    SubmissionFile::factory()->create([
        'company_id' => $classroom->company_id,
        'submission_id' => $submission->id,
        'media_asset_id' => $asset->id,
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'score' => 7,
        'max_score' => 10,
        'feedback_md' => 'Good structure.',
        'returned_at' => now()->subDay(),
    ]);
    $rubric = Rubric::factory()->forAssignment($assignment)->create([
        'company_id' => $classroom->company_id,
        'title' => 'Writing rubric',
    ]);
    $contentCriterion = RubricCriterion::factory()->create([
        'company_id' => $classroom->company_id,
        'rubric_id' => $rubric->id,
        'title' => 'Content',
        'max_score' => 5,
        'display_order' => 1,
    ]);
    $scriptCriterion = RubricCriterion::factory()->create([
        'company_id' => $classroom->company_id,
        'rubric_id' => $rubric->id,
        'title' => 'Kana',
        'max_score' => 5,
        'display_order' => 2,
    ]);
    SubmissionReview::factory()->forGrade($grade)->create([
        'rubric_id' => $rubric->id,
        'criterion_scores_json' => [
            $contentCriterion->id => ['score' => 3, 'comment' => 'Clear ideas.'],
            $scriptCriterion->id => 4,
        ],
        'review_md' => 'Rubric review fallback should not replace grade feedback.',
        'total_score' => 7,
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->where('submission.id', $submission->id)
            ->where('submission.bodyMd', 'Original essay answer.')
            ->where('submission.status', SubmissionStatus::Returned->value)
            ->where('submission.attemptNo', 2)
            ->where('submission.files.0.id', $asset->id)
            ->where('submission.files.0.name', 'essay-draft.pdf')
            ->where('submission.files.0.size', 2048)
            ->where('teacherCommentMd', 'Good structure.')
            ->where('teacherCommentSource', 'grade')
            ->where('rubric.title', 'Writing rubric')
            ->has('rubric.scores', 2)
            ->where('rubric.scores.0.title', 'Content')
            ->where('rubric.scores.0.score', 3)
            ->where('rubric.scores.0.comment', 'Clear ideas.')
            ->where('rubric.scores.0.maxScore', '5.00')
            ->where('can.markRead', false)
        );

    expect($grade->fresh()->feedback_read_at)->not->toBeNull();
});

test('student feedback detail falls back to review comment when grade feedback is blank', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'feedback_md' => null,
        'returned_at' => now()->subDay(),
    ]);

    SubmissionReview::factory()->forGrade($grade)->create([
        'review_md' => 'Detailed review comment from rubric workflow.',
        'rubric_id' => null,
        'criterion_scores_json' => [],
        'total_score' => null,
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->where('teacherCommentMd', 'Detailed review comment from rubric workflow.')
            ->where('teacherCommentSource', 'review')
            ->where('rubric', null)
        );
});

test('student feedback detail hides rubric props when no rubric review exists', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'body_md' => null,
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'feedback_md' => null,
        'returned_at' => now()->subDay(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->where('rubric', null)
            ->where('submission.id', $submission->id)
            ->where('submission.bodyMd', null)
            ->where('grade.feedbackMd', null)
            ->where('teacherCommentMd', null)
            ->where('teacherCommentSource', null)
        );
});

test('student feedback detail hides empty review comment and empty rubric shell', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'feedback_md' => '   ',
        'returned_at' => now()->subDay(),
    ]);

    SubmissionReview::factory()->forGrade($grade)->create([
        'review_md' => '   ',
        'rubric_id' => null,
        'criterion_scores_json' => [],
        'total_score' => null,
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->where('teacherCommentMd', null)
            ->where('teacherCommentSource', null)
            ->where('rubric', null)
        );
});

test('student feedback detail exposes revision request and resubmit context', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
        'returned_at' => now()->subDay(),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::NeedsRevision,
        'feedback_md' => 'Please expand the examples and resubmit.',
        'returned_at' => now()->subDay(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->where('revisionRequest.required', true)
            ->where('revisionRequest.message', 'Please expand the examples and resubmit.')
            ->where('can.startRevision', true)
            ->where('submission.id', $submission->id)
            ->where('grade.status', AssignmentGradeStatus::NeedsRevision->value)
        );
});

test('student feedback inbox exposes grades context and can mark all returned feedback as read', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();
    $classroomCourse = ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
    $teacher = User::factory()->create([
        'company_id' => $classroom->company_id,
        'name' => 'Sato sensei',
    ]);

    $manualAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Self Introduction in Japanese',
        'status' => AssignmentStatus::Published,
        'published_at' => now()->subDays(5),
    ]);
    $manualSubmission = Submission::factory()->forAssignment($manualAssignment, $student)->create([
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(4),
        'returned_at' => now()->subDays(3),
    ]);
    $manualGrade = AssignmentGrade::factory()->forSubmission($manualSubmission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'score' => 8.5,
        'max_score' => 10,
        'feedback_md' => 'Clear introduction.',
        'returned_by' => $teacher->id,
        'returned_at' => now()->subDays(3),
    ]);

    $quizAssignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Week 1 Quiz',
        'source_type' => AssignmentSourceType::Quiz,
        'status' => AssignmentStatus::Published,
        'published_at' => now()->subDays(2),
    ]);
    $attempt = QuizAttempt::factory()->forAssignment($quizAssignment)->graded()->create([
        'learner_id' => $student->id,
        'course_id' => $course->id,
        'classroom_course_id' => $classroomCourse->id,
        'lesson_id' => $lesson->id,
    ]);
    $quizSubmission = Submission::factory()->forAssignment($quizAssignment, $student)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => SubmissionStatus::Returned,
        'submitted_at' => now()->subDays(2),
        'returned_at' => now()->subDay(),
    ]);
    $quizGrade = AssignmentGrade::factory()->forSubmission($quizSubmission)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => AssignmentGradeStatus::NeedsRevision,
        'score' => null,
        'max_score' => 10,
        'feedback_md' => 'Review particles and retry.',
        'returned_by' => $teacher->id,
        'returned_at' => now()->subDay(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.feedback.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/index', false)
            ->where('summary.total', 2)
            ->where('summary.unread', 2)
            ->where('summary.graded', 0)
            ->where('summary.gradedResults', 0)
            ->where('summary.needsRevision', 1)
            ->where('summary.assignments', 1)
            ->where('summary.quizzes', 1)
            ->where('summary.teacherFeedback', 1)
            ->where('summary.quizResults', 1)
            ->where('feedback.0.assignmentTitle', 'Week 1 Quiz')
            ->where('feedback.0.itemType', 'quiz')
            ->where('feedback.0.feedbackKind', 'quiz_result')
            ->where('feedback.0.courseTitle', $course->title)
            ->where('feedback.0.lessonTitle', $lesson->title)
            ->where('feedback.0.reviewerName', 'Sato sensei')
            ->where('feedback.0.action', 'review_and_resubmit')
            ->where('feedback.1.assignmentTitle', 'Self Introduction in Japanese')
            ->where('feedback.1.feedbackKind', 'teacher_feedback')
            ->where('feedback.1.score', 8.5)
            ->where('feedback.1.scorePercent', 85)
            ->where('feedback.1.action', 'view_grade')
            ->where('can.markAllRead', true)
        );

    $this->actingAs($student)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.returnedFeedback', 2)
        );

    $this->actingAs($student)
        ->post(route('lms.student.feedback.read-all'))
        ->assertRedirect(route('lms.student.feedback.index'));

    expect($manualGrade->fresh()->feedback_read_at)->not->toBeNull()
        ->and($quizGrade->fresh()->feedback_read_at)->not->toBeNull();
});

test('student can see auto released graded quiz assignment feedback', function () {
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
        'score' => 0,
        'max_score' => 0,
        'feedback_md' => 'Not released yet.',
        'graded_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.feedback.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/index', false)
            ->where('summary.total', 1)
            ->where('summary.graded', 1)
            ->where('summary.gradedResults', 1)
            ->where('summary.quizzes', 1)
            ->where('summary.quizResults', 1)
            ->where('feedback.0.id', $grade->id)
            ->where('feedback.0.itemType', 'quiz')
            ->where('feedback.0.feedbackKind', 'quiz_result')
            ->where('feedback.0.score', 8)
            ->where('feedback.0.maxScore', 10)
            ->where('feedback.0.scorePercent', 80)
            ->where('feedback.0.returnedAt', fn (?string $value): bool => $value !== null)
            ->where('feedback.0.action', 'view_quiz_result')
        );

    $this->actingAs($student)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->where('grade.id', $grade->id)
            ->where('grade.status', AssignmentGradeStatus::Graded->value)
            ->where('grade.score', 8)
            ->where('grade.maxScore', 10)
            ->where('grade.returnedAt', fn (?string $value): bool => $value !== null)
            ->where('submission', null)
        );
});

test('student feedback displays quiz result status without fake grade when no numeric score exists', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'source_type' => AssignmentSourceType::Quiz,
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $attempt = QuizAttempt::factory()->forAssignment($assignment)->graded()->create([
        'learner_id' => $student->id,
        'score' => null,
        'max_score' => null,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $student)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'quiz_attempt_id' => $attempt->id,
        'status' => AssignmentGradeStatus::Graded,
        'score' => 0,
        'max_score' => 0,
        'graded_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('assignments.0.action', 'view_result')
            ->where('assignments.0.gradeStatus', 'result_available')
            ->where('assignments.0.rawGradeStatus', AssignmentGradeStatus::Graded->value)
            ->where('assignments.0.dateKind', 'graded')
        );

    $this->actingAs($student)
        ->get(route('lms.student.feedback.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/index', false)
            ->where('summary.total', 1)
            ->where('summary.graded', 0)
            ->where('summary.gradedResults', 1)
            ->where('summary.quizzes', 1)
            ->where('summary.quizResults', 1)
            ->where('feedback.0.id', $grade->id)
            ->where('feedback.0.itemType', 'quiz')
            ->where('feedback.0.feedbackKind', 'quiz_result')
            ->where('feedback.0.status', 'result_available')
            ->where('feedback.0.gradeStatus', AssignmentGradeStatus::Graded->value)
            ->where('feedback.0.score', null)
            ->where('feedback.0.maxScore', null)
            ->where('feedback.0.scorePercent', null)
            ->where('feedback.0.returnedAt', fn (?string $value): bool => $value !== null)
            ->where('feedback.0.action', 'view_quiz_result')
        );

    $this->actingAs($student)
        ->get(route('lms.student.feedback.show', $grade))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/show', false)
            ->where('grade.id', $grade->id)
            ->where('grade.status', 'result_available')
            ->where('grade.gradeStatus', AssignmentGradeStatus::Graded->value)
            ->where('grade.score', null)
            ->where('grade.maxScore', null)
            ->where('submission', null)
        );
});

test('lesson detail includes navigation with previous and next lessons', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();
    $lesson->update(['display_order' => 2]);

    $module = $lesson->module;
    $lessonBefore = Lesson::factory()->forCourseModule($course, $module)->create([
        'status' => 'published',
        'display_order' => 1,
        'title' => 'First lesson',
    ]);
    $lessonAfter = Lesson::factory()->forCourseModule($course, $module)->create([
        'status' => 'published',
        'display_order' => 3,
        'title' => 'Third lesson',
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);

    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lesson))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/learning/lesson', false)
            ->where('navigation.previous.id', $lessonBefore->id)
            ->where('navigation.previous.title', 'First lesson')
            ->has('navigation.previous.url')
            ->where('navigation.next.id', $lessonAfter->id)
            ->where('navigation.next.title', 'Third lesson')
            ->has('navigation.next.url')
        );
});

test('first lesson has no previous navigation', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();
    $lesson->update(['display_order' => 1]);

    $module = $lesson->module;
    Lesson::factory()->forCourseModule($course, $module)->create([
        'status' => 'published',
        'display_order' => 2,
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);

    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lesson))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation.previous', null)
            ->has('navigation.next')
        );
});

test('last lesson has no next navigation', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();
    $lesson->update(['display_order' => 10]);

    $module = $lesson->module;
    Lesson::factory()->forCourseModule($course, $module)->create([
        'status' => 'published',
        'display_order' => 5,
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);

    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lesson))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->has('navigation.previous')
            ->where('navigation.next', null)
        );
});

test('navigation excludes draft lessons', function () {
    [$student, $classroom, $course, $lesson] = createStudentRuntimeFixture();
    $lesson->update(['display_order' => 1]);

    $module = $lesson->module;
    Lesson::factory()->forCourseModule($course, $module)->create([
        'status' => 'draft',
        'display_order' => 2,
        'title' => 'Draft lesson',
    ]);
    $publishedAfter = Lesson::factory()->forCourseModule($course, $module)->create([
        'status' => 'published',
        'display_order' => 3,
        'title' => 'Published lesson after draft',
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);

    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lesson))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation.previous', null)
            ->where('navigation.next.id', $publishedAfter->id)
            ->where('navigation.next.title', 'Published lesson after draft')
        );
});

test('student can update own note and validation rejects empty or oversized body', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();

    $this->actingAs($student)
        ->post(route('lms.student.notes.store', [$classroom, $lesson]), [
            'body_md' => 'Original note content.',
        ])
        ->assertRedirect();

    $note = Note::query()->where('user_id', $student->id)->firstOrFail();

    $this->actingAs($student)
        ->patch(route('lms.student.notes.update', $note), [
            'body_md' => 'Updated note content.',
        ])
        ->assertRedirect();

    expect($note->fresh()->body_md)->toBe('Updated note content.');

    $this->actingAs($student)
        ->patch(route('lms.student.notes.update', $note), [
            'body_md' => '',
        ])
        ->assertSessionHasErrors('body_md');

    $this->actingAs($student)
        ->patch(route('lms.student.notes.update', $note), [
            'body_md' => str_repeat('x', 20001),
        ])
        ->assertSessionHasErrors('body_md');

    expect($note->fresh()->body_md)->toBe('Updated note content.');
    $otherStudent = User::factory()->create();
    $otherStudentNote = Note::query()->where('user_id', $student->id)->firstOrFail();
    $otherStudentNote->update(['user_id' => $otherStudent->id]);

    $this->actingAs($student)
        ->patch(route('lms.student.notes.update', $otherStudentNote), [
            'body_md' => 'Updated note content.',
        ])
        ->assertForbidden();

    $otherStudentNote->update(['user_id' => $student->id]);
});

test('navigation crosses module boundaries correctly', function () {
    [$student, $classroom, $course, $lessonA] = createStudentRuntimeFixture();

    // Module 1 (already created by fixture)
    $module1 = $lessonA->module;
    $module1->update(['display_order' => 1]);
    $lessonA->update(['display_order' => 1, 'title' => 'Lesson A']);

    $lessonB = Lesson::factory()->forCourseModule($course, $module1)->create([
        'status' => 'published',
        'display_order' => 2,
        'title' => 'Lesson B',
    ]);

    // Module 2
    $module2 = CourseModule::factory()->forCourse($course)->create([
        'display_order' => 2,
    ]);

    $lessonC = Lesson::factory()->forCourseModule($course, $module2)->create([
        'status' => 'draft', // Draft lesson should be skipped
        'display_order' => 1,
        'title' => 'Lesson C (Draft)',
    ]);

    $lessonD = Lesson::factory()->forCourseModule($course, $module2)->create([
        'status' => 'published',
        'display_order' => 2,
        'title' => 'Lesson D',
    ]);
    syncStudentRuntimeSnapshot($classroom, $course);

    // Test from Lesson B (Last of Module 1) -> should skip C and go to D
    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lessonB))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation.previous.id', $lessonA->id)
            ->where('navigation.previous.title', 'Lesson A')
            ->where('navigation.next.id', $lessonD->id)
            ->where('navigation.next.title', 'Lesson D')
        );

    // Test from Lesson D (First published of Module 2) -> should go back to B
    $this->actingAs($student)
        ->get(studentCurriculumLessonRoute($classroom, $lessonD))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation.previous.id', $lessonB->id)
            ->where('navigation.previous.title', 'Lesson B')
            ->where('navigation.next', null)
        );
});

test('demo LMS seed makes admin a student with classmates across multiple classes', function () {
    $this->seed(LmsJapaneseClassSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

    expect(ClassroomMember::query()
        ->where('user_id', $admin->id)
        ->where('position_code', 'student')
        ->where('status', ClassroomMemberStatus::Active)
        ->count())->toBeGreaterThanOrEqual(2);

    $this->actingAs($admin)
        ->get(route('lms.student.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/home', false)
            ->has('activeClasses', 2)
            ->has('nextActions')
            ->where('onboarding.showWelcome', false)
        );

    $this->actingAs($admin)
        ->get(route('lms.student.feedback.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/feedback/index', false)
            ->has('feedback', 1)
        );

    $this->actingAs($admin)
        ->get(route('lms.student.progress.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/progress/index', false)
            ->has('byClass', 2)
            ->has('byCourse', 4)
        );
});
