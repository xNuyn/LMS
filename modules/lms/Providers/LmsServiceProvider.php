<?php

namespace Modules\LMS\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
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
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\FlashcardDeckVersion;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonAttempt;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\Note;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizVersion;
use Modules\LMS\Models\Submission;
use Modules\LMS\Policies\AssignmentGradePolicy;
use Modules\LMS\Policies\BookmarkPolicy;
use Modules\LMS\Policies\ClassroomAssignmentPolicy;
use Modules\LMS\Policies\ClassroomCoursePolicy;
use Modules\LMS\Policies\ClassroomInvitationPolicy;
use Modules\LMS\Policies\ClassroomMemberPolicy;
use Modules\LMS\Policies\ClassroomPolicy;
use Modules\LMS\Policies\CourseModulePolicy;
use Modules\LMS\Policies\CoursePolicy;
use Modules\LMS\Policies\CourseRevisionPolicy;
use Modules\LMS\Policies\EnrollmentPolicy;
use Modules\LMS\Policies\FlashcardDeckPolicy;
use Modules\LMS\Policies\FlashcardDeckVersionPolicy;
use Modules\LMS\Policies\LessonAttemptPolicy;
use Modules\LMS\Policies\LessonPolicy;
use Modules\LMS\Policies\MediaAssetPolicy;
use Modules\LMS\Policies\NotePolicy;
use Modules\LMS\Policies\ProgressPolicy;
use Modules\LMS\Policies\QuestionBankQuestionPolicy;
use Modules\LMS\Policies\QuestionVersionPolicy;
use Modules\LMS\Policies\QuizAttemptAnswerPolicy;
use Modules\LMS\Policies\QuizAttemptPolicy;
use Modules\LMS\Policies\QuizPolicy;
use Modules\LMS\Policies\QuizQuestionItemPolicy;
use Modules\LMS\Policies\QuizVersionPolicy;
use Modules\LMS\Policies\SubmissionPolicy;

class LmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'lms');

        Gate::policy(AssignmentGrade::class, AssignmentGradePolicy::class);
        Gate::policy(Bookmark::class, BookmarkPolicy::class);
        Gate::policy(Classroom::class, ClassroomPolicy::class);
        Gate::policy(ClassroomAssignment::class, ClassroomAssignmentPolicy::class);
        Gate::policy(ClassroomCourse::class, ClassroomCoursePolicy::class);
        Gate::policy(ClassroomInvitation::class, ClassroomInvitationPolicy::class);
        Gate::policy(ClassroomMember::class, ClassroomMemberPolicy::class);
        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(CourseModule::class, CourseModulePolicy::class);
        Gate::policy(CourseRevision::class, CourseRevisionPolicy::class);
        Gate::policy(Enrollment::class, EnrollmentPolicy::class);
        Gate::policy(FlashcardDeck::class, FlashcardDeckPolicy::class);
        Gate::policy(FlashcardDeckVersion::class, FlashcardDeckVersionPolicy::class);
        Gate::policy(Lesson::class, LessonPolicy::class);
        Gate::policy(LessonAttempt::class, LessonAttemptPolicy::class);
        Gate::policy(MediaAsset::class, MediaAssetPolicy::class);
        Gate::policy(Note::class, NotePolicy::class);
        Gate::policy(Progress::class, ProgressPolicy::class);
        Gate::policy(QuestionBankQuestion::class, QuestionBankQuestionPolicy::class);
        Gate::policy(QuestionVersion::class, QuestionVersionPolicy::class);
        Gate::policy(Quiz::class, QuizPolicy::class);
        Gate::policy(QuizAttempt::class, QuizAttemptPolicy::class);
        Gate::policy(QuizAttemptAnswer::class, QuizAttemptAnswerPolicy::class);
        Gate::policy(QuizQuestionItem::class, QuizQuestionItemPolicy::class);
        Gate::policy(QuizVersion::class, QuizVersionPolicy::class);
        Gate::policy(Submission::class, SubmissionPolicy::class);

        Route::middleware(['web'])
            ->prefix('lms')
            ->as('lms.')
            ->group(__DIR__.'/../routes/public.php');

        Route::middleware(['web', 'auth', 'verified'])
            ->prefix('lms')
            ->as('lms.')
            ->group(__DIR__.'/../routes/web.php');
    }
}
