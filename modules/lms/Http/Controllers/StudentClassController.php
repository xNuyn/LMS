<?php

namespace Modules\LMS\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Services\Student\StudentLearningService;

class StudentClassController extends Controller
{
    public function index(StudentLearningService $learning): Response
    {
        return Inertia::render('lms/student/classes/index', $learning->classes($this->user()));
    }

    public function show(Classroom $classroom, StudentLearningService $learning): Response
    {
        return Inertia::render('lms/student/classes/show', $learning->classroom($this->user(), $classroom));
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
