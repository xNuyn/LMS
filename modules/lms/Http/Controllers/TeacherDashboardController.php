<?php

namespace Modules\LMS\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Teacher\IndexTeacherClassRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Services\Teacher\TeacherDashboardService;

class TeacherDashboardController extends Controller
{
    public function index(TeacherDashboardService $dashboard): Response
    {
        return Inertia::render('lms/teacher/dashboard', $dashboard->dashboard($this->user()));
    }

    public function classes(IndexTeacherClassRequest $request, TeacherDashboardService $dashboard): Response
    {
        return Inertia::render('lms/teacher/classes', $dashboard->classes($this->user(), $request->filters()));
    }

    public function analytics(Classroom $classroom, TeacherDashboardService $dashboard): Response
    {
        return Inertia::render('lms/teacher/analytics', $dashboard->analytics($this->user(), $classroom));
    }

    public function learner(User $learner, TeacherDashboardService $dashboard): Response
    {
        return Inertia::render('lms/teacher/learner', $dashboard->learner($this->user(), $learner));
    }

    public function ungraded(TeacherDashboardService $dashboard): Response
    {
        return Inertia::render('lms/teacher/ungraded', $dashboard->ungraded($this->user()));
    }

    public function overdue(TeacherDashboardService $dashboard): Response
    {
        return Inertia::render('lms/teacher/overdue', $dashboard->overdue($this->user()));
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);
        abort_unless($user->can(Permission::LmsReportTeacherView->value), 403);

        return $user;
    }
}
