<?php

namespace Modules\LMS\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Services\Student\StudentLearningService;

class StudentHomeController extends Controller
{
    public function __invoke(StudentLearningService $learning): Response
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('lms/student/home', $learning->dashboard($user));
    }
}
