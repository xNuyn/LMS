<?php

use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomCourseStatus;
use Modules\LMS\Enums\ClassroomInvitationStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\CourseRevisionStatus;
use Modules\LMS\Enums\EnrollmentSourceType;
use Modules\LMS\Enums\EnrollmentStatus;
use Modules\LMS\Enums\LearningSourceType;
use Modules\LMS\Enums\LessonAttemptStatus;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Enums\ProgressStatus;
use Modules\LMS\Enums\QuestionType;
use Modules\LMS\Enums\QuizQuestionItemType;
use Modules\LMS\Enums\QuizType;
use Modules\LMS\Enums\SubmissionStatus;

/**
 * @return list<string>
 */
function lmsFrontendEnumValues(string $constantName): array
{
    $source = file_get_contents(dirname(__DIR__, 3).'/resources/js/modules/lms/types/enums.ts');

    preg_match("/export const {$constantName} = \\[(.*?)\\] as const;/s", $source, $matches);
    preg_match_all("/'([^']+)'/", $matches[1] ?? '', $values);

    return $values[1];
}

test('lms php enum values match the frontend enum contract', function (string $frontendConstant, string $enumClass) {
    expect($enumClass::values())->toBe(lmsFrontendEnumValues($frontendConstant));
})->with([
    'content statuses' => ['lmsContentStatuses', ContentStatus::class],
    'course revision statuses' => ['lmsCourseRevisionStatuses', CourseRevisionStatus::class],
    'lesson types' => ['lmsLessonTypes', LessonType::class],
    'quiz types' => ['lmsQuizTypes', QuizType::class],
    'question types' => ['lmsQuestionTypes', QuestionType::class],
    'quiz question item types' => ['lmsQuizQuestionItemTypes', QuizQuestionItemType::class],
    'classroom statuses' => ['lmsClassroomStatuses', ClassroomStatus::class],
    'classroom positions' => ['lmsClassroomPositions', ClassroomPosition::class],
    'classroom member statuses' => ['lmsClassroomMemberStatuses', ClassroomMemberStatus::class],
    'classroom invitation statuses' => ['lmsClassroomInvitationStatuses', ClassroomInvitationStatus::class],
    'classroom course statuses' => ['lmsClassroomCourseStatuses', ClassroomCourseStatus::class],
    'assignment source types' => ['lmsAssignmentSourceTypes', AssignmentSourceType::class],
    'learning source types' => ['lmsLearningSourceTypes', LearningSourceType::class],
    'assignment statuses' => ['lmsAssignmentStatuses', AssignmentStatus::class],
    'submission statuses' => ['lmsSubmissionStatuses', SubmissionStatus::class],
    'assignment grade statuses' => ['lmsAssignmentGradeStatuses', AssignmentGradeStatus::class],
    'enrollment source types' => ['lmsEnrollmentSourceTypes', EnrollmentSourceType::class],
    'enrollment statuses' => ['lmsEnrollmentStatuses', EnrollmentStatus::class],
    'lesson attempt statuses' => ['lmsLessonAttemptStatuses', LessonAttemptStatus::class],
    'progress statuses' => ['lmsProgressStatuses', ProgressStatus::class],
]);
