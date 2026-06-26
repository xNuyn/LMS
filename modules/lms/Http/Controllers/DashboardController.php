<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Services\Dashboard\DashboardSummaryService;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardSummaryService $dashboard): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->can(Permission::LmsDashboardView->value), 403);

        $can = [
            'viewDashboard' => true,
            'viewCourses' => $user->can('viewAny', Course::class),
            'createCourses' => $user->can('create', Course::class),
            'viewClassrooms' => $user->can('viewAny', Classroom::class),
            'createClassrooms' => $user->can('create', Classroom::class),
            'manageAssignments' => $user->can('create', ClassroomAssignment::class),
            'manageGrades' => $user->can(Permission::LmsGradeManage->value),
            'viewQuizzes' => $user->can('viewAny', Quiz::class),
            'createQuizzes' => $user->can('create', Quiz::class),
            'viewQuestionBank' => $user->can('viewAny', QuestionBankQuestion::class),
            'createQuestionBank' => $user->can('create', QuestionBankQuestion::class),
            'viewFlashcards' => $user->can('viewAny', FlashcardDeck::class),
            'createFlashcards' => $user->can('create', FlashcardDeck::class),
            'viewMedia' => $user->can('viewAny', MediaAsset::class),
            'manageMedia' => $user->can('create', MediaAsset::class),
            'viewTeacherReports' => $user->can(Permission::LmsReportTeacherView->value),
            'viewOrganizationReports' => $user->can(Permission::LmsReportOrganizationView->value),
        ];

        return Inertia::render('lms/dashboard/index', [
            'can' => $can,
            'summary' => $dashboard->summary($can),
        ]);
    }
}
