<?php

use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Bookmark;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ClassroomInvitation;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\Enrollment;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonAttempt;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\Note;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\Rubric;
use Modules\LMS\Models\RubricCriterion;
use Modules\LMS\Models\Submission;
use Modules\LMS\Models\SubmissionFile;
use Modules\LMS\Models\SubmissionReview;

test('LMSStructureTest verifies lms route page model and factory baselines', function () {
    $models = [
        AssignmentGrade::class,
        Bookmark::class,
        Classroom::class,
        ClassroomAssignment::class,
        ClassroomCourse::class,
        ClassroomInvitation::class,
        ClassroomMember::class,
        Course::class,
        CourseModule::class,
        CourseRevision::class,
        Enrollment::class,
        Lesson::class,
        LessonAttempt::class,
        MediaAsset::class,
        Note::class,
        Progress::class,
        QuestionBankQuestion::class,
        Quiz::class,
        Rubric::class,
        RubricCriterion::class,
        Submission::class,
        SubmissionFile::class,
        SubmissionReview::class,
    ];

    foreach ($models as $model) {
        expect(class_exists($model))->toBeTrue()
            ->and($model::factory())->not->toBeNull();
    }

    $basePath = dirname(__DIR__, 3);
    $routeFile = file_get_contents($basePath.'/modules/lms/routes/web.php');

    expect($routeFile)->toContain("name('dashboard')")
        ->and($basePath.'/resources/js/modules/lms/pages/dashboard/index.tsx')->toBeFile()
        ->and($basePath.'/resources/js/modules/lms/components/common/index.ts')->toBeFile();
});
