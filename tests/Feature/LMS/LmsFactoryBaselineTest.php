<?php

use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\EnrollmentSourceType;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\Enrollment;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonAttempt;
use Modules\LMS\Models\LessonEmbed;
use Modules\LMS\Models\LessonFlashcardBinding;
use Modules\LMS\Models\LessonSlideshowBinding;
use Modules\LMS\Models\LessonText;
use Modules\LMS\Models\MediaAttachment;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionLevel;
use Modules\LMS\Models\QuestionSubject;
use Modules\LMS\Models\QuestionTopic;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;
use Modules\LMS\Models\QuizSetting;
use Modules\LMS\Models\QuizVersion;
use Modules\LMS\Models\Submission;

test('lms base factories create a coherent japanese classroom dataset', function () {
    $company = Company::factory()->create();
    $author = User::factory()->for($company)->create();
    $learner = User::factory()->for($company)->create();

    $course = Course::factory()->forCompany($company)->published()->create([
        'created_by' => $author->id,
    ]);
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create();
    $textContent = LessonText::factory()->forLesson($lesson)->create();
    $revision = CourseRevision::factory()->forCourse($course)->create([
        'published_by' => $author->id,
    ]);
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'created_by' => $author->id,
    ]);
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'created_by' => $author->id,
    ]);
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'created_by' => $author->id,
    ]);
    $member = ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'created_by' => $author->id,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create();
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Returned,
        'graded_by' => $author->id,
        'returned_by' => $author->id,
        'graded_at' => now(),
        'returned_at' => now(),
    ]);
    $enrollment = Enrollment::factory()->create([
        'company_id' => $company->id,
        'user_id' => $learner->id,
        'course_id' => $course->id,
        'classroom_id' => null,
        'classroom_course_id' => null,
        'source_type' => EnrollmentSourceType::Direct,
    ]);

    expect($lesson->course_id)->toBe($course->id)
        ->and($textContent->lesson_id)->toBe($lesson->id)
        ->and($lesson->textContent->id)->toBe($textContent->id)
        ->and($revision->course_id)->toBe($course->id)
        ->and($question->company_id)->toBe($company->id)
        ->and($quiz->company_id)->toBe($company->id)
        ->and($member->classroom_id)->toBe($classroom->id)
        ->and($assignment->classroom->id)->toBe($classroom->id)
        ->and($assignment->submissions->first()?->id)->toBe($submission->id)
        ->and($submission->assignment->id)->toBe($assignment->id)
        ->and($submission->learner->id)->toBe($learner->id)
        ->and($submission->grade?->id)->toBe($grade->id)
        ->and($grade->assignment->id)->toBe($assignment->id)
        ->and($grade->submission?->id)->toBe($submission->id)
        ->and($grade->learner->id)->toBe($learner->id)
        ->and($submission->assignment_id)->toBe($assignment->id)
        ->and($grade->submission_id)->toBe($submission->id)
        ->and($enrollment->source_type)->toBe(EnrollmentSourceType::Direct);
});

test('lms default factories create company coherent relationship graphs', function () {
    $module = CourseModule::factory()->create();
    $lesson = Lesson::factory()->create();
    $textContent = LessonText::factory()->create();
    $embedContent = LessonEmbed::factory()->create();
    $flashcards = LessonFlashcardBinding::factory()->create();
    $slideshow = LessonSlideshowBinding::factory()->create();
    $classroomCourse = ClassroomCourse::factory()->create();
    $enrollment = Enrollment::factory()->create();
    $attempt = LessonAttempt::factory()->create();
    $progress = Progress::factory()->create();

    expect(Course::findOrFail($module->course_id)->company_id)->toBe($module->company_id)
        ->and(Course::findOrFail($lesson->course_id)->company_id)->toBe($lesson->company_id)
        ->and(CourseModule::findOrFail($lesson->module_id)->course_id)->toBe($lesson->course_id)
        ->and(Lesson::findOrFail($textContent->lesson_id)->company_id)->toBe($textContent->company_id)
        ->and(Lesson::findOrFail($embedContent->lesson_id)->company_id)->toBe($embedContent->company_id)
        ->and(Lesson::findOrFail($flashcards->lesson_id)->company_id)->toBe($flashcards->company_id)
        ->and(Lesson::findOrFail($slideshow->lesson_id)->company_id)->toBe($slideshow->company_id)
        ->and(Classroom::findOrFail($classroomCourse->classroom_id)->company_id)->toBe($classroomCourse->company_id)
        ->and($classroomCourse->classroom->id)->toBe($classroomCourse->classroom_id)
        ->and($classroomCourse->course->id)->toBe($classroomCourse->course_id)
        ->and($classroomCourse->courseRevision->id)->toBe($classroomCourse->course_revision_id)
        ->and(Course::findOrFail($classroomCourse->course_id)->company_id)->toBe($classroomCourse->company_id)
        ->and(CourseRevision::findOrFail($classroomCourse->course_revision_id)->course_id)->toBe($classroomCourse->course_id)
        ->and(User::findOrFail($enrollment->user_id)->company_id)->toBe($enrollment->company_id)
        ->and(Course::findOrFail($enrollment->course_id)->company_id)->toBe($enrollment->company_id)
        ->and(Classroom::findOrFail($enrollment->classroom_id)->company_id)->toBe($enrollment->company_id)
        ->and(ClassroomCourse::findOrFail($enrollment->classroom_course_id)->course_id)->toBe($enrollment->course_id)
        ->and(User::findOrFail($attempt->user_id)->company_id)->toBe($attempt->company_id)
        ->and(Lesson::findOrFail($attempt->lesson_id)->course_id)->toBe($attempt->course_id)
        ->and(ClassroomCourse::findOrFail($attempt->classroom_course_id)->course_id)->toBe($attempt->course_id)
        ->and(User::findOrFail($progress->user_id)->company_id)->toBe($progress->company_id)
        ->and(Course::findOrFail($progress->course_id)->company_id)->toBe($progress->company_id)
        ->and(Classroom::findOrFail($progress->classroom_id)->company_id)->toBe($progress->company_id);
});

test('lms assessment and media factories create coherent relationship graphs', function () {
    $company = Company::factory()->create();
    $subject = QuestionSubject::factory()->forCompany($company)->create();
    $level = QuestionLevel::factory()->forCompany($company)->create();
    $topic = QuestionTopic::factory()->forSubject($subject)->create();
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'subject_id' => $subject->id,
        'level_id' => $level->id,
        'topic_id' => $topic->id,
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create();
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    $setting = QuizSetting::factory()->forQuiz($quiz)->create();
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    $item = QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
    ]);
    $quizVersion = QuizVersion::factory()->forQuiz($quiz)->create();
    $attachment = MediaAttachment::factory()->create(['company_id' => $company->id]);

    expect($topic->subject_id)->toBe($subject->id)
        ->and($question->subject->id)->toBe($subject->id)
        ->and($question->level->id)->toBe($level->id)
        ->and($question->topic->id)->toBe($topic->id)
        ->and($questionVersion->question_id)->toBe($question->id)
        ->and($quiz->settings->id)->toBe($setting->id)
        ->and($section->quiz_id)->toBe($quiz->id)
        ->and($item->quiz_id)->toBe($quiz->id)
        ->and($item->section_id)->toBe($section->id)
        ->and($item->question_id)->toBe($question->id)
        ->and($quizVersion->quiz_id)->toBe($quiz->id)
        ->and($attachment->mediaAsset->company_id)->toBe($attachment->company_id);
});
