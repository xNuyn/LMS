<?php

namespace Modules\LMS\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Services\Student\StudentAssignmentService;

class StudentProgressController extends Controller
{
    public function __invoke(StudentAssignmentService $assignments): Response
    {
        return Inertia::render('lms/student/progress/index', $assignments->progress($this->user()));
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
